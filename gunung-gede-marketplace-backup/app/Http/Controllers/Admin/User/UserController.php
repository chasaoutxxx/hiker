<?php

namespace App\Http\Controllers\Admin\User;

use App\Http\Controllers\Controller;
use App\Domain\Auth\Models\User;
use App\Domain\Auth\Models\Role;
use App\Domain\Basecamp\Models\Basecamp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function users(Request $request)
    {
        $query = User::with('role');

        if ($request->filled('role')) {
            $query->whereHas('role', fn($q) => $q->where('name', $request->role));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();
        $roles = Role::orderBy('name')->get();

        if ($request->ajax()) {
            return view('dashboard.admin.users._table', compact('users'));
        }

        return view('dashboard.admin.users.index', compact('users', 'roles'));
    }

    public function createUser()
    {
        $roles = Role::orderBy('name')->get();
        $basecamps = Basecamp::where('status', 'active')->orderBy('name')->get();

        return view('dashboard.admin.users.create', compact('roles', 'basecamps'));
    }

    public function storeUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role_id' => 'required|exists:roles,id',
            'basecamp_id' => 'nullable|exists:basecamps,id',
            'is_active' => 'required|boolean',
        ]);

        $role = Role::findOrFail($request->role_id);

        if ($role->name !== 'admin_basecamp' && $request->basecamp_id) {
            return back()->withErrors(['basecamp_id' => 'Basecamp hanya bisa dipilih untuk role Admin Basecamp.'])->withInput();
        }

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'role_id' => $request->role_id,
            'basecamp_id' => $role->name === 'admin_basecamp' ? $request->basecamp_id : null,
            'is_active' => $request->is_active,
        ]);

        return redirect()->route('admin.users')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function editUser($id)
    {
        $user = User::with('role')->findOrFail($id);
        $roles = Role::orderBy('name')->get();
        $basecamps = Basecamp::where('status', 'active')->orderBy('name')->get();

        // Admin basecamp should only see their own basecamp assigned
        if ($user->role->name !== 'admin_basecamp') {
            $basecamps = collect();
        }

        return view('dashboard.admin.users.edit', compact('user', 'roles', 'basecamps'));
    }

    public function updateUser($id, Request $request)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8',
            'role_id' => 'required|exists:roles,id',
            'basecamp_id' => 'nullable|exists:basecamps,id',
            'is_active' => 'required|boolean',
        ]);

        $role = Role::findOrFail($request->role_id);

        if ($role->name !== 'admin_basecamp' && $request->basecamp_id) {
            return back()->withErrors(['basecamp_id' => 'Basecamp hanya bisa dipilih untuk role Admin Basecamp.'])->withInput();
        }

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role_id' => $request->role_id,
            'basecamp_id' => $role->name === 'admin_basecamp' ? $request->basecamp_id : null,
            'is_active' => $request->is_active,
        ];

        if ($request->filled('password')) {
            $data['password'] = bcrypt($request->password);
        }

        $user->update($data);

        return redirect()->route('admin.users')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function toggleActiveUser($id)
    {
        $user = User::findOrFail($id);
        $user->update(['is_active' => !$user->is_active]);

        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Pengguna {$user->name} berhasil {$status}.");
    }

    public function deleteUser($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        if ($user->hasRole('super_admin')) {
            $superAdminCount = User::whereHas('role', fn($q) => $q->where('name', 'super_admin'))->count();
            if ($superAdminCount <= 1) {
                return back()->with('error', 'Tidak dapat menghapus admin super_admin terakhir.');
            }
        }

        $user->delete();

        return redirect()->route('admin.users')->with('success', 'Pengguna berhasil dihapus.');
    }
}
