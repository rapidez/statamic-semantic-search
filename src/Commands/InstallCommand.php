<?php

declare(strict_types=1);

namespace Rapidez\StatamicSemanticSearch\Commands;

use Illuminate\Console\Command;
use Rapidez\StatamicSemanticSearch\Support\SemanticSearchGlobals;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Site;

class InstallCommand extends Command
{
    protected $signature = 'rapidez:statamic-semantic-search:install';

    protected $description = 'Create the semantic search global set for all sites';

    public function handle(): int
    {
        if (GlobalSet::find(SemanticSearchGlobals::HANDLE)) {
            $this->components->info('The semantic search global set already exists.');

            return static::SUCCESS;
        }

        $default = Site::default()->handle();

        GlobalSet::make(SemanticSearchGlobals::HANDLE)
            ->title('Semantic search')
            ->sites(Site::all()->mapWithKeys(fn ($site): array => [$site->handle() => $site->handle() === $default ? null : $default])->all())
            ->save();

        $this->components->info('The semantic search global set is created.');

        return static::SUCCESS;
    }
}
