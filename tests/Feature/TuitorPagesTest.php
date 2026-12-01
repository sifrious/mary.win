<?php

use App\Tuitor\CourseSnapshot;
use App\Tuitor\Install;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

/*
| The tuitor pages: /tuitor, /tuitor/{course}, /tuitor/{course}/{lesson}.
| Courses come from the snapshot in resources/data/tuitor/courses
| (docs/tuitor-snapshot.md). Gate tests build their own snapshot in a
| temporary directory and point config('tuitor.courses_path') at it.
*/

// The home page reads the database; the unlisted test requests it.
uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'tuitor.install_command' => null,
        'tuitor.catalog' => null,
        'tuitor.show_drafts' => false,
    ]);
});

afterEach(function () {
    if (isset($this->tuitorDir)) {
        File::deleteDirectory($this->tuitorDir);
    }
});

/**
 * Write a one-course snapshot to a temporary directory and point the pages at it.
 * $approve lists the items to approve with their current hashes.
 *
 * @param  list<string>  $approve
 */
function tuitorSnapshot(object $test, array $approve = [], string $notes = "# Ignored title\n\nThe lede.\n\n## Body section\n\nBody text with `code`.\n\n## Try it in tuitor\n\n```sh\ntuitor start demo-01@1\n```\n\n## Sources\n\n- A source.\n"): string
{
    $test->tuitorDir = sys_get_temp_dir().'/tuitor-pages-'.bin2hex(random_bytes(4));
    $dir = $test->tuitorDir.'/demo';
    File::ensureDirectoryExists($dir.'/notes');

    File::put($dir.'/course.json', json_encode([
        'course_id' => 'demo',
        'title' => 'Demo Course',
        'summary' => 'A course for the tests.',
        'audience' => 'Tests.',
        'status' => 'draft',
        'tools' => [],
        'lessons' => [
            ['lesson_id' => 'demo-02', 'position' => 2, 'title' => 'Second lesson', 'goal' => 'Do the second thing.', 'notes' => 'notes/02-second.md', 'pack' => null, 'sources' => []],
            ['lesson_id' => 'demo-01', 'position' => 1, 'title' => 'First lesson', 'goal' => 'Do the first thing.', 'notes' => 'notes/01-first.md', 'pack' => ['pack_id' => 'demo-01', 'version' => 1], 'sources' => []],
        ],
    ], JSON_PRETTY_PRINT)."\n");
    File::put($dir.'/notes/01-first.md', $notes);
    File::put($dir.'/notes/02-second.md', "# Second lesson\n\nSecond lede.\n");

    tuitorApprove($dir, $approve);
    config(['tuitor.courses_path' => $test->tuitorDir]);

    return $dir;
}

/** @param  list<string>  $items */
function tuitorApprove(string $dir, array $items): void
{
    if ($items === []) {
        return;
    }

    sort($items);

    File::put($dir.'/approvals.json', json_encode([
        'course_id' => basename($dir),
        'approvals' => array_map(fn (string $item) => [
            'item' => $item,
            'sha256' => str_starts_with($item, 'pack:') ? str_repeat('a', 64) : hash_file('sha256', $dir.'/'.$item),
            'approved_by' => 'Test Reviewer',
            'approved_at' => '2026-11-30T23:10:00-05:00',
        ], $items),
    ], JSON_PRETTY_PRINT)."\n");
}

const TUITOR_DEMO_ITEMS = ['course.json', 'notes/01-first.md', 'notes/02-second.md', 'pack:demo-01@1'];

test('the learn page renders and keeps the public-page promises', function () {
    $html = $this->get('/tuitor')->assertOk()
        ->assertSee('Lessons that check your work in')
        ->assertSee('<code>$other = $action</code> looks like a copy.', false)
        ->assertSee('So the check passes.')
        ->assertSee('A course appears here once every part of it is approved.')
        ->assertDontSee('Drafts appear too')
        ->assertSeeInOrder(['See it', 'What makes it', 'How it', 'The', 'courses.', 'Get', 'Everyday', 'Connect your'], false)
        ->assertSee('tuitor mcp-config')
        ->assertSee('--client claude-code')
        ->assertSee('tuitor_check')
        ->assertSee('tuitor_notes')
        ->assertSee('Met with hints.')
        ->assertSee('TUITOR, IN ALPHA')
        ->assertSee('only when you confirm one')
        ->getContent();

    foreach (['courses', 'notes', 'start', 'next', 'run', 'answer', 'check', 'hint', 'ask', 'progress'] as $command) {
        expect($html)->toContain('<code>tuitor '.$command);
    }

    expect(substr_count($html, '<main'))->toBe(1)
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('<meta name="robots" content="noindex, nofollow" />')
        ->and($html)->not->toContain('csrf-token');
});

test('the learn page has meta and open graph tags built from the app url', function () {
    config(['app.url' => 'https://mary.win']);

    $html = $this->get('/tuitor', ['Host' => 'evil.example'])->assertOk()->getContent();

    expect($html)->toContain('<link rel="canonical" href="https://mary.win/tuitor" />')
        ->and($html)->toContain('<meta property="og:url" content="https://mary.win/tuitor" />')
        ->and($html)->toContain('<meta property="og:type" content="website" />')
        ->and($html)->toContain('<meta property="og:title" content="tuitor: lessons that check your work in your own project" />')
        ->and($html)->toContain('<meta property="og:site_name" content="mary.win" />')
        ->and($html)->toContain('<meta name="twitter:card" content="summary" />')
        ->and($html)->toMatch('/<meta property="og:description" content="[^"]{40,}" \/>/')
        ->and($html)->toMatch('/<meta name="description" content="[^"]{40,}" \/>/')
        ->and($html)->not->toContain('evil.example');
});

test('the learn page sells only what is built', function () {
    $page = $this->get('/tuitor')->assertOk()->getContent();
    $html = html_entity_decode(strip_tags(substr($page, strpos($page, '<main'), strpos($page, '</main>') - strpos($page, '<main'))));

    // Mary writes the puns; the slot stays a slot.
    expect($html)->toContain('[pun slot]');

    foreach (['/\$\s?\d/', '/\bpric(e|es|ing)\b/i', '/\bplans?\b/i', '/\bpaid\b/i', '/\bfree\b/i', '/\btestimonial/i', '/\b\d[\d,]*\+? (users|developers|learners)\b/i', '/\b(iphone|android|phone app|tv app|hosted mcp)\b/i', '/!/'] as $banned) {
        expect(preg_match($banned, $html, $match))->toBe(0, 'found "'.($match[0] ?? '').'" on /tuitor');
    }
});

test('with no install command or catalog, no page prints an install command', function () {
    config(['tuitor.show_drafts' => true]);

    $this->get('/tuitor')->assertOk()
        ->assertSee(Install::COMING)
        ->assertDontSee('export TUITOR_CATALOG');

    $this->get('/tuitor/laravel-to-rust')->assertOk()->assertSee(Install::COMING);

    $this->get('/tuitor/laravel-to-rust/laravel-to-rust-01')->assertOk()
        ->assertSee(Install::COMING)
        ->assertSee('laravel-to-rust-01@1')
        ->assertDontSee('tuitor start laravel-to-rust-01@1')
        ->assertDontSee('tuitor answer s1');
});

test('without an install command the pages print no commands, even with a catalog set', function (?string $command, ?string $catalog) {
    config(['tuitor.install_command' => $command, 'tuitor.catalog' => $catalog, 'tuitor.show_drafts' => true]);

    $this->get('/tuitor')->assertOk()
        ->assertSee(Install::COMING)
        ->assertDontSee('export TUITOR_CATALOG');

    $this->get('/tuitor/laravel-to-rust/laravel-to-rust-01')->assertOk()
        ->assertDontSee('tuitor start laravel-to-rust-01@1');
})->with([
    'catalog only' => [null, 'https://catalog.example.test/tuitor'],
    'blank strings' => ['  ', ''],
]);

test('the install command alone is enough, because tuitor has a built-in catalog', function () {
    config([
        'tuitor.install_command' => 'brew install example/tap/tuitor',
        'tuitor.catalog' => null,
        'tuitor.show_drafts' => true,
    ]);

    $this->get('/tuitor')->assertOk()
        ->assertDontSee(Install::COMING)
        ->assertSee('brew install example/tap/tuitor')
        ->assertDontSee('export TUITOR_CATALOG')
        ->assertSee("brew install example/tap/tuitor\nmkdir my-lesson", false);

    $this->get('/tuitor/laravel-to-rust/laravel-to-rust-01')->assertOk()
        ->assertDontSee(Install::COMING)
        ->assertSee('tuitor start laravel-to-rust-01@1')
        ->assertSee('tuitor answer s1');
});

test('with a catalog set too, the pages add the line that points tuitor at it', function () {
    config([
        'tuitor.install_command' => 'brew install example/tap/tuitor',
        'tuitor.catalog' => 'https://catalog.example.test/tuitor',
        'tuitor.show_drafts' => true,
    ]);

    $this->get('/tuitor')->assertOk()
        ->assertDontSee(Install::COMING)
        ->assertSee('brew install example/tap/tuitor')
        ->assertSee("brew install example/tap/tuitor\nexport TUITOR_CATALOG=https://catalog.example.test/tuitor\nmkdir my-lesson", false);

    $this->get('/tuitor/laravel-to-rust/laravel-to-rust-01')->assertOk()
        ->assertDontSee(Install::COMING)
        ->assertSee('tuitor start laravel-to-rust-01@1')
        ->assertSee('tuitor answer s1');
});

test('a catalog address with shell characters is quoted', function () {
    expect((new Install('x', 'https://example.test/a b'))->catalogLine())->toBe("export TUITOR_CATALOG='https://example.test/a b'")
        ->and((new Install('x', 'https://example.test/c'))->catalogLine())->toBe('export TUITOR_CATALOG=https://example.test/c');
});

test('a draft course is hidden while drafts are off', function () {
    $this->get('/tuitor')->assertOk()
        ->assertSee('No course is published yet.')
        ->assertDontSee('/tuitor/laravel-to-rust', false);

    $this->get('/tuitor/laravel-to-rust')->assertNotFound();
    $this->get('/tuitor/laravel-to-rust/laravel-to-rust-01')->assertNotFound();
});

test('with drafts on, a draft course renders with the marker and names every unapproved item', function () {
    config(['tuitor.show_drafts' => true]);

    $this->get('/tuitor')->assertOk()->assertSee('Laravel to Rust')->assertSee('Draft, not approved')->assertSee('Drafts appear too, marked');

    $course = $this->get('/tuitor/laravel-to-rust')->assertOk()
        ->assertSee('Draft, not approved')
        ->assertSeeInOrder(['Why Rust feels hard to PHP developers', 'Ownership without jargon', 'Borrowing, passing values without losing them'])
        ->getContent();

    foreach (['course.json', 'notes/01-why-rust-feels-hard.md', 'pack:laravel-to-rust-01@1', 'pack:laravel-to-rust-03@1'] as $item) {
        expect($course)->toContain('<code>'.$item.'</code>');
    }

    $this->get('/tuitor/laravel-to-rust/laravel-to-rust-02')->assertOk()->assertSee('Draft, not approved');
});

test('a course whose every item is approved is public, with no draft marker', function () {
    tuitorApprove(tuitorSnapshot($this), TUITOR_DEMO_ITEMS);

    $this->get('/tuitor')->assertOk()->assertSee('Demo Course')->assertDontSee('Draft, not approved');
    $this->get('/tuitor/demo')->assertOk()->assertDontSee('Draft, not approved')
        ->assertSeeInOrder(['First lesson', 'Second lesson']);
    $this->get('/tuitor/demo/demo-01')->assertOk()->assertDontSee('Draft, not approved');
});

test('a course written by tuitor publish passes the gate as it is', function () {
    // tests/Fixtures/tuitor-published/demo-arrays is the courses/demo-arrays directory that
    // `tuitor publish` (sifrious/vanilla-php-reference PR #74 at 33bfac2) wrote for tuitor's own
    // fixture course after `tuitor approve --all`. Its course.json still says "draft": publish
    // doesn't change status, which is why the gate reads approvals and not status.
    config(['tuitor.courses_path' => base_path('tests/Fixtures/tuitor-published')]);

    $this->get('/tuitor')->assertOk()->assertSee('A test course about PHP arrays')->assertDontSee('Draft, not approved');
    $this->get('/tuitor/demo-arrays')->assertOk()->assertDontSee('Draft, not approved');
    $this->get('/tuitor/demo-arrays/demo-arrays-01')->assertOk()->assertSee('Try it in');
    $this->get('/tuitor/demo-arrays/demo-arrays-02')->assertOk()->assertDontSee('Try it in');
});

test('a course with any item not approved stays a draft', function (array $approve) {
    tuitorSnapshot($this, $approve);

    $this->get('/tuitor/demo')->assertNotFound();
    $this->get('/tuitor/demo/demo-01')->assertNotFound();

    expect((new CourseSnapshot(null, true))->all()['demo']['published'])->toBeFalse();
})->with([
    'nothing approved' => [[]],
    'course.json missing' => [['notes/01-first.md', 'notes/02-second.md', 'pack:demo-01@1']],
    'a notes file missing' => [['course.json', 'notes/01-first.md', 'pack:demo-01@1']],
    'the pack missing' => [['course.json', 'notes/01-first.md', 'notes/02-second.md']],
]);

test('an edit after approval makes the course a draft again', function () {
    $dir = tuitorSnapshot($this, TUITOR_DEMO_ITEMS);
    $this->get('/tuitor/demo')->assertOk();

    File::append($dir.'/notes/02-second.md', "\nAn edit.\n");

    $this->get('/tuitor/demo')->assertNotFound();

    config(['tuitor.show_drafts' => true]);
    $this->get('/tuitor/demo')->assertOk()
        ->assertSee('Draft, not approved')
        ->assertSee('notes/02-second.md')
        ->assertSee('changed since approval');
});

test('approvals for another course or without a reviewer do not count', function (string $mutation) {
    $dir = tuitorSnapshot($this, TUITOR_DEMO_ITEMS);
    $approvals = json_decode(File::get($dir.'/approvals.json'), true);

    match ($mutation) {
        'course_id' => $approvals['course_id'] = 'other',
        'approved_by' => $approvals['approvals'][0]['approved_by'] = '',
        'sha256' => $approvals['approvals'][0]['sha256'] = 'not-a-hash',
    };
    File::put($dir.'/approvals.json', json_encode($approvals));

    $this->get('/tuitor/demo')->assertNotFound();
})->with(['course_id', 'approved_by', 'sha256']);

test('a lesson page renders its notes as the body, then try it, sources and not verified', function () {
    config(['tuitor.show_drafts' => true]);

    $html = $this->get('/tuitor/laravel-to-rust/laravel-to-rust-01')->assertOk()
        ->assertSee('Why Rust feels hard to PHP developers')
        ->assertSee('<code>preview</code>', false)
        ->assertSeeInOrder(['The standards', 'Try it in', 'sources.', 'verified.'], false)
        ->assertSee('Ownership without jargon →')
        ->getContent();

    expect(substr_count($html, '<main'))->toBe(1)
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('<meta name="robots" content="noindex, nofollow" />')
        ->and($html)->not->toContain('csrf-token');
});

test('a lesson without a pack has no try it section', function () {
    tuitorSnapshot($this, TUITOR_DEMO_ITEMS);

    $this->get('/tuitor/demo/demo-01')->assertOk()->assertSee('Try it in');
    $this->get('/tuitor/demo/demo-02')->assertOk()->assertDontSee('Try it in')->assertSee('Second lede.');
});

test('the notes title is not a second h1 and raw html in notes is shown as text', function () {
    tuitorSnapshot($this, TUITOR_DEMO_ITEMS, "# Ignored title\n\nLede <script>alert(1)</script>.\n\n[link](javascript:alert(1))\n");

    $html = $this->get('/tuitor/demo/demo-01')->assertOk()->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->not->toContain('Ignored title')
        ->and($html)->not->toContain('<script>alert(1)</script>')
        ->and($html)->toContain('&lt;script&gt;')
        ->and($html)->not->toContain('javascript:alert');
});

test('unknown and malformed ids are not found', function (string $uri) {
    config(['tuitor.show_drafts' => true]);

    $this->get($uri)->assertNotFound();
})->with(['/tuitor/no-such-course', '/tuitor/laravel-to-rust/no-such-lesson', '/tuitor/Laravel-To-Rust', '/tuitor/laravel-to-rust/..%2Fcourse.json']);

test('the tuitor pages are unlisted', function () {
    config(['tuitor.show_drafts' => true]);

    foreach (['/', '/talks/loved', '/talks/nativephp-patterns', '/patterns', '/sitemap.xml'] as $public) {
        expect($this->get($public)->assertOk()->getContent())->not->toContain('/tuitor');
    }
});

test('every course in the committed snapshot keeps the course format', function () {
    $root = resource_path('data/tuitor/courses');
    $dirs = glob($root.'/*', GLOB_ONLYDIR) ?: [];

    expect($dirs)->not->toBeEmpty();

    foreach ($dirs as $dir) {
        $id = basename($dir);
        $course = json_decode(File::get($dir.'/course.json'), true, 512, JSON_THROW_ON_ERROR);

        expect($course['course_id'])->toBe($id)
            ->and($id)->toMatch(CourseSnapshot::ID)
            ->and($course['status'])->toBeIn(['draft', 'approved', 'published'])
            ->and($course['title'])->not->toMatch('/^\s*[\d\-*•]/')
            ->and($course['lessons'])->not->toBeEmpty();

        $positions = array_column($course['lessons'], 'position');
        expect(count(array_unique($positions)))->toBe(count($positions));

        foreach ($course['lessons'] as $lesson) {
            expect($lesson['lesson_id'])->toMatch(CourseSnapshot::ID)
                ->and($lesson['title'])->not->toMatch('/^\s*[\d\-*•]/')
                ->and($lesson['notes'])->toMatch(CourseSnapshot::NOTES)
                ->and(is_file($dir.'/'.$lesson['notes']))->toBeTrue("{$id}: {$lesson['notes']} is missing");

            if ($lesson['pack'] !== null) {
                expect($lesson['pack']['pack_id'])->toMatch('/^'.preg_quote($id, '/').'-\d{2}$/')
                    ->and($lesson['pack']['version'])->toBeInt();
            }
        }

        // In the snapshot, (new CourseSnapshot)->all() must load every course it holds.
        expect((new CourseSnapshot($root))->all())->toHaveKey($id);
    }
});
