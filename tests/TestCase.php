<?php

declare(strict_types=1);

namespace Rapidez\StatamicSemanticSearch\Tests;

use Illuminate\Foundation\Application;
use Rapidez\SemanticSearch\SemanticSearchServiceProvider;
use Rapidez\StatamicSemanticSearch\StatamicSemanticSearchServiceProvider;
use Statamic\Facades\Site;
use Statamic\Testing\AddonTestCase;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;
use TorMorten\Eventy\EventServiceProvider;

abstract class TestCase extends AddonTestCase
{
    use PreventsSavingStacheItemsToDisk;

    protected string $addonServiceProvider = StatamicSemanticSearchServiceProvider::class;

    protected function setUp(): void
    {
        parent::setUp();

        Site::setSites([
            'nl' => ['name' => 'NL', 'url' => '/', 'locale' => 'nl_NL', 'attributes' => ['magento_store_id' => 1]],
            'de' => ['name' => 'DE', 'url' => '/de/', 'locale' => 'de_DE', 'attributes' => ['magento_store_id' => 2]],
        ]);
    }

    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            EventServiceProvider::class,
            SemanticSearchServiceProvider::class,
            ...parent::getPackageProviders($app),
        ];
    }
}
