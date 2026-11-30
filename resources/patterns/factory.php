<?php

return [
    'slug' => 'factory',
    'name' => 'Factory Method',
    'family' => 'creational',
    'lineage' => 'Gang of Four, creational (Factory Method); the Laravel Manager is the parameterized form',
    'aka' => ['Manager (Laravel)'],
    'lede' => 'One method decides which object to create, so the code that needs the object never names its class.',
    'scope' => <<<'TXT'
This page covers Factory Method as Laravel ships it: `Illuminate\Support\Manager`, the session manager built on it, and the Socialite manager behind the auth-factories talk. It leaves out Abstract Factory, model factories for tests, and the managers that do not extend `Manager` (the existing ledger lists Cache, Filesystem, Database and Queue). It assumes you have set a driver name in a config file. The strategy page picks up what the created object is used for.
TXT,
    'scene' => <<<'TXT'
The method `createDriver()` on `Illuminate\Support\Manager` kept no list of drivers. It took a string, ran it through `Str::studly()`, put `create` in front and `Driver` behind, and asked `method_exists()` whether the result was a method on itself, the way a switchboard connects any name that turns out to have a line. `SessionManager` had a line for `createCookieDriver`. Then a config file asked for a driver nobody had written, and L108 threw an `InvalidArgumentException` with the name in square brackets.
TXT,
    'body' => [
        <<<'TXT'
Sometimes you need one of a family of objects and the choice arrives late, as a string in a config file or a query parameter. Writing `new` at every call site means a `match` at every call site, and each one has to learn about the next driver you add. There's a simpler way: put the decision in one method and let everything else ask that method. Take a look at Example 1.
TXT,
        <<<'TXT'
The book's Factory Method has subclasses decide which class to instantiate. Its Implementation section also describes a variation where the method takes a parameter that identifies the kind of object, and that variation is the one `Manager` uses. Laravel's 4.2 docs called Manager classes implementations of the Factory design pattern; the wording was gone by 5.0. Example 2 is one of the methods the lookup finds, and Example 3 is the same base class in laravel/socialite.
TXT,
        <<<'TXT'
You can also write the pattern without a framework. Example 4 is from the burger demo that goes with the older design-pattern talks, where a meal class decides between a `ComboOrder` and a `BurgerOrder`.
TXT,
        <<<'TXT'
If you have two drivers and both are yours, I'd start with a `match` in one private method. I'd move to a `Manager` subclass when a package or a second team needs to register a driver you have never seen, because `extend()` and the custom-creator check on L98 exist for that case.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'laracon-us-25',
            'where' => 'pattern 2 of 9, slides 41–50',
            'said' => 'Names `SessionManager` as the creator and the session drivers as the products: the session service provider registers the manager, and `buildSession()` is shown taking a `CookieSessionHandler` and then a `DatabaseSessionHandler`. The slide summary says the method is determined at runtime.',
            'basis' => 'read',
        ],
        [
            'talk' => 'laracon-au-25',
            'where' => 'whole talk, by its title',
            'said' => 'The recording was not read; the demo checkout for it is laravel/socialite, where `SocialiteManager` extends `Manager` and implements `Contracts\Factory` (Example 3).',
            'basis' => 'title-only',
        ],
    ],
    'examples' => [
        [
            'caption' => 'The lookup that builds a method name',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Support/Manager.php L98–108 (method starts L93)',
            'language' => 'php',
            'code' => <<<'CODE'
        if (isset($this->customCreators[$driver])) {
            return $this->callCustomCreator($driver);
        }

        $method = 'create'.Str::studly($driver).'Driver';

        if (method_exists($this, $method)) {
            return $this->$method();
        }

        throw new InvalidArgumentException("Driver [$driver] not supported.");
CODE,
            'walkthrough' => 'There are three steps. A custom creator registered for this driver name wins first. Otherwise the name becomes a method name: `file` turns into `createFileDriver`. If that method exists on the subclass, it is called and its return value is the driver; if not, the exception names the driver that was asked for. The base class never mentions a concrete driver.',
            'source' => 'S2',
        ],
        [
            'caption' => 'A method the lookup finds',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Session/SessionManager.php L52–59 (class L12; file driver L66–69)',
            'language' => 'php',
            'code' => <<<'CODE'
    protected function createCookieDriver()
    {
        return $this->buildSession(new CookieSessionHandler(
            $this->container->make('cookie'),
            $this->config->get('session.lifetime'),
            $this->config->get('session.expire_on_close')
        ));
    }
CODE,
            'walkthrough' => '`SessionManager extends Manager`, so asking it for the `cookie` driver lands here. The method builds a `CookieSessionHandler` from the container and config and passes it to `buildSession()`, which returns a `Store`. `createFileDriver()` on L66 is one line that defers to `createNativeDriver()`, which does the same with a `FileSessionHandler`. The talk showed the cookie and database handlers; the database one is left out here on purpose.',
            'source' => 'S2',
        ],
        [
            'caption' => 'The same base class in Socialite',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/socialite v5.23.1 (checkout @b0bcd12) · src/SocialiteManager.php L52–59 (class L25, buildProvider() L240)',
            'language' => 'php',
            'code' => <<<'CODE'
    protected function createGithubDriver()
    {
        $config = $this->config->get('services.github');

        return $this->buildProvider(
            GithubProvider::class, $config
        );
    }
CODE,
            'walkthrough' => 'The class line reads `class SocialiteManager extends Manager implements Contracts\Factory`. `Socialite::driver(\'github\')` goes through the same `createDriver()` as Example 1 and arrives at this method, which reads `services.github` and hands a class name to `buildProvider()`. That method checks for `client_id`, `client_secret` and `redirect` before it constructs anything.',
            'source' => 'S19',
        ],
        [
            'caption' => 'A creator in the burger demo',
            'origin' => 'own',
            'class' => 'source-derived',
            'locator' => 'sifrious/design-patterns @1d01800 · FoodOrder.php L75–86',
            'language' => 'php',
            'code' => <<<'CODE'
class LunchMeal implements Order
{
    protected function createMealOrder($type, $burgerName, $drinkName = null): FoodOrder
    {
        if ($type == "combo") {
            return new ComboOrder('lunch', $burgerName, $drinkName);
        }
        if ($type == "burger") {
            return new BurgerOrder('lunch', $burgerName);
        }
    }
}
CODE,
            'walkthrough' => 'The return type is the product interface, `FoodOrder`, and the body picks one of two concrete orders from a string. `DinnerMeal` on L88 has the same method with `dinner` in place of `lunch`. This is the parameterized form again, written by hand. The file is a teaching sketch and was read, not run.',
            'source' => 'S18',
        ],
    ],
    'turn' => <<<'TXT'
The lookup in Example 1 is pleasant to use and it has a cost you only meet later. A driver's existence is a method name assembled from a string at run time, so a search for callers of `createCookieDriver()` finds none, a typo in a config value is found by the first request that needs a session, and your editor cannot tell you which drivers exist without reading every method on the class. Would a `match` have told you sooner? Who, outside your codebase, needs to add a driver, and is that person real?
TXT,
    'testing' => <<<'TXT'
Ask the manager for a driver it has no method for and assert the exception: `expect(fn () => app('session')->driver('fax'))->toThrow(InvalidArgumentException::class, 'Driver [fax] not supported.')`. Then register a creator with `extend('fax', ...)` and assert the same call no longer throws. If the base class held a fixed list of drivers, the second assertion would fail.
TXT,
    'tldr' => '`Manager::createDriver()` turns a driver name into a method name and calls it; subclasses such as `SessionManager` and `SocialiteManager` supply one `create...Driver()` method per product. That is the book\'s Factory Method in its parameterized form.',
    'related' => ['strategy', 'builder', 'singleton', 'inversion-of-control'],
    'bibliography' => [
        ['source' => 'S1', 'locator' => 'Factory Method, Intent; Implementation, item 2 (parameterized factory methods)'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Support/Manager.php L93–109; src/Illuminate/Session/SessionManager.php L12, L52–59, L66–69, L76–80, L196–205'],
        ['source' => 'S4', 'locator' => 'extending.md L17'],
        ['source' => 'S17', 'locator' => 'talk-02-.txt, slides 41–50; patterns.json episode 2'],
        ['source' => 'S18', 'locator' => 'FoodOrder.php L7–11, L61–99; README.md, Factory Pattern'],
        ['source' => 'S19', 'locator' => 'src/SocialiteManager.php L25, L52–59, L240–255'],
    ],
    'unverified' => [
        'The Laracon AU 2025 recording was not read. Nothing on this page describes what that talk said.',
        'The book\'s Intent and the parameterized-factory item come from the existing claims ledger and the vault\'s term notes; the book text was not opened in this session.',
        'The Laravel 4.2 docs wording and the list of managers that do not extend `Manager` come from the existing ledger and were not re-opened here.',
        'The test under Testing was not written or run, and the exact exception message was read from L108, not observed.',
        '`FoodOrder.php` was read, not executed. As written, `LunchMeal implements Order` names an abstract class, which PHP 8.3 rejects when the class is declared.',
    ],
];
