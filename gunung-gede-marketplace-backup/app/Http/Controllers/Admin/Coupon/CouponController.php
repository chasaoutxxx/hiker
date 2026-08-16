<?php

namespace App\Http\Controllers\Admin\Coupon;

use App\Http\Controllers\Controller;
use App\Domain\Coupon\Models\Coupon;
use App\Http\Requests\Admin\CouponStoreRequest;
use App\Domain\Trail\Models\Trail;
use App\Domain\Basecamp\Models\Basecamp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CouponController extends Controller
{
    public function coupons()
    {
        $coupons = Coupon::orderBy('created_at', 'desc')->get();
        return view('dashboard.admin.coupons.index', compact('coupons'));
    }

    public function createCoupon()
    {
        $trails = Trail::all();
        $basecamps = Basecamp::all();
        return view('dashboard.admin.coupons.create', compact('trails', 'basecamps'));
    }

    public function storeCoupon(CouponStoreRequest $request)
    {
        // Validation already handled by CouponStoreRequest
        $data = $request->all();
        $data['min_order'] = $request->filled('min_order') ? $request->min_order : null;
        $data['max_discount'] = $request->filled('max_discount') ? $request->max_discount : null;
        $data['usage_limit'] = $request->filled('usage_limit') ? $request->usage_limit : null;
        $data['trail_id'] = $request->filled('trail_id') ? $request->trail_id : null;
        $data['basecamp_id'] = $request->filled('basecamp_id') ? $request->basecamp_id : null;

        Coupon::create($data);

        return redirect()->route('admin.coupons')->with('success', 'Kupon berhasil ditambahkan.');
    }

    public function editCoupon($id)
    {
        $coupon = Coupon::findOrFail($id);
        $trails = Trail::all();
        $basecamps = Basecamp::all();
        return view('dashboard.admin.coupons.edit', compact('coupon', 'trails', 'basecamps'));
    }

    public function updateCoupon($id, CouponStoreRequest $request)
    {
        // Validation already handled by CouponStoreRequest (reused for update)
        $coupon = Coupon::findOrFail($id);

        $data = $request->all();
        $data['min_order'] = $request->filled('min_order') ? $request->min_order : null;
        $data['max_discount'] = $request->filled('max_discount') ? $request->max_discount : null;
        $data['usage_limit'] = $request->filled('usage_limit') ? $request->usage_limit : null;
        $data['trail_id'] = $request->filled('trail_id') ? $request->trail_id : null;
        $data['basecamp_id'] = $request->filled('basecamp_id') ? $request->basecamp_id : null;

        $coupon->update($data);

        return redirect()->route('admin.coupons')->with('success', 'Kupon berhasil diperbarui.');
    }

    public function deleteCoupon($id)
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->delete();

        return redirect()->route('admin.coupons')->with('success', 'Kupon berhasil dihapus.');
    }
}
