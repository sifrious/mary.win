<?php

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\ResetPassword;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    Livewire::test(ForgotPassword::class)
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    Livewire::test(ForgotPassword::class)
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) {
        $response = $this->get('/reset-password/'.$notification->token);

        $response->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    Livewire::test(ForgotPassword::class)
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
        $response = Livewire::test(ResetPassword::class, ['token' => $notification->token])
            ->set('email', $user->email)
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->call('resetPassword');

        $response
            ->assertHasNoErrors()
            ->assertRedirect(route('login', absolute: false));

        return true;
    });
});

function resetPasswordThroughEmailedLink(User $user): void
{
    Livewire::test(ResetPassword::class, ['token' => Password::createToken($user)])
        ->set('email', $user->email)
        ->set('password', 'a-new-password')
        ->set('password_confirmation', 'a-new-password')
        ->call('resetPassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('login', absolute: false));

    Auth::forgetGuards();
}

test('a password reset ends a login that was opened before it', function () {
    $user = User::factory()->create();

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasNoErrors();
    $this->get(route('settings.profile'))->assertOk();

    resetPasswordThroughEmailedLink($user);

    $this->get(route('settings.profile'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('a password reset ends a login that was never used since it was opened', function () {
    $user = User::factory()->create();

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasNoErrors();

    resetPasswordThroughEmailedLink($user);

    $this->get(route('settings.profile'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('a first password set through a reset ends logins opened without a password', function () {
    $user = User::factory()->withGithub()->create(['password' => null]);

    Auth::login($user);
    $this->get(route('settings.profile'))->assertOk();

    resetPasswordThroughEmailedLink($user);

    $this->get(route('settings.profile'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('a login opened after the password reset keeps working', function () {
    $user = User::factory()->create();

    resetPasswordThroughEmailedLink($user);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'a-new-password')
        ->call('login')
        ->assertHasNoErrors();
    Auth::forgetGuards();

    $this->get(route('settings.profile'))->assertOk();
    $this->get(route('settings.profile'))->assertOk();
    $this->assertAuthenticatedAs($user);
});

test('a password reset disconnects GitHub and says so', function () {
    $user = User::factory()->withGithub()->create();

    resetPasswordThroughEmailedLink($user);

    expect($user->fresh()->github_id)->toBeNull();
    expect($user->fresh()->github_token)->toBeNull();
    expect($user->fresh()->github_refresh_token)->toBeNull();
    $this->get(route('login'))->assertSee('GitHub was disconnected');
});

test('a password reset does not mention GitHub when it was not connected', function () {
    $user = User::factory()->create();

    resetPasswordThroughEmailedLink($user);

    $this->get(route('login'))
        ->assertSee(__('passwords.reset'))
        ->assertDontSee('GitHub was disconnected');
});
