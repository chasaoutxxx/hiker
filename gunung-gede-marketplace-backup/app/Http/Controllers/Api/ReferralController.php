<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Domain\Auth\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;

class ReferralController extends Controller
{
    /**
     * Get default or admin-configured referral settings.
     */
    public static function getReferralConfig()
    {
        $dbReward = \App\Domain\Settings\Models\Setting::getValue('referral_reward_amount');
        $dbEnabled = \App\Domain\Settings\Models\Setting::getValue('referral_enabled');
        $dbType = \App\Domain\Settings\Models\Setting::getValue('referral_reward_type');
        $dbPercent = \App\Domain\Settings\Models\Setting::getValue('referral_reward_percent');
        $dbExpiry = \App\Domain\Settings\Models\Setting::getValue('balance_expiry_months');

        $reward = ($dbReward !== null && $dbReward !== '') ? (int) $dbReward : (int) Cache::get('admin_referral_reward', 25000);
        $enabled = ($dbEnabled !== null && $dbEnabled !== '') ? ($dbEnabled === '1' || $dbEnabled === 1) : (bool) Cache::get('admin_referral_enabled', true);
        $type = ($dbType !== null && $dbType !== '') ? $dbType : (string) Cache::get('admin_referral_reward_type', 'fixed');
        $percent = ($dbPercent !== null && $dbPercent !== '') ? (float) $dbPercent : (float) Cache::get('admin_referral_reward_percent', 5);
        $expiry = ($dbExpiry !== null && $dbExpiry !== '') ? (int) $dbExpiry : (int) Cache::get('admin_balance_expiry_months', 0);

        return [
            'reward_per_person' => $reward,
            'reward_type' => in_array($type, ['fixed', 'percentage'], true) ? $type : 'fixed',
            'reward_percent' => $percent,
            'balance_expiry_months' => max(0, $expiry),
            'is_enabled' => $enabled,
            'min_withdrawal' => (int) Cache::get('admin_referral_min_withdrawal', 50000),
        ];
    }

    /**
     * Get or generate user's referral code & statistics.
     */
    public function myReferral(Request $request)
    {
        $user = $request->user();
        $config = self::getReferralConfig();

        // Ensure user has a referral code
        if (empty($user->referral_code)) {
            $code = 'GEDE-' . strtoupper(Str::random(5));
            $user->referral_code = $code;
            $user->save();
        }

        // Count referred users
        $referredUsers = User::where('referred_by_id', $user->id)
            ->select('id', 'name', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();

        $rewardPerPerson = $config['reward_per_person'];

        // Actual awarded referral bonuses from the ledger (amounts differ when % mode)
        $awarded = \App\Domain\Cashback\Models\UserCashback::where('user_id', $user->id)
            ->where('type', 'earn')
            ->where('description', 'LIKE', 'Bonus Referral:%')
            ->get(['amount', 'description', 'created_at', 'expires_at']);

        $totalEarned = (int) $awarded->sum('amount');

        $friendIds = $referredUsers->pluck('id')->all();
        $paidFriendIds = $friendIds
            ? \App\Domain\Booking\Models\Booking::whereIn('user_id', $friendIds)
                ->whereIn('status', ['confirmed', 'lunas'])
                ->distinct()
                ->pluck('user_id')
                ->all()
            : [];

        $friendsList = $referredUsers->map(function ($u) use ($awarded, $paidFriendIds) {
            // Check if downline has at least 1 paid/confirmed booking (precomputed in bulk)
            $hasPaidBooking = in_array($u->id, $paidFriendIds, true);

            $award = $awarded->first(fn($c) => str_contains($c->description, $u->name));
            $isAwarded = $award !== null;
            $isSuccess = $hasPaidBooking || $isAwarded;

            return [
                'id' => $u->id,
                'name' => $u->name,
                'joined_at' => date('d M Y', strtotime($u->created_at)),
                'reward_amount' => $isAwarded ? (int) $award->amount : 0,
                'expires_at' => $award?->expires_at ? $award->expires_at->toIso8601String() : null,
                'status' => $isAwarded ? 'BONUS CAIR' : ($hasPaidBooking ? 'MENUNGGU BONUS' : 'MENUNGGU BOOKING PERTAMA'),
                'is_unlocked' => $isSuccess,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'referral_code' => $user->referral_code,
                'share_url' => config('app.url') . '/ref/' . $user->referral_code,
                'reward_per_person' => $rewardPerPerson,
                'reward_type' => $config['reward_type'],
                'reward_percent' => $config['reward_percent'],
                'balance_expiry_months' => $config['balance_expiry_months'],
                'is_enabled' => $config['is_enabled'],
                'min_withdrawal' => $config['min_withdrawal'],
                'total_referred' => count($referredUsers),
                'total_earned' => $totalEarned,
                'referred_friends' => $friendsList,
            ],
        ]);
    }

    /**
     * ADMIN: Get referral system settings.
     */
    public function getAdminSettings(Request $request)
    {
        $config = self::getReferralConfig();

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan program referral berhasil dimuat',
            'data' => $config,
        ]);
    }

    /**
     * ADMIN: Update referral system settings.
     */
    public function updateAdminSettings(Request $request)
    {
        $validated = $request->validate([
            'reward_per_person' => 'required|integer|min:0',
            'is_enabled' => 'required|boolean',
            'min_withdrawal' => 'required|integer|min:0',
            'reward_type' => 'nullable|in:fixed,percentage',
            'reward_percent' => 'nullable|numeric|min:0|max:100',
            'balance_expiry_months' => 'nullable|integer|min:0',
        ]);

        Cache::forever('admin_referral_reward', $validated['reward_per_person']);
        Cache::forever('admin_referral_enabled', $validated['is_enabled']);
        Cache::forever('admin_referral_min_withdrawal', $validated['min_withdrawal']);
        Cache::forever('admin_referral_reward_type', $validated['reward_type'] ?? 'fixed');
        Cache::forever('admin_referral_reward_percent', (float) ($validated['reward_percent'] ?? 5));
        Cache::forever('admin_balance_expiry_months', (int) ($validated['balance_expiry_months'] ?? 0));

        \App\Domain\Settings\Models\Setting::updateOrCreate(['key' => 'referral_reward_amount'], ['value' => (string) $validated['reward_per_person']]);
        \App\Domain\Settings\Models\Setting::updateOrCreate(['key' => 'referral_enabled'], ['value' => $validated['is_enabled'] ? '1' : '0']);
        \App\Domain\Settings\Models\Setting::updateOrCreate(['key' => 'referral_reward_type'], ['value' => $validated['reward_type'] ?? 'fixed']);
        \App\Domain\Settings\Models\Setting::updateOrCreate(['key' => 'referral_reward_percent'], ['value' => (string) ($validated['reward_percent'] ?? 5)]);
        \App\Domain\Settings\Models\Setting::updateOrCreate(['key' => 'balance_expiry_months'], ['value' => (string) ($validated['balance_expiry_months'] ?? 0)]);

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan program referral berhasil diperbarui oleh Admin',
            'data' => self::getReferralConfig(),
        ]);
    }
}
