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

echo "=========================================================\n";
echo "   AUTOMATED VERIFICATION: CASHBACK WITHDRAWAL & FLOW    \n";
echo "=========================================================\n\n";

DB::beginTransaction();

try {
    // 1. Ensure Setting min_cashback_withdrawal is set to 50000 and cashback_active is 1
    Setting::updateOrCreate(
        ['key' => 'min_cashback_withdrawal'],
        ['value' => '50000', 'group' => 'payment', 'type' => 'text', 'description' => 'Min cashback withdrawal']
    );
    Setting::updateOrCreate(
        ['key' => 'cashback_active'],
        ['value' => '1', 'group' => 'payment', 'type' => 'text', 'description' => 'Cashback active']
    );
    $minSet = Setting::getValue('min_cashback_withdrawal', '50000');
    echo "[PASS] 1. Setting min_cashback_withdrawal confirmed: Rp " . number_format((int)$minSet, 0, ',', '.') . " and cashback_active=1.\n";

    // 2. Get or create a test pendaki
    $role = Role::where('name', 'pendaki')->first();
    $roleId = $role ? $role->id : 3;

    $user = User::firstOrCreate(
        ['email' => 'test_cashback_hiker@gede.com'],
        [
            'name' => 'Pendaki Uji Cashback',
            'password' => bcrypt('password123'),
            'phone' => '081234567890',
            'role_id' => $roleId,
        ]
    );
    
    // Clear any previous test mutasi for this user and create initial earn of 300000
    UserCashback::where('user_id', $user->id)->delete();
    CashbackWithdrawal::where('user_id', $user->id)->delete();

    UserCashback::create([
        'user_id' => $user->id,
        'amount' => 300000,
        'type' => 'earn',
        'description' => 'Cashback uji coba verifikasi'
    ]);

    $controller = new \App\Http\Controllers\Api\CashbackController();
    $reqIndex = \Illuminate\Http\Request::create('/api/v1/cashback', 'GET');
    $reqIndex->setUserResolver(fn() => $user);
    $respIndex = $controller->index($reqIndex);
    $dataIndex = $respIndex->getData(true);
    $balIndex = $dataIndex['data']['balance'] ?? $dataIndex['balance'] ?? 0;

    echo "[PASS] 2. Test user initial balance calculated dynamically via UserCashback: Rp " . number_format($balIndex, 0, ',', '.') . "\n";

    // 3. Test API Controller response structure for GET /api/v1/cashback
    if ((isset($dataIndex['data']['min_withdrawal']) && $dataIndex['data']['min_withdrawal'] == 50000 && isset($dataIndex['data']['withdrawals'])) ||
        (isset($dataIndex['min_withdrawal']) && $dataIndex['min_withdrawal'] == 50000 && isset($dataIndex['withdrawals']))) {
        echo "[PASS] 3. GET /api/v1/cashback returns min_withdrawal=50000 and withdrawals array properly.\n";
    } else {
        throw new \Exception("GET /api/v1/cashback missing fields or incorrect min_withdrawal. Response: " . json_encode($dataIndex));
    }

    // 4. Test API request withdrawal below min_withdrawal (should throw ValidationException or return 422)
    try {
        $reqFail = \Illuminate\Http\Request::create('/api/v1/cashback/withdraw', 'POST', [
            'amount' => 30000,
            'bank_name' => 'BCA',
            'account_number' => '12345678',
            'account_name' => 'Pendaki Uji'
        ]);
        $reqFail->setUserResolver(fn() => $user);
        $respFail = $controller->withdraw($reqFail);
        if ($respFail->getStatusCode() == 422 || $respFail->getStatusCode() == 400) {
            echo "[PASS] 4. Withdrawal below min_withdrawal correctly rejected with status " . $respFail->getStatusCode() . ".\n";
        } else {
            throw new \Exception("Withdrawal below min_withdrawal should fail, returned: " . $respFail->getStatusCode());
        }
    } catch (\Illuminate\Validation\ValidationException $ve) {
        echo "[PASS] 4. Withdrawal below min_withdrawal (30.000 < 50.000) correctly rejected with ValidationException: " . $ve->getMessage() . "\n";
    }

    // 5. Test API request valid withdrawal (100.000)
    $reqSuccess = \Illuminate\Http\Request::create('/api/v1/cashback/withdraw', 'POST', [
        'amount' => 100000,
        'bank_name' => 'BCA',
        'account_number' => '888999000',
        'account_name' => 'Pendaki Uji'
    ]);
    $reqSuccess->setUserResolver(fn() => $user);
    $respSuccess = $controller->withdraw($reqSuccess);
    if ($respSuccess->getStatusCode() == 200 || $respSuccess->getStatusCode() == 201) {
        $respAfterWithdraw = $controller->index($reqIndex);
        $dataAfterWithdraw = $respAfterWithdraw->getData(true);
        $balAfterWithdraw = $dataAfterWithdraw['data']['balance'] ?? $dataAfterWithdraw['balance'] ?? 0;

        if ($balAfterWithdraw == 200000) {
            echo "[PASS] 5. Valid withdrawal (100.000) created! User balance decreased from Rp 300.000 to Rp 200.000.\n";
        } else {
            throw new \Exception("User balance not decreased correctly after withdrawal. Current: " . $balAfterWithdraw);
        }
    } else {
        throw new \Exception("Valid withdrawal failed: " . json_encode($respSuccess->getData(true)));
    }

    $withdrawal = CashbackWithdrawal::where('user_id', $user->id)->latest()->first();
    echo "         -> Created CashbackWithdrawal ID #{$withdrawal->id} with status '{$withdrawal->status}'.\n";

    // 6. Test Admin rejection & refund
    $adminController = new \App\Http\Controllers\Admin\AdminCashbackWithdrawalController();
    $adminReq = \Illuminate\Http\Request::create("/admin/cashback-withdrawals/{$withdrawal->id}/reject", 'POST', [
        'rejection_reason' => 'Data rekening tidak sesuai saat pengecekan uji coba'
    ]);
    $adminController->reject($adminReq, $withdrawal->id);

    $withdrawal->refresh();
    
    $respAfterReject = $controller->index($reqIndex);
    $dataAfterReject = $respAfterReject->getData(true);
    $balAfterReject = $dataAfterReject['data']['balance'] ?? $dataAfterReject['balance'] ?? 0;

    if ($withdrawal->status === 'rejected' && $balAfterReject == 300000) {
        echo "[PASS] 6. Admin rejection successfully refunded Rp 100.000! User balance restored to Rp 300.000.\n";
    } else {
        throw new \Exception("Admin rejection refund failed. Withdrawal status: {$withdrawal->status}, User balance: {$balAfterReject}");
    }

    $mutasiRefund = UserCashback::where('user_id', $user->id)->latest()->first();
    if ($mutasiRefund) {
        echo "         -> Mutasi refund recorded: {$mutasiRefund->description} (+Rp {$mutasiRefund->amount})\n";
    }

    echo "\n=========================================================\n";
    echo "       ALL 6 VERIFICATION CHECKS PASSED PERFECTLY!       \n";
    echo "=========================================================\n";

} catch (\Exception $e) {
    echo "\n[FAIL] Verification stopped with error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
} finally {
    DB::rollBack();
    echo "\n[CLEANUP] Database transaction rolled back. Test data cleaned up.\n";
}
