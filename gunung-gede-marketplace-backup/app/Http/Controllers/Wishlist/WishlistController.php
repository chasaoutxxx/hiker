<?php

namespace App\Http\Controllers\Wishlist;

use App\Domain\Wishlist\Models\Wishlist;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index()
    {
        $wishlists = auth()->user()->wishlists()->with('basecamp.trail')->latest()->get();
        return view('dashboard.user.wishlists', compact('wishlists'));
    }

    public function toggle($basecampId, Request $request)
    {
        $existing = Wishlist::where('user_id', auth()->id())
            ->where('basecamp_id', $basecampId)
            ->first();

        if ($existing) {
            $existing->delete();
            if ($request->expectsJson() || $request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => 'removed']);
            }
            return redirect()->back()->with('success', 'Dihapus dari wishlist');
        }

        Wishlist::create([
            'user_id' => auth()->id(),
            'basecamp_id' => $basecampId,
        ]);

        if ($request->expectsJson() || $request->wantsJson() || $request->ajax()) {
            return response()->json(['status' => 'added']);
        }
        return redirect()->back()->with('success', 'Ditambahkan ke wishlist');
    }
}
