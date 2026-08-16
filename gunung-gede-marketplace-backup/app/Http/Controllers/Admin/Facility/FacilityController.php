<?php

namespace App\Http\Controllers\Admin\Facility;

use App\Http\Controllers\Controller;
use App\Domain\Basecamp\Models\Facility;
use App\Helpers\ImageHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class FacilityController extends Controller
{
    public function facilities()
    {
        $facilities = Facility::withCount('basecamps')->orderBy('sort_order')->get();
        return view('dashboard.admin.facilities.index', compact('facilities'));
    }

    public function createFacility()
    {
        return view('dashboard.admin.facilities.create');
    }

    public function storeFacility(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'required|string|max:255',
            'category' => 'required|in:accommodation,sanitation,food,transport,safety,entertainment,utility,other',
            'description' => 'nullable|string',
            'sort_order' => 'required|integer|min:0',
        ]);

        Facility::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'icon' => $request->icon,
            'category' => $request->category,
            'description' => $request->description,
            'sort_order' => $request->sort_order,
            'is_active' => true,
        ]);

        return redirect()->route('admin.facilities')->with('success', 'Fasilitas berhasil ditambahkan.');
    }

    public function editFacility($id)
    {
        $facility = Facility::findOrFail($id);
        return view('dashboard.admin.facilities.edit', compact('facility'));
    }

    public function updateFacility($id, Request $request)
    {
        $facility = Facility::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'required|string|max:255',
            'category' => 'required|in:accommodation,sanitation,food,transport,safety,entertainment,utility,other',
            'description' => 'nullable|string',
            'sort_order' => 'required|integer|min:0',
            'is_active' => 'required|boolean',
        ]);

        $facility->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'icon' => $request->icon,
            'category' => $request->category,
            'description' => $request->description,
            'sort_order' => $request->sort_order,
            'is_active' => $request->is_active,
        ]);

        return redirect()->route('admin.facilities')->with('success', 'Fasilitas berhasil diperbarui.');
    }

    public function deleteFacility($id)
    {
        $facility = Facility::findOrFail($id);
        
        $facility->basecamps()->detach();
        $facility->packages()->detach();
        
        $facility->delete();

        return redirect()->route('admin.facilities')->with('success', 'Fasilitas berhasil dihapus.');
    }
}
