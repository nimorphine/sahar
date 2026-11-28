<?php

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ─── Helpers ──────────────────────────────────────────────────────────────────

function makeEmployee(): User
{
    return User::factory()->create(['role' => 'employee', 'department' => 'فنی']);
}

function makeManager(): User
{
    return User::factory()->create(['role' => 'manager', 'department' => 'فنی']);
}

// ─── Dashboard ────────────────────────────────────────────────────────────────

test('authenticated user can view leave dashboard', function () {
    $user = makeEmployee();

    $this->actingAs($user)
        ->get(route('leave.dashboard'))
        ->assertOk()
        ->assertSee('وضعیت امروز');
});

test('guest is redirected from leave dashboard', function () {
    $this->get(route('leave.dashboard'))
        ->assertRedirect(route('login'));
});

// ─── Submission: Remote (auto-approved) ───────────────────────────────────────

test('remote work request is auto-approved on submission', function () {
    $user = makeEmployee();

    $this->actingAs($user)
        ->post(route('leave.store'), [
            'type' => 'remote',
            'jalali_start_date' => '1402/08/01',
            'jalali_end_date' => '1402/08/01',
        ])
        ->assertRedirect(route('leave.dashboard'));

    $this->assertDatabaseHas('leave_requests', [
        'user_id' => $user->id,
        'type' => 'remote',
        'status' => 'approved',
    ]);
});

// ─── Submission: Leave (pending) ──────────────────────────────────────────────

test('daily leave request is stored as pending', function () {
    $user = makeEmployee();

    $this->actingAs($user)
        ->post(route('leave.store'), [
            'type' => 'daily_leave',
            'jalali_start_date' => '1402/08/01',
            'jalali_end_date' => '1402/08/02',
        ])
        ->assertRedirect(route('leave.dashboard'));

    $this->assertDatabaseHas('leave_requests', [
        'user_id' => $user->id,
        'type' => 'daily_leave',
        'status' => 'pending',
    ]);
});

test('hourly leave requires start and end time', function () {
    $user = makeEmployee();

    $this->actingAs($user)
        ->post(route('leave.store'), [
            'type' => 'hourly_leave',
            'jalali_start_date' => '1402/08/01',
            'jalali_end_date' => '1402/08/01',
            // Missing start_time and end_time
        ])
        ->assertSessionHasErrors(['start_time', 'end_time']);
});

test('sick leave is stored as pending', function () {
    $user = makeEmployee();

    $this->actingAs($user)
        ->post(route('leave.store'), [
            'type' => 'sick_leave',
            'jalali_start_date' => '1402/09/01',
            'jalali_end_date' => '1402/09/03',
            'note' => 'بیماری فصلی',
        ])
        ->assertRedirect(route('leave.dashboard'));

    $this->assertDatabaseHas('leave_requests', [
        'user_id' => $user->id,
        'type' => 'sick_leave',
        'status' => 'pending',
    ]);
});

// ─── Approval ─────────────────────────────────────────────────────────────────

test('manager can approve a pending leave request', function () {
    $manager = makeManager();
    $employee = makeEmployee();

    $leaveRequest = LeaveRequest::factory()->pending()->create([
        'user_id' => $employee->id,
        'type' => 'daily_leave',
    ]);

    $this->actingAs($manager)
        ->post(route('leave.approve', $leaveRequest))
        ->assertRedirect(route('leave.dashboard'));

    expect($leaveRequest->fresh()->status)->toBe('approved')
        ->and($leaveRequest->fresh()->approved_by)->toBe($manager->id);
});

test('manager can reject a pending leave request', function () {
    $manager = makeManager();
    $employee = makeEmployee();

    $leaveRequest = LeaveRequest::factory()->pending()->create([
        'user_id' => $employee->id,
        'type' => 'sick_leave',
    ]);

    $this->actingAs($manager)
        ->post(route('leave.reject', $leaveRequest))
        ->assertRedirect(route('leave.dashboard'));

    expect($leaveRequest->fresh()->status)->toBe('rejected');
});

test('employee cannot approve a leave request', function () {
    $employee = makeEmployee();
    $otherEmployee = makeEmployee();

    $leaveRequest = LeaveRequest::factory()->pending()->create([
        'user_id' => $otherEmployee->id,
        'type' => 'daily_leave',
    ]);

    $this->actingAs($employee)
        ->post(route('leave.approve', $leaveRequest))
        ->assertForbidden();
});

// ─── Calendar Events API ──────────────────────────────────────────────────────

test('calendar events endpoint returns json', function () {
    $user = makeEmployee();

    $this->actingAs($user)
        ->getJson(route('leave.events'))
        ->assertOk()
        ->assertJsonIsArray();
});

test('calendar events endpoint handles fullcalendar iso dates with timezone', function () {
    $user = makeEmployee();
    LeaveRequest::factory()->approved()->create([
        'user_id' => $user->id,
        'type' => 'hourly_leave',
        'start_date' => '2026-11-22',
        'end_date' => '2026-11-22',
        'start_time' => '10:00',
        'end_time' => '12:00',
    ]);

    $response = $this->actingAs($user)
        ->getJson(route('leave.events', [
            'start' => '2026-11-20T00:00:00+03:30',
            'end' => '2026-11-27T00:00:00+03:30',
        ]))
        ->assertOk()
        ->assertJsonStructure([
            '*' => [
                'id',
                'title',
                'start',
                'end',
                'backgroundColor',
                'extendedProps' => [
                    'userName',
                    'type',
                    'hours',
                    'note',
                    'isPending',
                ],
            ],
        ]);

    expect($response->json())->not->toBeEmpty();
    expect($response->json()[0]['extendedProps']['hours'])->toBe(2);
});

test('calendar events are filtered by mine', function () {
    $user = makeEmployee();
    $otherUser = makeEmployee();

    LeaveRequest::factory()->approved()->create(['user_id' => $user->id, 'type' => 'remote']);
    LeaveRequest::factory()->approved()->create(['user_id' => $otherUser->id, 'type' => 'remote']);

    $response = $this->actingAs($user)
        ->getJson(route('leave.events', ['filter' => 'mine']))
        ->assertOk();

    expect(collect($response->json())->every(
        fn ($event) => str_contains($event['title'], $user->name)
    ))->toBeTrue();
});

// ─── Model scopes ─────────────────────────────────────────────────────────────

test('approved scope filters correctly', function () {
    LeaveRequest::factory()->approved()->create();
    LeaveRequest::factory()->pending()->create();

    expect(LeaveRequest::approved()->count())->toBe(1);
});

test('pending scope filters correctly', function () {
    LeaveRequest::factory()->pending()->count(3)->create();
    LeaveRequest::factory()->approved()->create();

    expect(LeaveRequest::pending()->count())->toBe(3);
});

// ─── User model helpers ───────────────────────────────────────────────────────

test('isManager returns true for manager role', function () {
    $manager = User::factory()->create(['role' => 'manager']);
    expect($manager->isManager())->toBeTrue();
});

test('isManager returns true for admin role', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    expect($admin->isManager())->toBeTrue();
});

test('isManager returns false for employee role', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    expect($employee->isManager())->toBeFalse();
});
