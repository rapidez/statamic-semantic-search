<?php

declare(strict_types=1);

namespace Rapidez\StatamicSemanticSearch\Support;

use Illuminate\Support\Facades\Cache;
use Rapidez\StatamicSemanticSearch\Actions\ResolveAttributeCodesAction;
use Rapidez\StatamicSemanticSearch\Actions\ResolveCategoryPathsAction;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Site;

class SemanticSearchGlobals
{
    public const HANDLE = 'semantic_search';

    /**
     * @return array<string, mixed>
     */
    public static function values(): array
    {
        $site = static::siteHandle();

        return Cache::rememberForever(static::cacheKey($site), fn (): array => app(ResolveCategoryPathsAction::class)(app(ResolveAttributeCodesAction::class)(
            GlobalSet::find(static::HANDLE)?->in($site)?->values()->all() ?? []
        )));
    }

    public static function forget(): void
    {
        Site::all()->each(fn ($site) => Cache::forget(static::cacheKey($site->handle())));
    }

    protected static function siteHandle(): string
    {
        $site = Site::all()->first(fn ($site): bool => ($site->attributes()['magento_store_id'] ?? null) === config('rapidez.store'));

        return $site?->handle() ?? config()
            ->string('rapidez.store_code');
    }

    protected static function cacheKey(string $site): string
    {
        return 'statamic-semantic-search-' . $site;
    }
}
