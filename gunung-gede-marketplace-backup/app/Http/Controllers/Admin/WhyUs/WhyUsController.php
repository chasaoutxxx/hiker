<?php

namespace App\Http\Controllers\Admin\WhyUs;

use App\Http\Controllers\Controller;
use App\Domain\WhyUs\Models\WhyUs;
use Illuminate\Http\Request;

class WhyUsController extends Controller
{
    public function whyUs()
    {
        $items = WhyUs::orderBy('sort_order')->get();
        return view('dashboard.admin.why-us.index', compact('items'));
    }

    public function createWhyUs()
    {
        return view('dashboard.admin.why-us.create');
    }

    public function storeWhyUs(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'icon' => 'required|string|max:255',
            'sort_order' => 'required|integer|min:0',
        ]);

        WhyUs::create([
            'title' => $request->title,
            'description' => $request->description,
            'icon' => $request->icon,
            'sort_order' => $request->sort_order,
            'is_active' => true,
        ]);

        return redirect()->route('admin.why-us')->with('success', 'Item berhasil ditambahkan.');
    }

    public function editWhyUs($id)
    {
        $item = WhyUs::findOrFail($id);
        return view('dashboard.admin.why-us.edit', compact('item'));
    }

    public function updateWhyUs($id, Request $request)
    {
        $item = WhyUs::findOrFail($id);

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'icon' => 'required|string|max:255',
            'sort_order' => 'required|integer|min:0',
            'is_active' => 'required|boolean',
        ]);

        $item->update($request->all());

        return redirect()->route('admin.why-us')->with('success', 'Item berhasil diperbarui.');
    }

    public function deleteWhyUs($id)
    {
        WhyUs::findOrFail($id)->delete();
        return redirect()->route('admin.why-us')->with('success', 'Item berhasil dihapus.');
    }
}
