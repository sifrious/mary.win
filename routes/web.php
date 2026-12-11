<?php

use App\Http\Controllers\Games\BrowserGameController;
use App\Http\Controllers\Games\LicensePlateBackgroundController;
use App\Http\Controllers\RepositoryController;
use App\Http\Controllers\RepositoryFilesController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\ProtectGameAccountResponses;
use App\Livewire\Games\FourLetterWords;
use App\Livewire\Games\LicensePlates;
use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Password;
use App\Livewire\Settings\Profile;
use App\Models\ArticleVocabulary;
use App\Models\RepositoryArticle;
use App\Models\RepositoryToRead;
use App\Models\ResearchSource;
use App\Patterns\PatternLibrary;
use App\Tuitor\CourseSnapshot;
use App\Tuitor\Install;
use App\Tuitor\LessonNotes;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', function () {
    // TALKS — LOVED comes from the research library shared with clever/landing.
    // Three of them, reshuffled every load, then shown newest first.
    $talksLoved = ResearchSource::query()
        ->lovedTalks()
        ->with('people')
        ->inRandomOrder()
        ->limit(3)
        ->get()
        ->sortByDesc('date_published')
        ->values();

    return view('home', compact('talksLoved'));
})->name('home');

// Static list of the public, indexable pages. No database, no session.
Route::get('/sitemap.xml', SitemapController::class)
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class])
    ->name('sitemap');

// TALKS — GIVEN: a static page per talk, summary + verified citations.
Route::view('/talks/nativephp-patterns', 'talks.nativephp-patterns')->name('talks.nativephp-patterns');

// RUSTY: draft chapters. Unlisted: noindex, and nothing on the site links here.
Route::view('/rusty/inertia', 'rusty.inertia.index')->name('rusty.inertia');
Route::view('/rusty/inertia/introduction', 'rusty.inertia.introduction')->name('rusty.inertia.introduction');
Route::view('/rusty/inertia/one-struct-two-languages', 'rusty.inertia.one-struct-two-languages')->name('rusty.inertia.one-struct-two-languages');
Route::view('/rusty/inertia/shared-props', 'rusty.inertia.shared-props')->name('rusty.inertia.shared-props');
Route::view('/rusty/inertia/flash-data', 'rusty.inertia.flash-data')->name('rusty.inertia.flash-data');
Route::view('/rusty/inertia/validation-errors', 'rusty.inertia.validation-errors')->name('rusty.inertia.validation-errors');
Route::view('/rusty/inertia/testing-pages', 'rusty.inertia.testing-pages')->name('rusty.inertia.testing-pages');
Route::view('/rusty/inertia/when-a-prop-is-sent', 'rusty.inertia.when-a-prop-is-sent')->name('rusty.inertia.when-a-prop-is-sent');
Route::view('/rusty/inertia/redirects-and-versions', 'rusty.inertia.redirects-and-versions')->name('rusty.inertia.redirects-and-versions');
Route::view('/rusty/inertia/the-root-document', 'rusty.inertia.the-root-document')->name('rusty.inertia.the-root-document');
Route::view('/rusty/inertia/error-pages', 'rusty.inertia.error-pages')->name('rusty.inertia.error-pages');
Route::view('/rusty/inertia/infinite-scroll', 'rusty.inertia.infinite-scroll')->name('rusty.inertia.infinite-scroll');
Route::view('/rusty/inertia/glossary', 'rusty.inertia.glossary')->name('rusty.inertia.glossary');

// RUSTY: Rust tutorials for Laravel developers. Public and indexed.
Route::view('/rusty', 'rusty.index')->name('rusty');
Route::redirect('/rusty/laravel-to-rust', '/rusty');
Route::view('/rusty/laravel-to-rust/01-why-rust-feels-hard-to-php-developers', 'rusty.laravel-to-rust.01-why-rust-feels-hard-to-php-developers')->name('rusty.laravel-to-rust.01-why-rust-feels-hard-to-php-developers');
Route::view('/rusty/laravel-to-rust/02-ownership-without-jargon', 'rusty.laravel-to-rust.02-ownership-without-jargon')->name('rusty.laravel-to-rust.02-ownership-without-jargon');
Route::view('/rusty/laravel-to-rust/03-borrowing-passing-values-without-losing-them', 'rusty.laravel-to-rust.03-borrowing-passing-values-without-losing-them')->name('rusty.laravel-to-rust.03-borrowing-passing-values-without-losing-them');
Route::view('/rusty/laravel-to-rust/04-the-borrow-checker-as-design-feedback', 'rusty.laravel-to-rust.04-the-borrow-checker-as-design-feedback')->name('rusty.laravel-to-rust.04-the-borrow-checker-as-design-feedback');
Route::view('/rusty/laravel-to-rust/05-lifetimes-without-mysticism', 'rusty.laravel-to-rust.05-lifetimes-without-mysticism')->name('rusty.laravel-to-rust.05-lifetimes-without-mysticism');
Route::view('/rusty/laravel-to-rust/06-option-instead-of-null', 'rusty.laravel-to-rust.06-option-instead-of-null')->name('rusty.laravel-to-rust.06-option-instead-of-null');
Route::view('/rusty/laravel-to-rust/07-result-instead-of-exceptions', 'rusty.laravel-to-rust.07-result-instead-of-exceptions')->name('rusty.laravel-to-rust.07-result-instead-of-exceptions');
Route::view('/rusty/laravel-to-rust/08-traits-versus-php-interfaces', 'rusty.laravel-to-rust.08-traits-versus-php-interfaces')->name('rusty.laravel-to-rust.08-traits-versus-php-interfaces');
Route::view('/rusty/laravel-to-rust/09-dependency-assembly-versus-service-container-resolution', 'rusty.laravel-to-rust.09-dependency-assembly-versus-service-container-resolution')->name('rusty.laravel-to-rust.09-dependency-assembly-versus-service-container-resolution');
Route::view('/rusty/laravel-to-rust/10-collections-and-iterators', 'rusty.laravel-to-rust.10-collections-and-iterators')->name('rusty.laravel-to-rust.10-collections-and-iterators');
Route::view('/rusty/laravel-to-rust/11-laravel-jobs-versus-async-rust', 'rusty.laravel-to-rust.11-laravel-jobs-versus-async-rust')->name('rusty.laravel-to-rust.11-laravel-jobs-versus-async-rust');
Route::view('/rusty/laravel-to-rust/12-shared-mutable-state-arc-mutex-and-channels', 'rusty.laravel-to-rust.12-shared-mutable-state-arc-mutex-and-channels')->name('rusty.laravel-to-rust.12-shared-mutable-state-arc-mutex-and-channels');
Route::view('/rusty/laravel-to-rust/13-eloquent-brain-versus-rust-data-modeling', 'rusty.laravel-to-rust.13-eloquent-brain-versus-rust-data-modeling')->name('rusty.laravel-to-rust.13-eloquent-brain-versus-rust-data-modeling');
Route::view('/rusty/laravel-to-rust/14-artisan-versus-cargo-and-custom-commands', 'rusty.laravel-to-rust.14-artisan-versus-cargo-and-custom-commands')->name('rusty.laravel-to-rust.14-artisan-versus-cargo-and-custom-commands');
Route::view('/rusty/laravel-to-rust/15-build-a-laravel-style-application-in-rust', 'rusty.laravel-to-rust.15-build-a-laravel-style-application-in-rust')->name('rusty.laravel-to-rust.15-build-a-laravel-style-application-in-rust');
Route::view('/rusty/laravel-to-rust/16-what-laravels-developer-experience-can-teach-rust', 'rusty.laravel-to-rust.16-what-laravels-developer-experience-can-teach-rust')->name('rusty.laravel-to-rust.16-what-laravels-developer-experience-can-teach-rust');

// RUSTY: Rust design patterns. Public and indexed.
Route::view('/rusty/design-patterns', 'rusty.design-patterns.index')->name('rusty.design-patterns');
Route::view('/rusty/design-patterns/01-composition-root', 'rusty.design-patterns.01-composition-root')->name('rusty.design-patterns.01-composition-root');
Route::view('/rusty/design-patterns/02-builders', 'rusty.design-patterns.02-builders')->name('rusty.design-patterns.02-builders');
Route::view('/rusty/design-patterns/03-newtypes', 'rusty.design-patterns.03-newtypes')->name('rusty.design-patterns.03-newtypes');
Route::view('/rusty/design-patterns/04-typestate', 'rusty.design-patterns.04-typestate')->name('rusty.design-patterns.04-typestate');
Route::view('/rusty/design-patterns/05-commands', 'rusty.design-patterns.05-commands')->name('rusty.design-patterns.05-commands');
Route::view('/rusty/design-patterns/06-functional-core', 'rusty.design-patterns.06-functional-core')->name('rusty.design-patterns.06-functional-core');
Route::view('/rusty/design-patterns/07-strategy', 'rusty.design-patterns.07-strategy')->name('rusty.design-patterns.07-strategy');
Route::view('/rusty/design-patterns/08-enums', 'rusty.design-patterns.08-enums')->name('rusty.design-patterns.08-enums');
Route::view('/rusty/design-patterns/09-typed-results', 'rusty.design-patterns.09-typed-results')->name('rusty.design-patterns.09-typed-results');
Route::view('/rusty/design-patterns/10-actors', 'rusty.design-patterns.10-actors')->name('rusty.design-patterns.10-actors');
Route::view('/rusty/design-patterns/11-adapters', 'rusty.design-patterns.11-adapters')->name('rusty.design-patterns.11-adapters');
Route::view('/rusty/design-patterns/12-raii', 'rusty.design-patterns.12-raii')->name('rusty.design-patterns.12-raii');

// RUSTY: the Rust beginner track. Public and indexed.
Route::view('/rusty/beginner', 'rusty.beginner.index')->name('rusty.beginner');
Route::view('/rusty/beginner/b01-cargo-and-composer', 'rusty.beginner.b01-cargo-and-composer')->name('rusty.beginner.b01-cargo-and-composer');
Route::view('/rusty/beginner/b02-variables-and-types', 'rusty.beginner.b02-variables-and-types')->name('rusty.beginner.b02-variables-and-types');
Route::view('/rusty/beginner/b03-functions-and-control-flow', 'rusty.beginner.b03-functions-and-control-flow')->name('rusty.beginner.b03-functions-and-control-flow');
Route::view('/rusty/beginner/b04-vec-and-hashmap', 'rusty.beginner.b04-vec-and-hashmap')->name('rusty.beginner.b04-vec-and-hashmap');
Route::view('/rusty/beginner/b05-structs-and-methods', 'rusty.beginner.b05-structs-and-methods')->name('rusty.beginner.b05-structs-and-methods');
Route::view('/rusty/beginner/b06-enums-and-match', 'rusty.beginner.b06-enums-and-match')->name('rusty.beginner.b06-enums-and-match');
Route::view('/rusty/beginner/b07-option-and-result', 'rusty.beginner.b07-option-and-result')->name('rusty.beginner.b07-option-and-result');
Route::view('/rusty/beginner/b08-modules-and-crates', 'rusty.beginner.b08-modules-and-crates')->name('rusty.beginner.b08-modules-and-crates');
Route::view('/rusty/beginner/b09-reading-compiler-errors', 'rusty.beginner.b09-reading-compiler-errors')->name('rusty.beginner.b09-reading-compiler-errors');

// PATTERNS: an index and one page per design pattern the talks address.
// Read from resources/patterns/*.php by PatternLibrary. No database, no session.
Route::get('/patterns', function (PatternLibrary $library) {
    return view('patterns.index', [
        'families' => $library->byFamily(),
        'byTalk' => $library->byTalk(),
        'talks' => $library->talks(),
        'cited' => $library->citedSources(),
    ]);
})
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class])
    ->name('patterns.index');

Route::get('/patterns/{slug}', function (PatternLibrary $library, string $slug) {
    $pattern = $library->find($slug);

    abort_if($pattern === null, 404);

    return view('patterns.show', [
        'slug' => $slug,
        'pattern' => $pattern,
        'patterns' => $library->all(),
        'talks' => $library->talks(),
        'sources' => $library->sources(),
    ]);
})
    ->where('slug', '[a-z0-9-]+')
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class])
    ->name('patterns.show');

// TUITOR: how to install and use tuitor, then a page per course and per lesson,
// read from the committed snapshot in resources/data/tuitor (docs/tuitor-snapshot.md).
// Draft courses 404 unless TUITOR_SHOW_DRAFTS is on. Unlisted until Mary approves:
// noindex, not in the sitemap, and nothing on the site links here. No database, no session.
Route::prefix('tuitor')
    ->name('tuitor.')
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class])
    ->group(function () {
        Route::get('/', fn (CourseSnapshot $snapshot, Install $install) => view('tuitor.learn', [
            'courses' => $snapshot->visible(),
            'install' => $install,
        ]))->name('learn');

        Route::get('{course}', function (CourseSnapshot $snapshot, Install $install, string $course) {
            $found = $snapshot->find($course);

            abort_if($found === null, 404);

            return view('tuitor.course', ['course' => $found, 'install' => $install]);
        })->where('course', '[a-z][a-z0-9-]*')->name('course');

        Route::get('{course}/{lesson}', function (CourseSnapshot $snapshot, Install $install, string $course, string $lesson) {
            $found = $snapshot->find($course);
            $current = $found === null ? null : $snapshot->lesson($found, $lesson);

            abort_if($current === null, 404);

            return view('tuitor.lesson', [
                'course' => $found,
                'lesson' => $current,
                'notes' => LessonNotes::parse($snapshot->notes($found, $current) ?? ''),
                'install' => $install,
            ]);
        })->where(['course' => '[a-z][a-z0-9-]*', 'lesson' => '[a-z][a-z0-9-]*'])->name('lesson');
    });

// TALKS — LOVED: the whole list, not just the three the home page deals out.
Route::get('/talks/loved', function () {
    $talksLoved = ResearchSource::query()
        ->lovedTalks()
        ->orderByDesc('date_published')
        ->orderBy('title')
        ->get();

    return view('talks.loved', compact('talksLoved'));
})->name('talks.loved');

// The OMT symbols reference that previously lived at '/'.
Route::get('/omt', function () {
    return view('welcome');
})->name('omt');

// The arcade.
Route::get('/games/four-letter-words', FourLetterWords::class)->name('games.four-letter-words');
Route::get('/games/license-plates', LicensePlates::class)->name('games.license-plates');
Route::get('/games/license-plates/backgrounds', [LicensePlateBackgroundController::class, 'index'])->name('games.license-plates.backgrounds');
Route::get('/games/license-plates/backgrounds/state-plates.zip', [LicensePlateBackgroundController::class, 'zip'])->name('games.license-plates.backgrounds.zip');
Route::get('/games/license-plates/plates/{code}.svg', [LicensePlateBackgroundController::class, 'show'])->where('code', 'generic|[A-Za-z]{2}')->name('games.license-plates.plate');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::get('settings/profile', Profile::class)->name('settings.profile');
    Route::get('settings/password', Password::class)->name('settings.password');
    Route::get('settings/appearance', Appearance::class)->name('settings.appearance');
});

/*
|--------------------------------------------------------------------------
| Kite — GitHub repository reading tool
|--------------------------------------------------------------------------
| Everything lives under the `kite/` URI prefix and the `kite.` route-name
| prefix so nothing collides with the starter kit's dashboard/home/login.
| Ownership is enforced by `can:` middleware backed by RepositoryPolicy /
| RepositoryToReadPolicy.
*/
Route::prefix('kite')->name('kite.')->group(function () {
    // Public landing / entry point.
    Route::view('/', 'kite.index')->name('index');

    Route::middleware('auth')->group(function () {
        // Simple pages (data is pulled inline via auth()->user() in the views).
        Route::view('dashboard', 'kite.dashboard')->name('dashboard');
        Route::view('code', 'kite.code')->name('code');
        Route::view('onboarding', 'kite.onboarding')->name('onboarding');
        Route::view('terms', 'kite.terms')->name('terms.index');
        Route::view('reading-list', 'kite.reading-list')->name('reading-list');

        // Reading page: track last-read, load vocabulary + paginated articles.
        Route::get('reading/{repository?}', function (?string $repository = null) {
            $user = auth()->user();

            if (! $repository) {
                if ($user->last_read_repository_to_read_id && $user->lastReadRepositoryToRead) {
                    return redirect()->route('kite.reading', $user->last_read_repository_to_read_id);
                }

                return view('kite.reading', [
                    'repositoryToRead' => null,
                    'vocabularyTerms' => [],
                    'repositoryArticles' => null,
                ]);
            }

            $repositoryToRead = RepositoryToRead::where('id', $repository)
                ->where('user_id', $user->id)
                ->first();

            if (! $repositoryToRead) {
                return redirect()->route('kite.reading-list')->with('error', 'Repository not found.');
            }

            $user->update(['last_read_repository_to_read_id' => $repositoryToRead->id]);

            $vocabularyTerms = ArticleVocabulary::getVocabularyForLearning($user, $repositoryToRead, PHP_INT_MAX);
            $repositoryArticles = RepositoryArticle::where('repository_to_read_id', $repositoryToRead->id)
                ->where('user_id', $user->id)
                ->orderBy('path')
                ->paginate(20, ['*'], 'files');

            return view('kite.reading', compact('repositoryToRead', 'vocabularyTerms', 'repositoryArticles'));
        })->name('reading');

        // Own repositories: sync / import / select.
        Route::post('repositories/sync', [RepositoryController::class, 'sync'])->name('repositories.sync');
        Route::post('repositories/import', [RepositoryController::class, 'import'])->name('repositories.import');
        Route::get('repositories/fetch-and-select', [RepositoryController::class, 'fetchAndSelect'])->name('repositories.fetch-and-select');
        Route::get('repositories/select', [RepositoryController::class, 'select'])->name('repositories.select');
        Route::post('repositories/update-selection', [RepositoryController::class, 'updateSelection'])->name('repositories.update-selection');

        // A single repository: structure + analysis (ownership via policy).
        Route::get('repositories/{repository}/structure', [RepositoryController::class, 'showStructure'])
            ->middleware('can:view,repository')->name('repositories.structure');
        Route::post('repositories/{repository}/analyze', [RepositoryController::class, 'analyzeStructure'])
            ->middleware('can:update,repository')->name('repositories.analyze');
        Route::post('repositories/{repository}/full-analysis', [RepositoryController::class, 'fullAnalysis'])
            ->middleware('can:update,repository')->name('repositories.full-analysis');
        Route::post('repositories/{repository}/analyze-terms', [RepositoryController::class, 'analyzeTermsOnly'])
            ->middleware('can:update,repository')->name('repositories.analyze-terms');

        // Reading-list (foreign) repository analysis.
        Route::post('repositories-to-read/{repositoryToRead}/analyze', [RepositoryController::class, 'analyzeForReading'])
            ->middleware('can:update,repositoryToRead')->name('repositories-to-read.analyze');

        // Stored files.
        Route::post('repositories/{repository}/kite-read', [RepositoryFilesController::class, 'kiteRead'])
            ->middleware('can:update,repository')->name('repositories.kite-read');
        Route::get('repositories/{repository}/files', [RepositoryFilesController::class, 'index'])
            ->middleware('can:view,repository')->name('repository-files.index');
        Route::get('repositories/{repository}/files/{file}', [RepositoryFilesController::class, 'show'])
            ->middleware('can:view,repository')->scopeBindings()->name('repository-files.show');
        Route::get('repositories/{repository}/files-by-category/{category}', [RepositoryFilesController::class, 'byCategory'])
            ->middleware('can:view,repository')->name('repository-files.by-category');
    });
});

require __DIR__.'/auth.php';

Route::middleware(['throttle:60,1', ProtectGameAccountResponses::class])->group(function () {
    Route::get('/games/four-letter-words/play', [BrowserGameController::class, 'show'])->block(60, 10)->name('games.flw.play');
    Route::post('/games/four-letter-words/play', [BrowserGameController::class, 'submit'])->block(60, 10)->name('games.flw.submit');
    Route::post('/games/four-letter-words/restart', [BrowserGameController::class, 'restart'])->block(60, 10)->name('games.flw.restart');
    Route::post('/games/four-letter-words/save', [BrowserGameController::class, 'save'])->block(60, 10)->name('games.flw.save');
    Route::get('/games/four-letter-words/saved', [BrowserGameController::class, 'saved'])->block(60, 10)->name('games.flw.saved');
    Route::post('/games/four-letter-words/saved/{run}', [BrowserGameController::class, 'resume'])->whereUuid('run')->block(60, 10)->name('games.flw.resume');
    Route::get('/auth/mary', [BrowserGameController::class, 'login'])->block(60, 10)->name('games.flw.login');
    Route::get('/auth/mary/callback', [BrowserGameController::class, 'callback'])->block(60, 10)->name('games.flw.callback');
    Route::post('/auth/mary/logout', [BrowserGameController::class, 'logout'])->block(60, 10)->name('games.flw.logout');
});
