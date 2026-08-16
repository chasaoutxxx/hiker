<?php

namespace App\Http\Controllers\Admin\Review;

use App\Http\Controllers\Controller;
use App\Domain\Review\Models\Review;
use App\Domain\Basecamp\Models\Basecamp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function reviews(Request $request)
    {
        $basecamps = Basecamp::orderBy('name')->get();
        
        $query = Review::with(['user', 'basecamp', 'booking'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('basecamp_id')) {
            $query->where('basecamp_id', $request->basecamp_id);
        }

        if ($request->filled('rating')) {
            $query->where('rating', $request->rating);
        }

        $reviews = $query->paginate(20);

        if ($request->ajax()) {
            return view('dashboard.admin.reviews._table', compact('reviews'));
        }

        return view('dashboard.admin.reviews.index', compact('reviews', 'basecamps'));
    }

    public function togglePublishReview($id)
    {
        $review = Review::findOrFail($id);
        $review->update([
            'is_published' => !$review->is_published,
        ]);

        return back()->with('success', 'Status publikasi ulasan berhasil diperbarui.');
    }

    public function deleteReview($id)
    {
        $review = Review::findOrFail($id);
        $review->delete();

        return back()->with('success', 'Ulasan berhasil dihapus secara permanen.');
    }
}
