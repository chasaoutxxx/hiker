<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Domain\Settings\Models\Setting;
use App\Domain\Settings\Models\AdminContact;
use App\Domain\FAQ\Models\FAQ as Faq;
use App\Domain\WhyUs\Models\WhyUs;
use App\Helpers\ImageHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public function infoCenter()
    {
        $faqs = Faq::orderBy('sort_order')->get();
        $whyUs = WhyUs::orderBy('sort_order')->get();
        $settings = Setting::all();
        $activeTab = request('tab', 'about');

        return view('dashboard.admin.info-center', compact('faqs', 'whyUs', 'settings', 'activeTab'));
    }

    public function updateInfoCenter(Request $request)
    {
        $rules = [
            'settings' => 'required|array',
        ];

        $activeTab = $request->input('active_tab', 'about');

        if ($activeTab === 'terms') {
            $rules['settings.terms_umum'] = 'required|string|filled';
            $rules['settings.terms_dokumen'] = 'required|string|filled';
            $rules['settings.terms_pembayaran'] = 'required|string|filled';
            $rules['settings.terms_etika'] = 'required|string|filled';
        }

        if ($activeTab === 'privacy') {
            $rules['settings.privacy_pengumpulan'] = 'required|string|filled';
            $rules['settings.privacy_penggunaan'] = 'required|string|filled';
            $rules['settings.privacy_perlindungan'] = 'required|string|filled';
        }

        $request->validate($rules);

        foreach ($request->settings as $key => $value) {
            $isProtected = str_starts_with($key, 'terms_') || str_starts_with($key, 'privacy_');
            if ($isProtected && empty($value)) {
                $existing = Setting::where('key', $key)->first();
                if ($existing && strlen((string) $existing->value) > 0) {
                    continue;
                }
            }

            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        if (!isset($request->settings['booking_prune_schedule_enabled'])) {
            Setting::updateOrCreate(['key' => 'booking_prune_schedule_enabled'], ['value' => '0']);
        }

        return redirect()->route('admin.info-center', ['tab' => $request->input('active_tab', 'about')])
            ->with('success', 'Konten informasi berhasil diperbarui.');
    }

    public function settings()
    {
        $settings = Setting::all();
        return view('dashboard.admin.settings', compact('settings'));
    }

    public function referralSettings()
    {
        $settings = Setting::all();
        $stats = [
            'total_users' => \App\Domain\Auth\Models\User::count(),
            'total_referred' => \App\Domain\Auth\Models\User::whereNotNull('referred_by_id')->count(),
            'total_earned' => \App\Domain\Cashback\Models\UserCashback::sum('amount'),
            'total_used' => \App\Domain\Cashback\Models\UserCashback::where('type', 'use')->sum('amount'),
            'pending_withdrawals' => \App\Domain\Cashback\Models\CashbackWithdrawal::where('status', 'pending')->count(),
        ];

        $query = \App\Domain\Auth\Models\User::withCount('downlines')
            ->select('users.*')
            ->selectSub(function ($query) {
                $query->from('user_cashbacks')
                    ->whereColumn('user_id', 'users.id')
                    ->where('type', 'earn')
                    ->selectRaw('COALESCE(SUM(amount), 0)');
            }, 'total_earned')
            ->selectSub(function ($query) {
                $query->from('cashback_withdrawals')
                    ->whereColumn('user_id', 'users.id')
                    ->where('status', 'approved')
                    ->selectRaw('COALESCE(SUM(amount), 0)');
            }, 'total_withdrawn');

        if ($search = request('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(15);

        return view('dashboard.admin.referral_settings', compact('settings', 'stats', 'users'));
    }

    public function referralUserDetail($userId)
    {
        $user = \App\Domain\Auth\Models\User::findOrFail($userId);

        // Referred users (downlines)
        $downlines = \App\Domain\Auth\Models\User::where('referred_by_id', $userId)
            ->with('referrer')
            ->latest()
            ->paginate(20, ['*'], 'downlines_page');

        // Cashback history
        $cashbacks = \App\Domain\Cashback\Models\UserCashback::where('user_id', $userId)
            ->latest()
            ->paginate(20, ['*'], 'cashbacks_page');

        // Stats
        $totalEarned = \App\Domain\Cashback\Models\UserCashback::where('user_id', $userId)->where('type', 'earn')->sum('amount');
        $totalUsed = \App\Domain\Cashback\Models\UserCashback::where('user_id', $userId)->where('type', 'use')->sum('amount');
        $downlinesCount = \App\Domain\Auth\Models\User::where('referred_by_id', $userId)->count();
        $withdrawn = \App\Domain\Cashback\Models\CashbackWithdrawal::where('user_id', $userId)->where('status', 'approved')->sum('amount');

        return view('dashboard.admin.referral_user_detail', compact(
            'user', 'downlines', 'cashbacks', 'totalEarned', 'totalUsed', 'downlinesCount', 'withdrawn'
        ));
    }

    public function updateReferralSettings(Request $request)
    {
        $request->validate([
            'settings' => 'required|array',
        ]);

        foreach ($request->settings as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        if (isset($request->settings['referral_reward_amount'])) {
            \Illuminate\Support\Facades\Cache::forever('admin_referral_reward', (int) $request->settings['referral_reward_amount']);
        }
        if (isset($request->settings['referral_enabled'])) {
            \Illuminate\Support\Facades\Cache::forever('admin_referral_enabled', $request->settings['referral_enabled'] == '1');
        }
        if (isset($request->settings['referral_reward_type'])) {
            \Illuminate\Support\Facades\Cache::forever('admin_referral_reward_type', $request->settings['referral_reward_type']);
        }
        if (isset($request->settings['referral_reward_percent'])) {
            \Illuminate\Support\Facades\Cache::forever('admin_referral_reward_percent', (float) $request->settings['referral_reward_percent']);
        }
        if (isset($request->settings['balance_expiry_months'])) {
            \Illuminate\Support\Facades\Cache::forever('admin_balance_expiry_months', (int) $request->settings['balance_expiry_months']);
        }

        return redirect()->route('admin.referral-settings.index')->with('success', 'Pengaturan Reward & Referral berhasil diperbarui!');
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'settings' => 'nullable|array',
            'settings.web_logo' => 'nullable|image|max:2048',
            'settings.trail_map_image' => 'nullable|image|max:5120',
            'settings.ad_image' => 'nullable|image|max:5120',
            'settings.path_status_open_image' => 'nullable|image|max:5120',
            'settings.path_status_closed_image' => 'nullable|image|max:5120',
            'settings.form_pendaki_pdf' => 'nullable|mimes:pdf|max:10240',
            'settings.booking_daily_limit' => 'nullable|integer|min:1|max:100',
            'settings.popup_image' => 'nullable|image|mimes:png|max:5120',
            'settings.payment_qris_image' => 'nullable|image|max:5120',
        ]);

        $fileKeys = [
            'web_logo',
            'trail_map_image',
            'ad_image',
            'path_status_open_image',
            'path_status_closed_image',
            'form_pendaki_pdf',
            'popup_image',
            'payment_qris_image'
        ];

        $settingsFiles = $request->file('settings') ?? ($request->allFiles()['settings'] ?? []);

        foreach ($request->settings as $key => $value) {
            if (in_array($key, $fileKeys) || $value instanceof \Illuminate\Http\UploadedFile) {
                continue;
            }
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        // Handle file upload: web_logo
        try {
            $webLogoFile = $request->file('settings.web_logo') ?? ($settingsFiles['web_logo'] ?? null);
            if ($webLogoFile && $webLogoFile->isValid()) {
                $path = ImageHelper::uploadWebp($webLogoFile, 'settings/logo');
                $old = Setting::where('key', 'web_logo')->first();
                if ($old && $old->value) {
                    ImageHelper::deleteOld($old->value);
                }
                Setting::updateOrCreate(
                    ['key' => 'web_logo'],
                    ['value' => $path]
                );
            }
        } catch (\Exception $e) {
            Log::error('web_logo upload error: ' . $e->getMessage());
        }

        // Handle remove logo flag
        if ($request->has('remove_settings') && isset($request->remove_settings['web_logo'])) {
            $old = Setting::where('key', 'web_logo')->first();
            if ($old && $old->value) {
                ImageHelper::deleteOld($old->value);
            }
            Setting::updateOrCreate(
                ['key' => 'web_logo'],
                ['value' => '']
            );
        }

        // Handle file upload: trail_map_image
        Log::info('Settings files received:', array_keys($settingsFiles ?: []));
        try {
            if (isset($settingsFiles['trail_map_image']) && $settingsFiles['trail_map_image']->isValid()) {
                $path = ImageHelper::uploadWebp($settingsFiles['trail_map_image'], 'settings/trail-map');
                $old = Setting::where('key', 'trail_map_image')->first();
                if ($old && $old->value) {
                    ImageHelper::deleteOld($old->value);
                }
                Setting::updateOrCreate(
                    ['key' => 'trail_map_image'],
                    ['value' => $path]
                );
                Log::info('trail_map_image saved: ' . $path);
            }
        } catch (\Exception $e) {
            Log::error('trail_map_image upload error: ' . $e->getMessage());
        }

        // Handle file upload: path_status_open_image
        try {
            if (isset($settingsFiles['path_status_open_image']) && $settingsFiles['path_status_open_image']->isValid()) {
                $path = ImageHelper::uploadWebp($settingsFiles['path_status_open_image'], 'settings/path-status');
                $old = Setting::where('key', 'path_status_open_image')->first();
                if ($old && $old->value) {
                    ImageHelper::deleteOld($old->value);
                }
                Setting::updateOrCreate(
                    ['key' => 'path_status_open_image'],
                    ['value' => $path]
                );
            }
        } catch (\Exception $e) {
            Log::error('path_status_open_image upload error: ' . $e->getMessage());
        }

        // Handle remove image flag: path_status_open_image
        if ($request->has('remove_settings') && isset($request->remove_settings['path_status_open_image'])) {
            $old = Setting::where('key', 'path_status_open_image')->first();
            if ($old && $old->value) {
                ImageHelper::deleteOld($old->value);
            }
            Setting::updateOrCreate(
                ['key' => 'path_status_open_image'],
                ['value' => '']
            );
        }

        // Handle file upload: path_status_closed_image
        try {
            if (isset($settingsFiles['path_status_closed_image']) && $settingsFiles['path_status_closed_image']->isValid()) {
                $path = ImageHelper::uploadWebp($settingsFiles['path_status_closed_image'], 'settings/path-status');
                $old = Setting::where('key', 'path_status_closed_image')->first();
                if ($old && $old->value) {
                    ImageHelper::deleteOld($old->value);
                }
                Setting::updateOrCreate(
                    ['key' => 'path_status_closed_image'],
                    ['value' => $path]
                );
            }
        } catch (\Exception $e) {
            Log::error('path_status_closed_image upload error: ' . $e->getMessage());
        }

        // Handle remove image flag: path_status_closed_image
        if ($request->has('remove_settings') && isset($request->remove_settings['path_status_closed_image'])) {
            $old = Setting::where('key', 'path_status_closed_image')->first();
            if ($old && $old->value) {
                ImageHelper::deleteOld($old->value);
            }
            Setting::updateOrCreate(
                ['key' => 'path_status_closed_image'],
                ['value' => '']
            );
        }

        // Handle remove image flag: trail_map_image
        if ($request->has('remove_settings') && isset($request->remove_settings['trail_map_image'])) {
            $old = Setting::where('key', 'trail_map_image')->first();
            if ($old && $old->value) {
                ImageHelper::deleteOld($old->value);
            }
            Setting::updateOrCreate(
                ['key' => 'trail_map_image'],
                ['value' => '']
            );
        }

        // Handle file upload: ad_image
        if (isset($settingsFiles['ad_image']) && $settingsFiles['ad_image']->isValid()) {
            $path = ImageHelper::uploadWebp($settingsFiles['ad_image'], 'settings/ads');
            $old = Setting::where('key', 'ad_image')->first();
            if ($old && $old->value) {
                ImageHelper::deleteOld($old->value);
            }
            Setting::updateOrCreate(
                ['key' => 'ad_image'],
                ['value' => $path]
            );
        }

        // Handle remove image flag: ad_image
        if ($request->has('remove_settings') && isset($request->remove_settings['ad_image'])) {
            $old = Setting::where('key', 'ad_image')->first();
            if ($old && $old->value) {
                ImageHelper::deleteOld($old->value);
            }
            Setting::updateOrCreate(
                ['key' => 'ad_image'],
                ['value' => '']
            );
        }

        // Handle file upload: form_pendaki_pdf
        try {
            if (isset($settingsFiles['form_pendaki_pdf']) && $settingsFiles['form_pendaki_pdf']->isValid()) {
                $file = $settingsFiles['form_pendaki_pdf'];
                $filename = 'form_pendaki_' . time() . '.pdf';
                $path = $file->storeAs('settings/forms', $filename, 'public');
                if ($path === false) {
                    throw new \RuntimeException('Gagal menyimpan file PDF');
                }
                $old = Setting::where('key', 'form_pendaki_pdf')->first();
                if ($old && $old->value) {
                    ImageHelper::deleteOld($old->value);
                }
                Setting::updateOrCreate(
                    ['key' => 'form_pendaki_pdf'],
                    ['value' => $path]
                );
            }
        } catch (\Exception $e) {
            Log::error('form_pendaki_pdf upload error: ' . $e->getMessage());
        }

        // Handle remove PDF
        if ($request->has('remove_settings') && isset($request->remove_settings['form_pendaki_pdf'])) {
            $old = Setting::where('key', 'form_pendaki_pdf')->first();
            if ($old && $old->value) {
                ImageHelper::deleteOld($old->value);
            }
            Setting::updateOrCreate(
                ['key' => 'form_pendaki_pdf'],
                ['value' => '']
            );
        }

        // Handle file upload: popup_image (PNG only, compressed via Intervention Image)
        try {
            if (isset($settingsFiles['popup_image']) && $settingsFiles['popup_image']->isValid()) {
                $file = $settingsFiles['popup_image'];
                $path = ImageHelper::uploadPng($file, 'settings/popup');
                
                $old = Setting::where('key', 'popup_image')->first();
                if ($old && $old->value) {
                    ImageHelper::deleteOld($old->value);
                }
                Setting::updateOrCreate(
                    ['key' => 'popup_image'],
                    ['value' => $path]
                );
            }
        } catch (\Exception $e) {
            Log::error('popup_image upload error: ' . $e->getMessage());
        }

        // Handle remove image flag: popup_image
        if ($request->has('remove_settings') && isset($request->remove_settings['popup_image'])) {
            $old = Setting::where('key', 'popup_image')->first();
            if ($old && $old->value) {
                ImageHelper::deleteOld($old->value);
            }
            Setting::updateOrCreate(
                ['key' => 'popup_image'],
                ['value' => '']
            );
        }

        // Handle file upload: payment_qris_image (QRIS statis untuk pembayaran manual)
        try {
            if (isset($settingsFiles['payment_qris_image']) && $settingsFiles['payment_qris_image']->isValid()) {
                $file = $settingsFiles['payment_qris_image'];
                $path = ImageHelper::uploadWebp($file, 'settings/qris', quality: 90);
                $old = Setting::where('key', 'payment_qris_image')->first();
                if ($old && $old->value) {
                    ImageHelper::deleteOld($old->value);
                }
                Setting::updateOrCreate(
                    ['key' => 'payment_qris_image'],
                    ['value' => $path]
                );
            }
        } catch (\Exception $e) {
            Log::error('payment_qris_image upload error: ' . $e->getMessage());
        }

        // Handle remove image flag: payment_qris_image
        if ($request->has('remove_settings') && isset($request->remove_settings['payment_qris_image'])) {
            $old = Setting::where('key', 'payment_qris_image')->first();
            if ($old && $old->value) {
                ImageHelper::deleteOld($old->value);
            }
            Setting::updateOrCreate(
                ['key' => 'payment_qris_image'],
                ['value' => '']
            );
        }

        Cache::forget('home_page_data_v6');
        Cache::forget('home_page_data');
        Cache::forget('header_cs_contact_v1');
        Cache::forget('footer_trails_v1');
        Cache::forget('site_web_logo_v1');
        Cache::forget('site_web_name_v1');
        Cache::forget('site_pusher_config_v1');
        Cache::forget('api_platform_settings_v2');

        foreach (['booking_prune_schedule_enabled', 'notification_prune_schedule_enabled', 'otp_whatsapp_active'] as $checkboxKey) {
            if (!isset($request->settings[$checkboxKey])) {
                Setting::updateOrCreate(['key' => $checkboxKey], ['value' => '0']);
            }
        }

        return back()->with('success', 'Pengaturan sistem berhasil disimpan.')->with('settings_tab', $request->input('active_tab', 'tab-umum'));
    }

    public function testTelegram(): \Illuminate\Http\RedirectResponse
    {
        $botToken = trim(Setting::getValue('telegram_bot_token') ?? '');
        $chatId = trim(Setting::getValue('telegram_chat_id') ?? '');

        if (!$botToken || !$chatId) {
            return back()->with('error', 'Konfigurasi Telegram (Bot Token & Chat ID) belum diisi.');
        }

        try {
            $response = Http::timeout(15)->get("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => 'Test notifikasi dari sistem Gunung Gede Pangrango.' . "\n\n" . 'Jika Anda menerima pesan ini, konfigurasi Telegram sudah benar.',
            ]);

            if ($response->successful()) {
                return back()->with('success', 'Test Telegram berhasil! Pesan uji coba telah dikirim ke grup.');
            }

            $errData = $response->json();
            $errMsg = $errData['description'] ?? 'Gagal mengirim pesan (response: ' . $response->status() . ')';
            Log::warning('TestTelegram gagal', ['response' => $response->body()]);
            return back()->with('error', 'Telegram Error: ' . $errMsg);
        } catch (\Exception $e) {
            Log::warning('TestTelegram exception: ' . $e->getMessage());
            return back()->with('error', 'Telegram Error: ' . $e->getMessage());
        }
    }

    public function testEmail(Request $request): \Illuminate\Http\RedirectResponse
    {
        $to = $request->input('test_email', auth()->user()->email);
        try {
            Mail::raw('Test email dari GEDEBOOKING', function ($msg) use ($to) {
                $msg->to($to)->subject('Test Email');
            });
            return back()->with('success', 'Email test terkirim ke ' . $to);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }

    public function testWhatsApp(): \Illuminate\Http\RedirectResponse
    {
        $apiUrl = trim(Setting::getValue('whatsapp_api_url') ?? '');
        $apiToken = trim(Setting::getValue('whatsapp_api_token') ?? '');
        $target = trim(Setting::getValue('whatsapp_admin_number') ?? '');
        $provider = trim(Setting::getValue('whatsapp_provider', '') ?? '');

        if (empty($provider)) {
            $provider = str_contains($apiUrl, 'teknorilis') ? 'teknorilis' : 'fonnte';
        }

        if (!$apiToken) {
            return back()->with('error', 'Konfigurasi WhatsApp (API Token) belum diisi.');
        }
        if (!$target) {
            return back()->with('error', 'Nomor WhatsApp Admin (penerima) belum diisi.');
        }

        try {
            $rawMsg = 'Test notifikasi dari sistem GedeBooking. Jika Anda menerima pesan ini, konfigurasi WhatsApp Gateway sudah benar.';
            $cleanMsg = \App\Helpers\NotificationHelper::sanitizeForWhatsApp($rawMsg);

            if ($provider === 'teknorilis') {
                $service = app(\App\Services\TeknorilisWaService::class);
                $res = $service->sendText($target, $cleanMsg, 'test-wa-' . time());
                return back()->with('success', 'Test Teknorilis WA Gateway berhasil! Pesan uji coba telah dikirim ke ' . $target);
            } else {
                $response = Http::timeout(15)->withHeaders([
                    'Authorization' => $apiToken,
                ])->post($apiUrl ?: 'https://api.fonnte.com/send', [
                    'target' => $target,
                    'message' => $cleanMsg,
                ]);

                if ($response->successful()) {
                    return back()->with('success', 'Test WhatsApp berhasil! Pesan uji coba telah dikirim ke ' . $target);
                }

                $errData = $response->json();
                $errMsg = $errData['message'] ?? $errData['description'] ?? $errData['reason'] ?? 'Status HTTP ' . $response->status();
                Log::warning('TestWhatsApp gagal', ['response' => $response->body()]);
                return back()->with('error', 'WhatsApp Error: ' . $errMsg);
            }
        } catch (\Exception $e) {
            Log::warning('TestWhatsApp exception: ' . $e->getMessage());
            return back()->with('error', 'WhatsApp Error: ' . $e->getMessage());
        }
    }

    public function maintenance()
    {
        $settings = Setting::all();
        return view('dashboard.admin.maintenance', compact('settings'));
    }

    public function updateMaintenanceSchedule(Request $request)
    {
        $request->validate([
            'settings' => 'required|array',
        ]);

        if (!isset($request->settings['booking_prune_schedule_enabled'])) {
            $request->settings['booking_prune_schedule_enabled'] = '0';
        }

        foreach ($request->settings as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        return redirect()->back()->with('success', 'Penjadwalan auto-prune berhasil disimpan.');
    }

    public function runPrune(Request $request): \Illuminate\Http\RedirectResponse
    {
        $targets = (array)($request->input('targets') ?? []);
        $months = (int)($request->input('months') ?? 12);
        $dryRun = $request->boolean('dry_run');
        $scope = $request->input('scope', 'soft_deleted');
        $action = $request->input('action', 'delete');

        if (empty($targets)) {
            return back()->with('error', 'Silakan pilih setidaknya satu kategori data untuk dibersihkan.');
        }

        $cutoff = now()->subMonths($months);
        $results = [];

        try {
            if (in_array('bookings', $targets)) {
                $args = [
                    '--months' => $months,
                    '--scope' => $scope,
                ];
                if ($dryRun) $args['--dry-run'] = true;
                if ($action === 'cascade') $args['--cascade'] = true;
                if ($action === 'anonymize') $args['--anonymize'] = true;

                \Artisan::call('bookings:prune', $args);
                $bookingOutput = trim(\Artisan::output());
                $results[] = "Booking: " . (empty($bookingOutput) ? 'Selesai' : $bookingOutput);
            }

            if (in_array('notifications', $targets)) {
                $query = \Illuminate\Support\Facades\DB::table('notifications')->where('created_at', '<=', $cutoff);
                $count = $query->count();
                if ($dryRun) {
                    $results[] = "Notifikasi: Ditemukan {$count} data (Dry-run)";
                } else {
                    $deleted = $query->delete();
                    $results[] = "Notifikasi: Berhasil menghapus {$deleted} data";
                }
            }

            if (in_array('activity_logs', $targets)) {
                if (\Illuminate\Support\Facades\Schema::hasTable('activity_log')) {
                    $query = \Illuminate\Support\Facades\DB::table('activity_log')->where('created_at', '<=', $cutoff);
                    $count = $query->count();
                    if ($dryRun) {
                        $results[] = "Log Aktivitas: Ditemukan {$count} data (Dry-run)";
                    } else {
                        $deleted = $query->delete();
                        $results[] = "Log Aktivitas: Berhasil menghapus {$deleted} data";
                    }
                }
            }

            if (in_array('rental_orders', $targets)) {
                $tableName = (new \App\Domain\Rental\Models\RentalOrder())->getTable();
                if (\Illuminate\Support\Facades\Schema::hasTable($tableName)) {
                    $query = \App\Domain\Rental\Models\RentalOrder::where('created_at', '<=', $cutoff)
                        ->whereIn('status', ['completed', 'cancelled', 'expired']);
                    $count = $query->count();
                    if ($dryRun) {
                        $results[] = "Pesanan Rental: Ditemukan {$count} data (Dry-run)";
                    } else {
                        $ids = $query->pluck('id');
                        \App\Domain\Rental\Models\RentalOrderItem::whereIn('rental_order_id', $ids)->delete();
                        $deleted = $query->delete();
                        $results[] = "Pesanan Rental: Berhasil menghapus {$deleted} data";
                    }
                }
            }

            if (in_array('log_files', $targets)) {
                $logPath = storage_path('logs');
                $files = glob("{$logPath}/*.log");
                $clearedCount = 0;
                foreach ($files as $file) {
                    if (is_file($file)) {
                        if ($dryRun) {
                            $clearedCount++;
                        } else {
                            @file_put_contents($file, '');
                            $clearedCount++;
                        }
                    }
                }
                $modeText = $dryRun ? 'Ditemukan' : 'Dibersihkan';
                $results[] = "Log Files: {$modeText} {$clearedCount} file log";
            }

            $message = implode(' | ', $results);
            return back()->with('success', ($dryRun ? '[SIMULASI DRY-RUN] ' : '[PEMBERSIHAN SELESAI] ') . $message);

        } catch (\Exception $e) {
            Log::error('RunPrune exception: ' . $e->getMessage());
            return back()->with('error', 'Gagal menjalankan pembersihan: ' . $e->getMessage());
        }
    }

    public function clearCache(): \Illuminate\Http\RedirectResponse
    {
        try {
            \Artisan::call('cache:clear');
            \Artisan::call('config:clear');
            \Artisan::call('route:clear');
            \Artisan::call('view:clear');
            return back()->with('success', 'Cache aplikasi, config, route, dan view berhasil dibersihkan!');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal membersihkan cache: ' . $e->getMessage());
        }
    }

    public function storeAdminContact(Request $request)
    {
        $request->validate([
            'label' => 'required|string|max:255',
            'value' => 'required|string|max:255',
        ]);

        AdminContact::create([
            'type' => 'whatsapp',
            'label' => $request->label,
            'value' => $request->value,
            'is_active' => true,
            'is_cs_online' => false,
        ]);

        Cache::forget('header_cs_contact_v1');

        return redirect()->route('admin.settings')->with('success', 'Kontak admin berhasil ditambahkan.');
    }

    public function updateAdminContact($id, Request $request)
    {
        $contact = AdminContact::findOrFail($id);

        $request->validate([
            'label' => 'required|string|max:255',
            'value' => 'required|string|max:255',
        ]);

        $contact->update($request->only(['label', 'value']));

        Cache::forget('header_cs_contact_v1');

        return redirect()->route('admin.settings')->with('success', "Kontak {$contact->label} berhasil diperbarui.");
    }

    public function toggleAdminContact($id, Request $request)
    {
        $contact = AdminContact::findOrFail($id);
        $field = $request->input('field', 'is_active');

        if (!in_array($field, ['is_active', 'is_cs_online', 'is_hotline'])) {
            return back()->with('error', 'Field tidak valid.');
        }

        $contact->update([$field => !$contact->$field]);

        Cache::forget('header_cs_contact_v1');

        return redirect()->route('admin.settings')->with('success', "Status {$contact->label} berhasil diperbarui.");
    }

    public function destroyAdminContact($id)
    {
        $contact = AdminContact::findOrFail($id);
        $contact->delete();

        Cache::forget('header_cs_contact_v1');

        return redirect()->route('admin.settings')->with('success', "Kontak {$contact->label} berhasil dihapus.");
    }
}
