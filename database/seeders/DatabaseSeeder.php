<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Production: creates one administrator from ADMIN_EMAIL / ADMIN_PASSWORD
     * (and optional ADMIN_NAME). Existing accounts are never modified, so the
     * password only applies the first time.
     *
     * Local/testing without those variables: creates the four demo accounts.
     */
    public function run(): void
    {
        $email    = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if ($email && $password) {
            if (strlen($password) < 12) {
                throw new RuntimeException('ADMIN_PASSWORD must be at least 12 characters.');
            }

            User::firstOrCreate(['email' => $email], [
                'name'              => env('ADMIN_NAME', 'Administrator'),
                'role'              => 'administrator',
                'password'          => Hash::make($password),
                'email_verified_at' => now(),
            ]);

            return;
        }

        if (! app()->environment('local', 'testing')) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD not set — no users created.');

            return;
        }

        $demoUsers = [
            ['name' => 'Pastor Sione Taufa',  'email' => 'pastor@rskmc.org',  'role' => 'pastoral_staff'],
            ['name' => 'Elder Malia Fifita',   'email' => 'council@rskmc.org', 'role' => 'council_member'],
            ['name' => 'Secretary Ana Tonga',  'email' => 'admin@rskmc.org',   'role' => 'administrator'],
            ['name' => 'Data Entry Lupe Vaka', 'email' => 'entry@rskmc.org',   'role' => 'data_entry_officer'],
        ];

        foreach ($demoUsers as $u) {
            User::firstOrCreate(['email' => $u['email']], array_merge($u, [
                'password'          => Hash::make('Password@123'),
                'email_verified_at' => now(),
            ]));
        }
    }
}
