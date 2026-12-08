<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

function setAdminEnv(?string $email, ?string $password): void
{
    foreach (['ADMIN_EMAIL' => $email, 'ADMIN_PASSWORD' => $password] as $key => $value) {
        if ($value === null) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        } else {
            putenv("{$key}={$value}");
            $_ENV[$key] = $_SERVER[$key] = $value;
        }
    }
}

afterEach(fn () => setAdminEnv(null, null));

test('creates only the configured administrator when ADMIN_* is set', function () {
    setAdminEnv('pastor.admin@example.org', 'a-long-secure-password');

    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(1);
    $admin = User::first();
    expect($admin->email)->toBe('pastor.admin@example.org')
        ->and($admin->role)->toBe('administrator')
        ->and(Hash::check('a-long-secure-password', $admin->password))->toBeTrue();
});

test('never overwrites an existing account password', function () {
    $existing = User::factory()->create(['email' => 'pastor.admin@example.org']);
    setAdminEnv('pastor.admin@example.org', 'a-different-password');

    $this->seed(DatabaseSeeder::class);

    expect($existing->fresh()->password)->toBe($existing->password);
});

test('rejects short admin passwords', function () {
    setAdminEnv('pastor.admin@example.org', 'short');

    $this->seed(DatabaseSeeder::class);
})->throws(RuntimeException::class);

test('creates no demo accounts in production', function () {
    app()->detectEnvironment(fn () => 'production');

    // Call the seeder directly: `db:seed` would stop to confirm in production.
    app(DatabaseSeeder::class)->run();

    expect(User::count())->toBe(0);
});

test('creates demo accounts locally when ADMIN_* is not set', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::pluck('email')->all())->toContain('admin@rskmc.org', 'pastor@rskmc.org');
});
