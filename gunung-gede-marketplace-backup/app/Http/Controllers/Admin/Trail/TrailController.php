<?php

namespace App\Http\Controllers\Admin\Trail;

use App\Http\Controllers\Controller;
use App\Domain\Trail\Models\Trail;
use App\Helpers\ImageHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class TrailController extends Controller
{
    public function trails()
    {
        $trails = Trail::withCount('basecamps')->get();
        return view('dashboard.admin.trails.index', compact('trails'));
    }

    public function createTrail()
    {
        return view('dashboard.admin.trails.create');
    }

    public function storeTrail(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:20|unique:trails,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'difficulty' => 'required|in:easy,moderate,hard,expert',
            'distance_km' => 'nullable|numeric|min:0',
            'estimated_hours' => 'nullable|integer|min:0',
            'elevation_m' => 'nullable|integer|min:0',
            'temperature_min' => 'nullable|integer|min:-50|max:60',
            'temperature_max' => 'nullable|integer|min:-50|max:60',
            'starting_point' => 'nullable|string|max:255',
            'ending_point' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'google_maps_url' => 'nullable|string|max:1000',
            'route_description' => 'nullable|string',
            'highlights' => 'nullable|string',
            'precautions' => 'nullable|string',
            'cover_image' => 'nullable|image|max:2048',
            'gallery_images' => 'nullable|array',
            'gallery_images.*' => 'image|max:2048',
        ]);

        $gallery = [];
        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $file) {
                $gallery[] = ImageHelper::uploadWebp($file, 'trails/gallery', quality: 75, maxWidth: 800, maxHeight: 800);
            }
        }

        $data = [
            'code' => $request->code,
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'difficulty' => $request->difficulty,
            'distance_km' => $request->distance_km,
            'estimated_hours' => $request->estimated_hours,
            'elevation_m' => $request->elevation_m,
            'temperature_min' => $request->temperature_min,
            'temperature_max' => $request->temperature_max,
            'starting_point' => $request->starting_point,
            'ending_point' => $request->ending_point,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'google_maps_url' => $request->google_maps_url,
            'route_description' => $request->route_description,
            'highlights' => $request->highlights ? json_encode(array_filter(array_map('trim', explode("\n", $request->highlights)))) : null,
            'precautions' => $request->precautions ? json_encode(array_filter(array_map('trim', explode("\n", $request->precautions)))) : null,
            'gallery_images' => $gallery,
            'is_active' => true,
        ];

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = ImageHelper::uploadWebp($request->file('cover_image'), 'trails/covers');
        }

        Trail::create($data);

        return redirect()->route('admin.trails')->with('success', 'Jalur pendakian berhasil ditambahkan.');
    }

    public function editTrail($id)
    {
        $trail = Trail::findOrFail($id);
        return view('dashboard.admin.trails.edit', compact('trail'));
    }

    public function updateTrail($id, Request $request)
    {
        $trail = Trail::findOrFail($id);

        $request->validate([
            'code' => 'required|string|max:20|unique:trails,code,' . $trail->id,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'difficulty' => 'required|in:easy,moderate,hard,expert',
            'distance_km' => 'nullable|numeric|min:0',
            'estimated_hours' => 'nullable|integer|min:0',
            'elevation_m' => 'nullable|integer|min:0',
            'temperature_min' => 'nullable|integer|min:-50|max:60',
            'temperature_max' => 'nullable|integer|min:-50|max:60',
            'starting_point' => 'nullable|string|max:255',
            'ending_point' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'google_maps_url' => 'nullable|string|max:1000',
            'route_description' => 'nullable|string',
            'highlights' => 'nullable|string',
            'precautions' => 'nullable|string',
            'is_active' => 'required|boolean',
            'cover_image' => 'nullable|image|max:2048',
            'gallery_images' => 'nullable|array',
            'gallery_images.*' => 'image|max:2048',
            'delete_gallery' => 'nullable|array',
            'delete_gallery.*' => 'integer',
        ]);

        // Handle gallery deletions
        $gallery = $trail->gallery_images ?: [];
        if ($request->has('delete_gallery')) {
            $deleteIndices = $request->delete_gallery;
            foreach ($deleteIndices as $idx) {
                if (isset($gallery[$idx])) {
                    ImageHelper::deleteOld($gallery[$idx]);
                    unset($gallery[$idx]);
                }
            }
            $gallery = array_values($gallery);
        }

        // Upload new gallery images
        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $file) {
                $gallery[] = ImageHelper::uploadWebp($file, 'trails/gallery', quality: 75, maxWidth: 800, maxHeight: 800);
            }
        }

        $data = [
            'code' => $request->code,
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'difficulty' => $request->difficulty,
            'distance_km' => $request->distance_km,
            'estimated_hours' => $request->estimated_hours,
            'elevation_m' => $request->elevation_m,
            'temperature_min' => $request->temperature_min,
            'temperature_max' => $request->temperature_max,
            'starting_point' => $request->starting_point,
            'ending_point' => $request->ending_point,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'google_maps_url' => $request->google_maps_url,
            'route_description' => $request->route_description,
            'highlights' => $request->highlights ? json_encode(array_filter(array_map('trim', explode("\n", $request->highlights)))) : null,
            'precautions' => $request->precautions ? json_encode(array_filter(array_map('trim', explode("\n", $request->precautions)))) : null,
            'gallery_images' => $gallery,
            'is_active' => $request->is_active,
        ];

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = ImageHelper::uploadWebp($request->file('cover_image'), 'trails/covers');
            ImageHelper::deleteOld($trail->cover_image);
        }

        $trail->update($data);

        return redirect()->route('admin.trails')->with('success', 'Jalur pendakian berhasil diperbarui.');
    }

    public function deleteTrail($id)
    {
        $trail = Trail::findOrFail($id);
        
        if ($trail->basecamps()->count() > 0) {
            return back()->with('error', 'Jalur tidak dapat dihapus karena memiliki basecamp aktif terdaftar.');
        }

        ImageHelper::deleteOld($trail->cover_image);
        $trail->delete();

        return redirect()->route('admin.trails')->with('success', 'Jalur pendakian berhasil dihapus.');
    }
}
