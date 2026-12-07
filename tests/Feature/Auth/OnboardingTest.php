<?php

use App\Enums\AccountType;
use App\Livewire\Onboarding;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

it('sends new accounts to onboarding before the account pages', function () {
    $user = User::factory()->notOnboarded()->create();

    $this->actingAs($user)->get('/account/security')->assertRedirect('/onboarding');
    $this->actingAs($user)->get('/onboarding')->assertOk()->assertSeeLivewire(Onboarding::class);
});

it('saves an individual account and returns to the intended page', function () {
    $user = User::factory()->notOnboarded()->create();

    Livewire::actingAs($user)
        ->withQueryParams([])
        ->test(Onboarding::class)
        ->assertDontSee(__('auth.onboarding.email_hint'))
        ->assertDontSee(__('auth.onboarding.account_type'))
        ->set('firstName', '  Giorgi ')
        ->set('lastName', 'Tsintsadze ')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(url('/'));

    expect($user->fresh())
        ->name->toBe('Giorgi Tsintsadze')
        ->account_type->toBe(AccountType::Individual)
        ->onboarded_at->not->toBeNull();
});

it('verifies the phone for a Google account and returns to the intended page', function () {
    $user = User::factory()->google()->notOnboarded()->create(['name' => 'Nino Beridze']);
    session(['url.intended' => url('/account/security')]);

    $component = Livewire::actingAs($user)
        ->test(Onboarding::class)
        ->assertSet('firstName', 'Nino')
        ->assertSet('lastName', 'Beridze')
        ->assertDontSee(__('auth.onboarding.account_type'))
        ->assertSee('+995', false)
        ->set('firstName', 'Nino')
        ->set('lastName', 'Beridze')
        ->set('phone', '555 12 34 56')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('step', 'code')
        ->assertSee(__('auth.otp.code_label'));

    expect($user->fresh()->onboarded_at)->toBeNull();
    expect(smsGateway()->last()['to'])->toBe('+995555123456');

    $component->set('code', lastSmsCode())
        ->call('confirm')
        ->assertHasNoErrors()
        ->assertRedirect(url('/account/security'));

    expect($user->fresh())
        ->name->toBe('Nino Beridze')
        ->phone->toBe('+995555123456')
        ->phone_verified_at->not->toBeNull()
        ->onboarded_at->not->toBeNull()
        ->account_type->toBe(AccountType::Individual);
});

it('rejects an invalid phone and does not send an SMS', function () {
    $user = User::factory()->google()->notOnboarded()->create(['name' => 'Nino Beridze']);

    Livewire::actingAs($user)
        ->test(Onboarding::class)
        ->set('phone', '123')
        ->call('save')
        ->assertHasErrors(['phone' => __('auth.phone.invalid')]);

    expect(smsGateway()->messages)->toBeEmpty();
    expect($user->fresh()->onboarded_at)->toBeNull();
});

it('rejects a phone that belongs to another account', function () {
    User::factory()->create(['phone' => '+995555123456']);
    $user = User::factory()->google()->notOnboarded()->create(['name' => 'Nino Beridze']);

    $component = Livewire::actingAs($user)
        ->test(Onboarding::class)
        ->set('phone', '555 12 34 56')
        ->call('save')
        ->assertHasErrors(['phone']);

    expect($component->errors()->first('phone'))->toBe(__('auth.phone.taken'));
    expect(smsGateway()->messages)->toBeEmpty();
    expect($user->fresh()->onboarded_at)->toBeNull();
});

it('rejects a wrong SMS code and leaves onboarding unfinished', function () {
    $user = User::factory()->google()->notOnboarded()->create(['name' => 'Nino Beridze']);

    $component = Livewire::actingAs($user)
        ->test(Onboarding::class)
        ->set('phone', '555 12 34 56')
        ->call('save')
        ->assertSet('step', 'code');

    $wrong = lastSmsCode() === '0000' ? '1111' : '0000';

    $component->set('code', $wrong)
        ->call('confirm')
        ->assertHasErrors(['code' => trans_choice('enums.otp_error.invalid', 4, ['count' => 4])]);

    expect($user->fresh())
        ->onboarded_at->toBeNull()
        ->phone->toBeNull();
});

it('lets a Google account finish onboarding without a phone', function () {
    $user = User::factory()->google()->notOnboarded()->create(['name' => 'Nino Beridze']);
    session(['url.intended' => url('/account/security')]);

    Livewire::actingAs($user)
        ->test(Onboarding::class)
        ->assertSee(__('auth.phone.skip'))
        ->call('skip')
        ->assertHasNoErrors()
        ->assertRedirect(url('/account/security'));

    expect($user->fresh())
        ->onboarded_at->not->toBeNull()
        ->phone->toBeNull()
        ->account_type->toBe(AccountType::Individual);
});

it('validates the name in the page language', function () {
    app()->setLocale('ka');

    Livewire::actingAs(User::factory()->notOnboarded()->create())
        ->test(Onboarding::class)
        ->set('firstName', '')
        ->set('lastName', '')
        ->call('save')
        ->assertHasErrors(['firstName' => 'required', 'lastName' => 'required']);

    expect(__('validation.required', ['attribute' => __('auth.onboarding.first_name')]))->toContain('სავალდებულოა');
});

it('asks phone sign-ups for their email and keeps it unverified', function () {
    $user = User::factory()->phoneOnly()->notOnboarded()->create(['name' => null]);
    User::factory()->create(['email' => 'taken@example.com']);

    $component = Livewire::actingAs($user)
        ->test(Onboarding::class)
        ->assertSee(__('auth.onboarding.email_hint'))
        ->assertDontSee('5XX XX XX XX', false)
        ->assertDontSee(__('auth.onboarding.account_type'))
        ->set('firstName', 'Nino')
        ->set('lastName', 'Beridze')
        ->call('save')
        ->assertHasErrors(['email' => 'required'])
        ->set('email', 'Taken@Example.com')
        ->call('save')
        ->assertHasErrors(['email' => 'unique']);

    expect($component->errors()->first('email'))->toBe(__('auth.onboarding.email_taken'));

    $component->set('email', ' Nino@Example.com ')->call('save')->assertHasNoErrors();

    expect($user->fresh())
        ->name->toBe('Nino Beridze')
        ->email->toBe('nino@example.com')
        ->email_verified_at->toBeNull()
        ->onboarded_at->not->toBeNull()
        ->account_type->toBe(AccountType::Individual);
});

it('signs up a new number end to end: code, then onboarding', function () {
    $this->postJson('/auth/phone/send', ['phone' => '577 11 22 33'])->assertOk();

    $this->postJson('/auth/phone/verify', ['phone' => '577 11 22 33', 'code' => lastSmsCode()])
        ->assertOk()
        ->assertJson(['redirect' => url('/onboarding')]);

    $user = User::query()->where('phone', '+995577112233')->sole();
    expect($user)->onboarded_at->toBeNull()->phone_verified_at->not->toBeNull();

    $this->get('/account/security')->assertRedirect('/onboarding');

    Livewire::actingAs($user)
        ->test(Onboarding::class)
        ->assertDontSee('5XX XX XX XX', false)
        ->assertSee(__('auth.onboarding.email'));
});
