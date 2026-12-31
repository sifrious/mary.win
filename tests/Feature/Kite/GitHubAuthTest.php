<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function fakeGithubUser(array $overrides = []): SocialiteUser
{
    $user = new SocialiteUser;
    $user->id = $overrides['id'] ?? '12345';
    $user->nickname = $overrides['nickname'] ?? 'octocat';
    $user->name = $overrides['name'] ?? 'Octo Cat';
    $user->email = $overrides['email'] ?? 'octo@example.com';
    $user->token = 'gho_access_token';
    $user->refreshToken = 'ghr_refresh_token';

    return $user;
}

function mockGithubDriver(SocialiteUser $user): void
{
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($user);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);
}

it('creates a new user on first GitHub login and sends them to onboarding', function () {
    mockGithubDriver(fakeGithubUser());

    $response = $this->get('/auth/github/callback');

    $response->assertRedirect(route('kite.onboarding'));
    $this->assertAuthenticated();

    $user = User::where('github_id', '12345')->first();
    expect($user)->not->toBeNull();
    expect($user->email)->toBe('octo@example.com');
    expect($user->github_token)->toBe('gho_access_token');
});

it('stores OAuth tokens encrypted at rest', function () {
    mockGithubDriver(fakeGithubUser());

    $this->get('/auth/github/callback');

    // The decrypted accessor returns the token...
    $user = User::where('github_id', '12345')->first();
    expect($user->github_token)->toBe('gho_access_token');

    // ...but the raw column is ciphertext, not the plaintext token.
    $raw = DB::table('users')->where('id', $user->id)->value('github_token');
    expect($raw)->not->toBe('gho_access_token');
});

it('logs in an existing user matched by github id and refreshes the token', function () {
    $existing = User::factory()->withGithub()->create([
        'github_id' => '12345',
        'github_token' => 'old_token',
    ]);

    mockGithubDriver(fakeGithubUser());

    $response = $this->get('/auth/github/callback');

    $response->assertRedirect(route('kite.dashboard'));
    $this->assertAuthenticatedAs($existing);
    expect($existing->fresh()->github_token)->toBe('gho_access_token');
    expect(User::count())->toBe(1);
});

it('links GitHub to an existing account matched by a proven email', function () {
    $existing = User::factory()->create([
        'email' => 'octo@example.com',
        'github_id' => null,
    ]);

    mockGithubDriver(fakeGithubUser());

    $this->get('/auth/github/callback')->assertRedirect(route('kite.dashboard'));

    $this->assertAuthenticatedAs($existing);
    expect($existing->fresh()->github_id)->toBe('12345');
    expect($existing->fresh()->github_token)->toBe('gho_access_token');
    expect(User::count())->toBe(1);
});

it('does not link GitHub to an existing account whose email was never proven', function () {
    $unproven = User::factory()->unverified()->create(['email' => 'octo@example.com']);

    mockGithubDriver(fakeGithubUser());

    $this->get('/auth/github/callback')->assertRedirect(route('login'));

    $this->assertGuest();
    expect($unproven->fresh()->github_id)->toBeNull();
    expect($unproven->fresh()->github_token)->toBeNull();
    expect($unproven->fresh()->github_refresh_token)->toBeNull();
    expect(User::count())->toBe(1);
});

it('does not replace the GitHub connection of an account whose email was never proven', function () {
    $unproven = User::factory()->unverified()->withGithub()->create([
        'email' => 'octo@example.com',
        'github_id' => '99999',
        'github_token' => 'token_of_someone_else',
    ]);

    mockGithubDriver(fakeGithubUser());

    $this->get('/auth/github/callback')->assertRedirect(route('login'));

    $this->assertGuest();
    expect($unproven->fresh()->github_id)->toBe('99999');
    expect($unproven->fresh()->github_token)->toBe('token_of_someone_else');
});

it('protects a visitor from an account registered earlier with their address', function () {
    Livewire::test(Register::class)
        ->set('name', 'Someone Else')
        ->set('email', 'octo@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('register')
        ->assertHasNoErrors();
    auth()->logout();

    mockGithubDriver(fakeGithubUser());

    $this->get('/auth/github/callback')->assertRedirect(route('login'));

    $this->assertGuest();
    expect(User::sole()->github_token)->toBeNull();
});

it('tells the visitor on the login page to log in before connecting GitHub', function () {
    User::factory()->unverified()->create(['email' => 'octo@example.com']);

    mockGithubDriver(fakeGithubUser());

    $this->followingRedirects()->get('/auth/github/callback')
        ->assertOk()
        ->assertSee('GitHub was not connected')
        ->assertSee('Log in to that account first');
});

it('leads from the refused sign-in to a connected account after a password login', function () {
    $user = User::factory()->unverified()->create(['email' => 'octo@example.com']);

    mockGithubDriver(fakeGithubUser());

    $this->get('/auth/github/callback')->assertRedirect(route('login'));

    Livewire::test(Login::class)
        ->set('email', 'octo@example.com')
        ->set('password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('kite.index'));

    $this->get('/auth/github/callback')->assertRedirect(route('kite.dashboard'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->github_id)->toBe('12345');
    expect($user->fresh()->github_token)->toBe('gho_access_token');
});

it('signs in by github id even when the email was never proven', function () {
    $existing = User::factory()->unverified()->withGithub()->create([
        'email' => 'octo@example.com',
        'github_id' => '12345',
    ]);

    mockGithubDriver(fakeGithubUser());

    $this->get('/auth/github/callback')->assertRedirect(route('kite.dashboard'));

    $this->assertAuthenticatedAs($existing);
    expect($existing->fresh()->github_token)->toBe('gho_access_token');
});

it('redirects to login with an error when GitHub auth fails', function () {
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andThrow(new RuntimeException('bad state'));
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

    $response = $this->get('/auth/github/callback');

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('error');
    $this->assertGuest();
});

it('shows the failed GitHub sign-in message on the login page', function () {
    $this->withSession(['error' => 'GitHub authentication failed. Please try again.'])
        ->get(route('login'))
        ->assertOk()
        ->assertSee('GitHub authentication failed. Please try again.');
});

it('links GitHub to the signed-in account when its email was never proven', function () {
    $user = User::factory()->unverified()->create(['email' => 'octo@example.com']);

    mockGithubDriver(fakeGithubUser());

    $this->actingAs($user)->get('/auth/github/callback')->assertRedirect(route('kite.dashboard'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->github_id)->toBe('12345');
    expect($user->fresh()->github_token)->toBe('gho_access_token');
});

it('links GitHub to the already-authenticated account instead of matching by email', function () {
    // Account email deliberately differs from the GitHub email (octo@example.com),
    // so email-matching would have created/attached the wrong account.
    $user = User::factory()->create([
        'email' => 'someone-else@example.com',
        'github_id' => null,
        'github_token' => null,
    ]);

    mockGithubDriver(fakeGithubUser());

    $this->actingAs($user)->get('/auth/github/callback');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->github_id)->toBe('12345');
    expect($user->fresh()->github_token)->toBe('gho_access_token');
    // No second account was created despite the email mismatch.
    expect(User::count())->toBe(1);
});
