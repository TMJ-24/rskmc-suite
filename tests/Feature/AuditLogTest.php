<?php

use App\Models\Asset;
use App\Models\AssetMaintenanceLog;
use App\Models\AuditLog;
use App\Models\User;

test('asset maintenance log changes are audited', function () {
    $user = User::factory()->role('data_entry_officer')->create();
    $this->actingAs($user);

    $asset = Asset::create(['name' => 'Church Van', 'category' => 'vehicle', 'condition' => 'good', 'status' => 'active']);

    $this->post("/assets/{$asset->id}/maintenance", [
        'service_date' => '2026-11-01',
        'type'         => 'service',
        'description'  => 'Oil change',
    ])->assertRedirect();

    $log = AssetMaintenanceLog::firstOrFail();
    $entry = AuditLog::where('model_type', AssetMaintenanceLog::class)->where('model_id', $log->id)->first();

    expect($entry)->not->toBeNull()
        ->and($entry->action)->toBe('created')
        ->and($entry->user_id)->toBe($user->id)
        ->and($entry->model_label)->toContain('Church Van');
});
