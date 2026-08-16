<?php

namespace App\Http\Controllers\Admin\Basecamp;

use App\Http\Controllers\Controller;
use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Basecamp\Models\Facility;
use App\Domain\Auth\Models\User;
use App\Domain\Trail\Models\Trail;
use App\Http\Requests\Admin\BasecampStoreRequest;
use App\Http\Requests\Admin\BasecampUpdateRequest;
use App\Helpers\ImageHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BasecampController extends Controller
{
    public function basecamps()
    {
        $basecamps = Basecamp::with('trail')->get();
        return view('dashboard.admin.basecamps.index', compact('basecamps'));
    }

    public function createBasecamp()
    {
        $trails = Trail::where('is_active', true)->get();
        $facilities = Facility::where('is_active', true)->orderBy('name')->get();

        // Auto-generate code
        $nextNumber = Basecamp::withTrashed()->count() + 1;
        do {
            $autoCode = 'BC-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
            $exists = Basecamp::withTrashed()->where('code', $autoCode)->exists();
            $nextNumber++;
        } while ($exists);

        return view('dashboard.admin.basecamps.create', compact('trails', 'facilities', 'autoCode'));
    }

    public function storeBasecamp(BasecampStoreRequest $request)
    {
        // Validation already handled by BasecampStoreRequest
        $data = [
            'trail_id' => $request->trail_id,
            'owner' => $request->owner,
            'code' => $request->code,
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'address' => $request->address,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'google_maps_url' => $request->google_maps_url,
            'phone' => $request->phone ?? $request->whatsapp ?? $request->phone_owner,

            'phone_owner' => $request->phone_owner,
            'whatsapp' => $request->whatsapp,
            'email' => $request->email,
            'website' => $request->website,
            'status' => 'active',
            'approved_at' => now(),
            'approved_by' => Auth::id(),
            'is_active' => true,
            'video_url' => $request->video_url,
            'is_video_active' => $request->has('is_video_active') ? true : false,
            'is_gallery_active' => $request->has('is_gallery_active') ? true : false,
            'is_phone_active' => $request->has('is_phone_active') ? true : false,
            'is_whatsapp_active' => $request->has('is_whatsapp_active') ? true : false,
            'is_email_active' => $request->has('is_email_active') ? true : false,
            'is_website_active' => $request->has('is_website_active') ? true : false,
            'check_in_instructions' => $request->check_in_instructions,
            'rules' => $request->rules,
        ];

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = ImageHelper::uploadWebp($request->file('cover_image'), 'basecamps/covers');
        }

        $basecamp = Basecamp::create($data);

        if ($request->has('facilities')) {
            $basecamp->facilities()->sync($request->facilities);
        }

        if ($request->filled('email_login') && $request->filled('password')) {
            $role = \App\Domain\Auth\Models\Role::where('name', 'admin_basecamp')->first();
            if ($role) {
                $user = User::create([
                    'name' => $request->name,
                    'email' => $request->email_login,
                    'password' => bcrypt($request->password),
                    'role_id' => $role->id,
                    'basecamp_id' => $basecamp->id,
                    'is_active' => true,
                ]);
            }
        }

        return redirect()->route('admin.basecamps')->with('success', 'Basecamp berhasil ditambahkan.');
    }

    public function editBasecamp($id)
    {
        $basecamp = Basecamp::with(['photos', 'facilities'])->findOrFail($id);
        $trails = Trail::where('is_active', true)->get();
        $facilities = Facility::where('is_active', true)->orderBy('name')->get();
        $selectedFacilities = $basecamp->facilities->pluck('id')->toArray();

        return view('dashboard.admin.basecamps.edit', compact('basecamp', 'trails', 'facilities', 'selectedFacilities'));
    }

    public function updateBasecamp($id, BasecampUpdateRequest $request)
    {
        // Validation already handled by BasecampUpdateRequest
        $basecamp = Basecamp::findOrFail($id);

        DB::transaction(function () use ($request, $basecamp) {
            $data = [
                'trail_id' => $request->trail_id,
                'owner' => $request->owner,
                'code' => $request->code,
                'name' => $request->name,
                'slug' => Str::slug($request->name),
                'description' => $request->description,
                'address' => $request->address,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'google_maps_url' => $request->google_maps_url,
                'phone' => $request->phone,
                'phone_owner' => $request->phone_owner,
                'whatsapp' => $request->whatsapp,
                'email' => $request->email,
                'website' => $request->website,
                'status' => $request->status,
                'is_active' => ($request->status === 'active') ? true : false,
                'video_url' => $request->video_url,
                'is_video_active' => $request->has('is_video_active') ? true : false,
                'is_gallery_active' => $request->has('is_gallery_active') ? true : false,
                'is_phone_active' => $request->has('is_phone_active') ? true : false,
                'is_whatsapp_active' => $request->has('is_whatsapp_active') ? true : false,
                'is_email_active' => $request->has('is_email_active') ? true : false,
                'is_website_active' => $request->has('is_website_active') ? true : false,
                'bank_name' => $request->bank_name,
                'account_number' => $request->account_number,
                'account_holder' => $request->account_holder,
                'check_in_instructions' => $request->check_in_instructions,
                'rules' => $request->rules,
            ];

            if ($request->hasFile('logo')) {
                $data['logo'] = ImageHelper::uploadWebp($request->file('logo'), 'basecamps/logos');
            }

            if ($request->hasFile('cover_image')) {
                $data['cover_image'] = ImageHelper::uploadWebp($request->file('cover_image'), 'basecamps/covers');
                ImageHelper::deleteOld($basecamp->cover_image);
            }

            $basecamp->update($data);
            $basecamp->facilities()->sync($request->facilities ?? []);

            if ($request->has('packages')) {
                foreach ($request->packages as $pkgId => $pkgData) {
                    $pkg = \App\Domain\Package\Models\Package::where('basecamp_id', $basecamp->id)->find($pkgId);
                    if ($pkg) {
                        $pkg->update([
                            'price' => $pkgData['price'],
                            'min_participants' => $pkgData['min_participants'],
                        ]);
                    }
                }
            }

            if ($request->hasFile('gallery_photos')) {
                foreach ($request->file('gallery_photos') as $file) {
                    $path = ImageHelper::uploadWebp($file, 'basecamps/gallery', quality: 75, maxWidth: 800, maxHeight: 800);
                    $basecamp->photos()->create([
                        'path' => $path,
                        'is_cover' => false,
                        'sort_order' => $basecamp->photos()->count() + 1,
                    ]);
                }
            }

            if ($request->filled('email_login')) {
                $role = \App\Domain\Auth\Models\Role::where('name', 'admin_basecamp')->first();
                $user = User::where('basecamp_id', $basecamp->id)
                    ->whereHas('role', fn($q) => $q->where('name', 'admin_basecamp'))
                    ->first();

                if ($user) {
                    $user->update([
                        'name' => $request->name,
                        'email' => $request->email_login,
                    ]);
                    if ($request->filled('password')) {
                        $user->update(['password' => bcrypt($request->password)]);
                    }
                } elseif ($role) {
                    User::create([
                        'name' => $request->name,
                        'email' => $request->email_login,
                        'password' => bcrypt($request->filled('password') ? $request->password : \Illuminate\Support\Str::random(12)),
                        'role_id' => $role->id,
                        'basecamp_id' => $basecamp->id,
                        'is_active' => true,
                    ]);
                }
            }
        });

        return redirect()->route('admin.basecamps')->with('success', 'Basecamp berhasil diperbarui.');
    }

    public function deleteBasecamp($id)
    {
        $basecamp = Basecamp::findOrFail($id);
        
        ImageHelper::deleteOld($basecamp->logo);
        ImageHelper::deleteOld($basecamp->cover_image);
        
        // Unlink users
        User::where('basecamp_id', $basecamp->id)->update(['basecamp_id' => null]);
        
        $basecamp->delete();

        return redirect()->route('admin.basecamps')->with('success', 'Basecamp berhasil dihapus.');
    }

    public function deleteBasecampPhoto($id)
    {
        $photo = \App\Domain\Basecamp\Models\BasecampPhoto::findOrFail($id);
        ImageHelper::deleteOld($photo->path);
        $photo->delete();
        return back()->with('success', 'Foto galeri berhasil dihapus.');
    }

    public function approveBasecamp($id)
    {
        $basecamp = Basecamp::findOrFail($id);
        $basecamp->update([
            'status' => 'active',
            'is_active' => true,
            'approved_at' => now(),
            'approved_by' => Auth::id(),
        ]);

        return back()->with('success', "Basecamp {$basecamp->name} berhasil disetujui.");
    }

    public function rejectBasecamp($id, Request $request)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        $basecamp = Basecamp::findOrFail($id);
        $basecamp->update([
            'status' => 'rejected',
            'is_active' => false,
            'rejection_reason' => $request->rejection_reason,
            'approved_by' => Auth::id(),
        ]);

        return back()->with('success', "Basecamp {$basecamp->name} berhasil ditolak.");
    }
}
