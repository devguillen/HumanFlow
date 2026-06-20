<?php

use App\Events\Vacation\VacationApproved;
use App\Events\Vacation\VacationRejected;
use App\Listeners\Vacation\SendVacationApprovedNotification;
use App\Listeners\Vacation\SendVacationRejectedNotification;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\Vacation;
use App\Models\VacationEntitlement;
use App\Notifications\VacationStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company     = Company::factory()->create(['is_active' => true]);
    $this->user        = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->employee    = Employee::factory()->create([
        'company_id' => $this->company->id,
        'user_id'    => $this->user->id,
    ]);
    $this->entitlement = VacationEntitlement::create([
        'employee_id'         => $this->employee->id,
        'acquisition_start'   => now()->subYear(),
        'acquisition_end'     => now()->subDay(),
        'concession_deadline' => now()->addYear(),
        'days_entitled'       => 30,
        'days_taken'          => 0,
        'days_sold'           => 0,
        'status'              => 'available',
    ]);
    $this->vacation = Vacation::create([
        'uuid'           => Str::uuid(),
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->user->id,
        'start_date'     => now()->addDays(30),
        'end_date'       => now()->addDays(44),
        'working_days'   => 14,
        'days_sold'      => 0,
        'status'         => 'approved_hr',
        'is_split'       => false,
        'split_part'     => 1,
    ]);
});

it('vacation status notification toMail returns MailMessage', function () {
    $notification = new VacationStatusNotification($this->vacation, 'approved_hr');
    $mail = $notification->toMail($this->user);
    expect($mail)->toBeInstanceOf(MailMessage::class);
});

it('vacation status notification toMail works for rejected status', function () {
    $notification = new VacationStatusNotification($this->vacation, 'rejected', 'Período bloqueado');
    $mail = $notification->toMail($this->user);
    expect($mail)->toBeInstanceOf(MailMessage::class);
});

it('vacation status notification toMail works for approved_manager status', function () {
    $notification = new VacationStatusNotification($this->vacation, 'approved_manager');
    $mail = $notification->toMail($this->user);
    expect($mail)->toBeInstanceOf(MailMessage::class);
});

it('vacation status notification toArray returns correct structure', function () {
    $notification = new VacationStatusNotification($this->vacation, 'approved_hr');
    $data = $notification->toArray($this->user);

    expect($data['type'])->toBe('vacation_status');
    expect($data['status'])->toBe('approved_hr');
    expect($data['vacation_id'])->toBe($this->vacation->id);
});

it('vacation status notification via returns mail and database', function () {
    $notification = new VacationStatusNotification($this->vacation, 'approved_hr');
    expect($notification->via($this->user))->toBe(['mail', 'database']);
});

it('approved listener dispatches notification to employee user', function () {
    Notification::fake();

    $event    = new VacationApproved($this->vacation, 'hr');
    $listener = new SendVacationApprovedNotification();
    $listener->handle($event);

    Notification::assertSentTo($this->user, VacationStatusNotification::class);
});

it('rejected listener dispatches notification to employee user', function () {
    Notification::fake();

    $event    = new VacationRejected($this->vacation, 'Período indisponível');
    $listener = new SendVacationRejectedNotification();
    $listener->handle($event);

    Notification::assertSentTo($this->user, VacationStatusNotification::class);
});
