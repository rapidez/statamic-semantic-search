<?php

declare(strict_types=1);

namespace Rapidez\StatamicSemanticSearch;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Rapidez\StatamicSemanticSearch\Actions\MergeGlobalsIntoConfigAction;
use Rapidez\StatamicSemanticSearch\Commands\InstallCommand;
use Rapidez\StatamicSemanticSearch\Support\SemanticSearchGlobals;
use Statamic\Events\GlobalSetDeleted;
use Statamic\Events\GlobalSetSaved;
use Statamic\Events\GlobalVariablesSaved;
use Statamic\Facades\Blueprint as BlueprintFacade;
use Statamic\Facades\YAML;
use Statamic\Fields\Blueprint;
use Statamic\Fields\BlueprintRepository;
use Statamic\Providers\AddonServiceProvider;
use TorMorten\Eventy\Facades\Eventy;

class StatamicSemanticSearchServiceProvider extends AddonServiceProvider
{
    /**
     * @var list<class-string<Command>>
     */
    protected $commands = [
        InstallCommand::class,
    ];

    public function bootAddon(): void
    {
        // Only used when the project has no resources/blueprints/globals/semantic_search.yaml
        app(BlueprintRepository::class)->setFallback('globals.' . SemanticSearchGlobals::HANDLE, fn (): Blueprint => BlueprintFacade::make()->setContents(
            YAML::file(__DIR__ . '/../resources/blueprints/globals/semantic_search.yaml')->parse()
        ));

        $this->publishes([
            __DIR__ . '/../resources/blueprints/globals/semantic_search.yaml' => resource_path('blueprints/globals/semantic_search.yaml'),
        ], 'rapidez-statamic-semantic-search-blueprint');

        $this->bootFilters();
        $this->bootCacheInvalidation();
    }

    protected function bootFilters(): void
    {
        Eventy::addFilter('semantic-search.config', static fn (array $config): array => app(MergeGlobalsIntoConfigAction::class)($config, SemanticSearchGlobals::values()));

        Eventy::addFilter('semantic-search.exact_numbers', static function (bool $exactNumbers): bool {
            $value = SemanticSearchGlobals::values()['exact_numbers'] ?? null;

            return is_bool($value) ? $value : $exactNumbers;
        });

        Eventy::addFilter('semantic-search.stemmer_overrides', static fn (array $overrides): array => array_values(array_unique([
            ...$overrides,
            ...app(MergeGlobalsIntoConfigAction::class)->stemmerOverrides(SemanticSearchGlobals::values()),
        ])));

        Eventy::addFilter('semantic-search.decompound_words', static fn (array $words): array => array_values(array_unique([
            ...$words,
            ...app(MergeGlobalsIntoConfigAction::class)->decompoundWords(SemanticSearchGlobals::values()),
        ])));
    }

    protected function bootCacheInvalidation(): void
    {
        Event::listen([GlobalVariablesSaved::class, GlobalSetSaved::class, GlobalSetDeleted::class], function (GlobalVariablesSaved|GlobalSetSaved|GlobalSetDeleted $event): void {
            $globalSet = $event instanceof GlobalVariablesSaved ? $event->variables->globalSet() : $event->globals;

            if ($globalSet->handle() !== SemanticSearchGlobals::HANDLE) {
                return;
            }

            SemanticSearchGlobals::forget();

            Cache::forget('cachekey');
        });
    }
}
