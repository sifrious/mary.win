<?php

use App\Models\RepositoryToRead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows Continue with GitHub to a guest', function () {
    $this->get(route('kite.index'))
        ->assertOk()
        ->assertSee('Continue with GitHub');
});

it('prompts an authenticated user without a GitHub token to connect', function () {
    $user = User::factory()->create(['github_id' => null, 'github_token' => null]);

    $this->actingAs($user)->get(route('kite.index'))
        ->assertOk()
        ->assertSee('Continue with GitHub')
        ->assertDontSee('Import a Repository');
});

it('shows the import form to an authenticated user who has connected GitHub', function () {
    $user = User::factory()->withGithub()->create();

    $this->actingAs($user)->get(route('kite.index'))
        ->assertOk()
        ->assertSee('Import a Repository')
        ->assertDontSee('Continue with GitHub');
});

it('sends an account without GitHub to the connect page', function (string $method, string $routeName) {
    $user = User::factory()->create(['github_id' => null, 'github_token' => null]);

    $this->actingAs($user)->{$method}(route($routeName))
        ->assertRedirect(route('kite.index'))
        ->assertSessionHas('error', 'Connect GitHub first.');
})->with([
    'sync' => ['post', 'kite.repositories.sync'],
    'import' => ['post', 'kite.repositories.import'],
    'fetch and select' => ['get', 'kite.repositories.fetch-and-select'],
]);

it('sends an account without GitHub to the connect page when analyzing a reading-list repository', function () {
    $user = User::factory()->create(['github_id' => null, 'github_token' => null]);
    $repositoryToRead = RepositoryToRead::factory()->for($user)->create();

    $this->actingAs($user)->post(route('kite.repositories-to-read.analyze', $repositoryToRead))
        ->assertRedirect(route('kite.index'))
        ->assertSessionHas('error', 'Connect GitHub first.');
});
