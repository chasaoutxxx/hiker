<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Auth\Models\User;
use App\Domain\Auth\Models\Role;
use App\Domain\Cashback\Models\UserCashback;
use App\Domain\Cashback\Models\CashbackWithdrawal;
use App\Domain\Settings\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

echo "=========================================================\n";
echo "   AUTOMATED VERIFICATION: CASHBACK WITHDRAWAL OTP FLOW  \n";
echo "=========================================================\n\n";

DB::beginTransaction();

try {
    // 1. Ensure Settings
    Setting::updateOrCreate(
        ['key' => 'min_cashback_withdrawal'],
        ['value' => '50000', 'group' => 'payment', 'type' => 'text', 'description' => 'Min cashback withdrawal']
    );
    Setting::updateOrCreate(
        ['key' => 'cashback_active'],
        ['value' => '1', 'group' => 'payment', 'type' => 'text', 'description' => 'Cashback active']
    );

    // 2. Get or create a test pendaki
    $role = Role::where('name', 'pendaki')->first();
    $roleId = $role ? $role->id : 3;

    $user = User::firstOrCreate(
        ['email' => 'test_cashback_otp_hiker@gede.com'],
        [
            'name' => 'Pendaki OTP Test',
            'password' => bcrypt('password123'),
            'phone' => '081299998888',
            'role_id' => $roleId,
        ]
    );

    // Clear test user cashback mutasi
    UserCashback::where('user_id', $user->id)->delete();
    CashbackWithdrawal::where('user_id', $user->id)->delete();

    UserCashback::create([
        'user_id' => $user->id,
        'amount' => 200000,
        'type' => 'earn',
        'description' => 'Cashback saldo awal uji coba OTP'
    ]);

    $controller = new \App\Http\Controllers\Api\CashbackController();

    // 3. Test POST /api/v1/cashback/request-otp
    $reqOtp = \Illuminate\Http\Request::create('/api/v1/cashback/request-otp', 'POST', [
        'amount' => 100000,
    ]);
    $reqOtp->setUserResolver(fn() => $user);
    $respOtp = $controller->requestWithdrawalOtp($reqOtp);
    $dataOtp = $respOtp->getData(true);

    if ($respOtp->getStatusCode() == 200 && Cache::has("cashback_otp_{$user->id}")) {
        echo "[PASS] 1. Request OTP succeeded! OTP token generated and stored in Cache (via: " . ($dataOtp['data']['via'] ?? 'whatsapp') . ").\n";
    } else {
        throw new \Exception("Request OTP failed: " . json_encode($dataOtp));
    }

    // 4. Test POST /api/v1/cashback/withdraw with INVALID OTP (should fail)
    try {
        $reqFailOtp = \Illuminate\Http\Request::create('/api/v1/cashback/withdraw', 'POST', [
            'amount' => 100000,
            'bank_name' => 'BCA',
            'account_number' => '12345678',
            'account_name' => 'Pendaki OTP',
            'otp' => '999999',
        ]);
        $reqFailOtp->setUserResolver(fn() => $user);
        $respFailOtp = $controller->withdraw($reqFailOtp);
        if ($respFailOtp->getStatusCode() == 422) {
            echo "[PASS] 2. Withdrawal with INVALID OTP ('999999') correctly rejected with status 422.\n";
        } else {
            throw new \Exception("Withdrawal with invalid OTP should return status 422, returned: " . $respFailOtp->getStatusCode());
        }
    } catch (\Illuminate\Validation\ValidationException $ve) {
        echo "[PASS] 2. Invalid OTP request correctly rejected with ValidationException.\n";
    }

    // 5. Test POST /api/v1/cashback/withdraw with VALID OTP
    // For test purposes, let's inject a known OTP '123456' in Cache
    Cache::put("cashback_otp_{$user->id}", \Illuminate\Support\Facades\Hash::make('123456'), 600);

    $reqValidOtp = \Illuminate\Http\Request::create('/api/v1/cashback/withdraw', 'POST', [
        'amount' => 100000,
        'bank_name' => 'BCA',
        'account_number' => '12345678',
        'account_name' => 'Pendaki OTP',
        'otp' => '123456',
    ]);
    $reqValidOtp->setUserResolver(fn() => $user);
    $respValidOtp = $controller->withdraw($reqValidOtp);
    $dataValidOtp = $respValidOtp->getData(true);

    if ($respValidOtp->getStatusCode() == 200 || $respValidOtp->getStatusCode() == 201) {
        if (!Cache::has("cashback_otp_{$user->id}")) {
            echo "[PASS] 3. Valid OTP ('123456') verified! Withdrawal created & OTP token flushed from Cache.\n";
        } else {
            throw new \Exception("OTP token was not flushed after successful withdrawal.");
        }
    } else {
        throw new \Exception("Withdrawal with valid OTP failed: " . json_encode($dataValidOtp));
    }

    echo "\n=========================================================\n";
    echo "    ALL 3 OTP CASHBACK VERIFICATION CHECKS PASSED!       \n";
    echo "=========================================================\n";

} catch (\Exception $e) {
    echo "\n[FAIL] Verification stopped with error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
} finally {
    DB::rollBack();
    echo "\n[CLEANUP] Database transaction rolled back. Test data cleaned up.\n";
}
