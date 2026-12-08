<?php

use App\Models\Member;
use App\Models\User;

beforeEach(function () {
    Member::create([
        'member_number' => 'M00001',
        'first_name'    => 'Export',
        'last_name'     => 'Person',
        'gender'        => 'female',
        'status'        => 'active',
    ]);
    $this->actingAs(User::factory()->role('pastoral_staff')->create());
});

test('members can be exported to Excel', function () {
    $response = $this->get('/export/members/excel');

    $response->assertOk();
    expect($response->headers->get('content-type'))
        ->toContain('spreadsheetml');
});

test('assets and baptism records can be exported to Excel', function () {
    $this->get('/export/assets/excel')->assertOk();
    $this->get('/export/baptism-records/excel')->assertOk();
});

test('members can be exported to PDF', function () {
    $response = $this->get('/export/members/pdf');

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('pdf');
});
