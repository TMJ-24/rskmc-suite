<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->dir = storage_path('app/backups');
    @mkdir($this->dir, 0755, true);
    $this->file = 'rskmc-backup-test-'.uniqid().'.sql';
    file_put_contents("{$this->dir}/{$this->file}", "-- test dump\n");
    $this->actingAs(User::factory()->role('administrator')->create());
});

afterEach(fn () => @unlink("{$this->dir}/{$this->file}"));

test('the backup page lists files in storage/app/backups', function () {
    $this->get('/backup')->assertInertia(fn (Assert $page) => $page
        ->component('backup/index', false)
        ->where('backups', fn ($backups) => collect($backups)->pluck('name')->contains($this->file))
    );
});

test('a backup can be downloaded', function () {
    $this->get("/backup/download/{$this->file}")->assertOk()->assertDownload($this->file);
});

test('only plain .sql file names are accepted', function () {
    $this->get('/backup/download/notes.txt')->assertNotFound();
    $this->get('/backup/download/..sql.php')->assertNotFound();
    $this->delete('/backup/.env')->assertNotFound();
});
