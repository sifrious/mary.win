<?php

namespace App\Providers;

use App\Analysis\HttpCodeAnalyzer;
use App\Analysis\NullCodeAnalyzer;
use App\Contracts\CodeAnalyzer;
use App\Services\MailingList\MailingListSyncer;
use App\Services\MailingList\NullMailingListSyncer;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Mailing list providers this application knows how to talk to. Adding a
     * real email service provider means adding one entry here and pointing
     * MAILING_LIST_SYNCER at it; no calling code changes.
     */
    protected const MAILING_LIST_SYNCERS = [
        'null' => NullMailingListSyncer::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The AI analysis backend lives behind this single binding.
        // With no endpoint configured the app runs green on the NullCodeAnalyzer;
        // set services.analyzer.endpoint (Langflow / LangChain / LangGraph) to enable it.
        $this->app->singleton(CodeAnalyzer::class, function ($app) {
            $config = config('services.analyzer');

            if (empty($config['endpoint'])) {
                return new NullCodeAnalyzer;
            }

            return new HttpCodeAnalyzer(
                http: $app->make(Http::class),
                endpoint: $config['endpoint'],
                apiKey: $config['api_key'] ?? null,
                timeout: (int) ($config['timeout'] ?? 60),
            );
        });

        $this->app->singleton(MailingListSyncer::class, function (): MailingListSyncer {
            // env() turns MAILING_LIST_SYNCER=null into a PHP null, and a blank
            // value into an empty string. Both mean "no provider".
            $configured = config('mailing-list.syncer');
            $driver = blank($configured) ? 'null' : (string) $configured;

            // Fail loudly at resolution rather than silently dropping people
            // from the downstream list because of a typo in configuration.
            if (! array_key_exists($driver, self::MAILING_LIST_SYNCERS)) {
                throw new InvalidArgumentException(
                    "Unsupported MAILING_LIST_SYNCER [{$driver}]. Supported: "
                    .implode(', ', array_keys(self::MAILING_LIST_SYNCERS)).'.'
                );
            }

            return $this->app->make(self::MAILING_LIST_SYNCERS[$driver]);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
