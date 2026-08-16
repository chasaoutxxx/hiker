<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetTestEnvironment extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:reset-test-environment';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset database for E2E testing: delete all bookings, retain 2 basecamps, recreate test users, and seed fresh quotas';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->warn('Starting database reset for E2E testing...');

        // 1. Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // 2. Truncate transaction-related tables
        $tablesToTruncate = [
            'payments',
            'tickets',
            'booking_members',
            'bookings',
            'reviews',
            'wishlists',
            'notifications',
            'activity_log',
            'expenses',
            'basecamp_revenues',
            'rental_order_items',
            'rental_orders',
            'merchandise_order_items',
            'merchandise_orders',
            'quotas',
            'idempotency_keys',
        ];

        foreach ($tablesToTruncate as $table) {
            DB::table($table)->truncate();
            $this->info("Truncated table: {$table}");
        }

        // 3. Keep exactly 2 basecamps (BC-CBD-01 and BC-GPR-01)
        $allowedCodes = ['BC-CBD-01', 'BC-GPR-01'];
        
        // Delete other basecamp dependencies
        $allowedBasecampIds = DB::table('basecamps')->whereIn('code', $allowedCodes)->pluck('id')->toArray();

        DB::table('packages')->whereNotIn('basecamp_id', $allowedBasecampIds)->delete();
        DB::table('basecamp_facilities')->whereNotIn('basecamp_id', $allowedBasecampIds)->delete();
        DB::table('basecamp_photos')->whereNotIn('basecamp_id', $allowedBasecampIds)->delete();
        DB::table('basecamp_videos')->whereNotIn('basecamp_id', $allowedBasecampIds)->delete();
        DB::table('basecamps')->whereNotIn('code', $allowedCodes)->delete();
        $this->info('Deleted other basecamps and their dependencies, keeping BC-CBD-01 & BC-GPR-01.');

        // Activate remaining basecamps
        DB::table('basecamps')->update([
            'status' => 'active',
            'approved_at' => now(),
        ]);
        $this->info('Activated remaining basecamps.');

        // 4. Ensure correct roles are present
        $superAdminRole = DB::table('roles')->where('name', 'super_admin')->first();
        if (!$superAdminRole) {
            $superAdminRoleId = DB::table('roles')->insertGetId([
                'name' => 'super_admin',
                'guard_name' => 'web',
                'description' => 'Super Administrator Platform',
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $superAdminRoleId = $superAdminRole->id;
        }

        $basecampRole = DB::table('roles')->where('name', 'admin_basecamp')->first();
        if (!$basecampRole) {
            $basecampRoleId = DB::table('roles')->insertGetId([
                'name' => 'admin_basecamp',
                'guard_name' => 'web',
                'description' => 'Admin / Owner Basecamp',
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $basecampRoleId = $basecampRole->id;
        }

        $userRole = DB::table('roles')->where('name', 'pendaki')->first();
        if (!$userRole) {
            $userRoleId = DB::table('roles')->insertGetId([
                'name' => 'pendaki',
                'guard_name' => 'web',
                'description' => 'Pendaki / Regular User',
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $userRoleId = $userRole->id;
        }
        $this->info('Verified role IDs.');

        // 5. Delete all users except target test users
        $testEmails = [
            'admin@gede.com',
            'owner_cibodas@gede.com',
            'owner_putri@gede.com',
            'pendaki@gede.com'
        ];

        DB::table('users')->whereNotIn('email', $testEmails)->delete();
        DB::table('users')->whereIn('email', $testEmails)->delete(); // clear existing to recreate clean

        $bcCibodasId = DB::table('basecamps')->where('code', 'BC-CBD-01')->value('id');
        $bcPutriId = DB::table('basecamps')->where('code', 'BC-GPR-01')->value('id');

        DB::table('users')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'role_id' => $superAdminRoleId,
                'basecamp_id' => null,
                'name' => 'Admin Gede',
                'email' => 'admin@gede.com',
                'password' => Hash::make('password'),
                'phone' => '081234567890',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uuid' => (string) Str::uuid(),
                'role_id' => $basecampRoleId,
                'basecamp_id' => $bcCibodasId,
                'name' => 'Budi Cibodas',
                'email' => 'owner_cibodas@gede.com',
                'password' => Hash::make('password'),
                'phone' => '081234567891',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uuid' => (string) Str::uuid(),
                'role_id' => $basecampRoleId,
                'basecamp_id' => $bcPutriId,
                'name' => 'Andi Putri',
                'email' => 'owner_putri@gede.com',
                'password' => Hash::make('password'),
                'phone' => '081234567892',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uuid' => (string) Str::uuid(),
                'role_id' => $userRoleId,
                'basecamp_id' => null,
                'name' => 'Rian Pendaki',
                'email' => 'pendaki@gede.com',
                'password' => Hash::make('password'),
                'phone' => '081234567893',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        $this->info('Recreated 4 clean default test accounts with password "password".');

        // 6. Seed quotas for today and next 30 days
        $dates = [];
        for ($i = -5; $i <= 30; $i++) {
            $dates[] = now()->addDays($i)->format('Y-m-d');
        }

        $quotaData = [];
        foreach ([$bcCibodasId, $bcPutriId] as $bcId) {
            if (!$bcId) continue;
            foreach ($dates as $date) {
                $quotaData[] = [
                    'basecamp_id' => $bcId,
                    'date' => $date,
                    'quota_limit' => 100,
                    'quota_used' => 0,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        DB::table('quotas')->insert($quotaData);
        $this->info('Generated ample booking quota (limit 100) for next 30 days.');

        // 7. Enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $this->info('Test environment reset completed successfully!');
        return Command::SUCCESS;
    }
}
