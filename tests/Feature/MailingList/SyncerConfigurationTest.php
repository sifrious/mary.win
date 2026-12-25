<?php

use App\Services\MailingList\MailingListSyncer;
use App\Services\MailingList\NullMailingListSyncer;
use Dotenv\Dotenv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

/**
 * Load config/mailing-list.php with MAILING_LIST_SYNCER set as a .env file
 * would set it (or absent, for null), so env()'s own conversions apply.
 */
function configureSyncerFromEnv(?string $raw): void
{
    $previous = [
        $_SERVER['MAILING_LIST_SYNCER'] ?? null,
        $_ENV['MAILING_LIST_SYNCER'] ?? null,
        getenv('MAILING_LIST_SYNCER'),
    ];

    unset($_SERVER['MAILING_LIST_SYNCER'], $_ENV['MAILING_LIST_SYNCER']);
    putenv('MAILING_LIST_SYNCER');

    if ($raw !== null) {
        $_SERVER['MAILING_LIST_SYNCER'] = $raw;
    }

    try {
        config(['mailing-list' => require config_path('mailing-list.php')]);
    } finally {
        unset($_SERVER['MAILING_LIST_SYNCER']);

        if ($previous[0] !== null) {
            $_SERVER['MAILING_LIST_SYNCER'] = $previous[0];
        }

        if ($previous[1] !== null) {
            $_ENV['MAILING_LIST_SYNCER'] = $previous[1];
        }

        if ($previous[2] !== false) {
            putenv('MAILING_LIST_SYNCER='.$previous[2]);
        }
    }

    app()->forgetInstance(MailingListSyncer::class);
}

test('an unset, empty or "null" environment value resolves to the null syncer', function (?string $raw) {
    configureSyncerFromEnv($raw);

    expect(app(MailingListSyncer::class))->toBeInstanceOf(NullMailingListSyncer::class);
})->with([
    'unset' => [null],
    'empty' => [''],
    'null' => ['null'],
    '(null)' => ['(null)'],
]);

test('a null, empty or "null" config value resolves to the null syncer', function (?string $value) {
    config(['mailing-list.syncer' => $value]);

    expect(app(MailingListSyncer::class))->toBeInstanceOf(NullMailingListSyncer::class);
})->with([
    'null' => [null],
    'empty' => [''],
    'string null' => ['null'],
]);

test('the value shipped in .env.example serves a signup', function () {
    Mail::fake();

    $example = Dotenv::parse(file_get_contents(base_path('.env.example')));

    expect($example)->toHaveKey('MAILING_LIST_SYNCER');

    configureSyncerFromEnv($example['MAILING_LIST_SYNCER']);

    // An empty form reaches validation only if the controller, and so the
    // syncer it depends on, could be built.
    $this->from('/')->post(route('mailing-list.store'))->assertSessionHasErrors(['email', 'consent']);
});

test('an unknown syncer still throws', function (string $raw) {
    configureSyncerFromEnv($raw);

    expect(fn () => app(MailingListSyncer::class))
        ->toThrow(InvalidArgumentException::class, 'Unsupported MAILING_LIST_SYNCER');
})->with(['typo' => ['nul'], 'unregistered provider' => ['acme'], 'false' => ['false']]);
