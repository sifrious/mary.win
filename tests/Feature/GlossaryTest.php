<?php

use App\Models\Citation;
use App\Models\Concept;
use App\Models\DefinitionStatement;
use App\Models\ResearchSource;
use Database\Seeders\GlossarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('the glossary seeder loads every term, statement and source in the data file', function () {
    $data = json_decode((string) file_get_contents(database_path('data/glossary.json')), true);

    $this->seed(GlossarySeeder::class);

    expect(Concept::count())->toBe(count($data['terms']))
        ->and(DefinitionStatement::count())->toBe(array_sum(array_map(fn ($term) => count($term['statements']), $data['terms'])))
        ->and(ResearchSource::where('vault_path', 'like', 'glossary/%')->count())->toBe(count($data['sources']));
});

test('the glossary seeder can run twice without duplicating anything', function () {
    $this->seed(GlossarySeeder::class);
    $counts = [Concept::count(), DefinitionStatement::count(), Citation::count(), ResearchSource::count()];

    $this->seed(GlossarySeeder::class);

    expect([Concept::count(), DefinitionStatement::count(), Citation::count(), ResearchSource::count()])->toBe($counts);
});

test('a glossary entry shows its definition, its language tags and a link into the bibliography', function () {
    $this->seed(GlossarySeeder::class);

    $source = ResearchSource::where('url', 'https://doc.rust-lang.org/book/ch05-01-defining-structs.html')->firstOrFail();

    $this->get('/glossary')
        ->assertOk()
        ->assertSee('<section class="gl-term" id="struct">', false)
        ->assertSee('A struct bundles related values')
        ->assertSee('<span class="gl-tag">rust</span>', false)
        ->assertSee('<span class="gl-tag">php</span>', false)
        ->assertSee('/bibliography#source-'.$source->id, false);
});

test('the glossary can be filtered to one language tag', function () {
    $this->seed(GlossarySeeder::class);

    $this->get('/glossary?tag=inertia')
        ->assertOk()
        ->assertSee('id="page-object"', false)
        ->assertDontSee('id="borrow-checker"', false);

    // An unknown tag is ignored rather than producing an empty page.
    $this->get('/glossary?tag=cobol')->assertOk()->assertSee('id="borrow-checker"', false);
});

test('the bibliography lists a cited source with its link and the terms that cite it', function () {
    $this->seed(GlossarySeeder::class);

    $source = ResearchSource::where('url', 'https://doc.rust-lang.org/book/ch05-01-defining-structs.html')->firstOrFail();

    $this->get('/bibliography')
        ->assertOk()
        ->assertSee('id="source-'.$source->id.'"', false)
        ->assertSee('https://doc.rust-lang.org/book/ch05-01-defining-structs.html', false)
        ->assertSee('/glossary#struct', false);
});

test('the bibliography leaves out sources the glossary does not cite', function () {
    $this->seed(GlossarySeeder::class);
    ResearchSource::create(['title' => 'An Uncited Talk', 'type' => ResearchSource::TYPE_TALK, 'is_visible' => true]);

    $this->get('/bibliography')->assertOk()->assertDontSee('An Uncited Talk');
});

test('the glossary and bibliography are unlisted', function () {
    $this->seed(GlossarySeeder::class);

    foreach (['/glossary', '/bibliography'] as $uri) {
        expect($this->get($uri)->assertOk()->getContent())->toContain('<meta name="robots" content="noindex, nofollow" />');
    }

    $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($sitemap)->not->toContain('/glossary')->not->toContain('/bibliography');
});

test('the pages render an empty state before the glossary is seeded', function () {
    $this->get('/glossary')->assertOk()->assertSee('No terms have been loaded yet.');
    $this->get('/bibliography')->assertOk()->assertSee('No sources have been loaded yet.');
});

test('the pages render an empty state when the glossary tables do not exist', function () {
    Schema::drop('citations');
    Schema::drop('concept_related');
    Schema::drop('concept_definition_cluster');
    Schema::drop('definition_statements');
    Schema::drop('definition_clusters');
    Schema::drop('concepts');

    $this->get('/glossary')->assertOk()->assertSee('No terms have been loaded yet.');
    $this->get('/bibliography')->assertOk()->assertSee('No sources have been loaded yet.');
});

test('the old inertia glossary address redirects to the central glossary', function () {
    $this->get('/rusty/inertia/glossary')->assertRedirect('/glossary?tag=inertia');
});
