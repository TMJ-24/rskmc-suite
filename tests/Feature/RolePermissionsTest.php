<?php

use App\Models\Member;
use App\Models\User;

function makeMember(): Member
{
    return Member::create([
        'member_number' => 'M'.fake()->unique()->numerify('#####'),
        'first_name'    => 'Test',
        'last_name'     => 'Member',
        'gender'        => 'male',
        'status'        => 'active',
    ]);
}

$staffRoles = ['admin', 'administrator', 'pastoral_staff', 'council_member', 'data_entry_officer'];
$adminRoles = ['admin', 'administrator'];
$nonAdminRoles = ['pastoral_staff', 'council_member', 'data_entry_officer'];

$modulePages = [
    '/members', '/members/create', '/assets', '/baptism-records',
    '/tithes', '/marriage-records', '/funeral-records',
];

test('every staff role can open the record modules', function (string $role) use ($modulePages) {
    $this->actingAs(User::factory()->role($role)->create());

    foreach ($modulePages as $page) {
        $this->get($page)->assertOk();
    }
})->with($staffRoles);

test('every staff role can add a member', function (string $role) {
    $this->actingAs(User::factory()->role($role)->create());

    $this->post('/members', [
        'first_name' => 'New',
        'last_name'  => 'Person',
        'gender'     => 'female',
        'status'     => 'active',
    ])->assertRedirect();

    expect(Member::where('first_name', 'New')->exists())->toBeTrue();
})->with($staffRoles);

test('non-admin roles cannot delete records', function (string $role) {
    $member = makeMember();
    $this->actingAs(User::factory()->role($role)->create());

    $this->delete("/members/{$member->id}")->assertForbidden();

    expect($member->fresh())->not->toBeNull();
})->with($nonAdminRoles);

test('admin roles can delete records', function (string $role) {
    $member = makeMember();
    $this->actingAs(User::factory()->role($role)->create());

    $this->delete("/members/{$member->id}")->assertRedirect();

    expect($member->fresh())->toBeNull();
})->with($adminRoles);

test('non-admin roles cannot reach admin pages', function (string $role) {
    $this->actingAs(User::factory()->role($role)->create());

    $this->get('/users')->assertForbidden();
    $this->get('/audit-logs')->assertForbidden();
    $this->get('/backup')->assertForbidden();
})->with($nonAdminRoles);

test('admin roles can reach admin pages', function (string $role) {
    $this->actingAs(User::factory()->role($role)->create());

    $this->get('/users')->assertOk();
    $this->get('/audit-logs')->assertOk();
    $this->get('/backup')->assertOk();
})->with($adminRoles);

test('guests are sent to login from record modules', function () use ($modulePages) {
    foreach ($modulePages as $page) {
        $this->get($page)->assertRedirect('/login');
    }
});
