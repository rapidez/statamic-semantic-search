<?php

declare(strict_types=1);

namespace Rapidez\StatamicSemanticSearch\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Rapidez\StatamicSemanticSearch\Actions\ResolveAttributeCodesAction;
use Rapidez\StatamicSemanticSearch\Support\SemanticSearchGlobals;
use Rapidez\StatamicSemanticSearch\Tests\TestCase;
use Statamic\Facades\Blueprint;
use Statamic\Facades\GlobalSet;
use TorMorten\Eventy\Facades\Eventy;

class GlobalsHookTest extends TestCase
{
    #[Test]
    public function it_does_not_change_the_config_without_the_global_set(): void
    {
        $this->setStore(1, 'nl');

        $this->assertSame(3000, config('rapidez.semantic-search.semantic.scale'));
    }

    #[Test]
    public function it_applies_the_values_of_the_site_of_the_store_with_the_origin_as_fallback(): void
    {
        $this->partialMock(ResolveAttributeCodesAction::class, function (MockInterface $mock): void {
            $mock->shouldAllowMockingProtectedMethods()->shouldReceive('attributeCodes')->andReturn([141 => 'ebike_type']);
        });

        $this->makeGlobalSet([
            'nl' => ['scale' => 800, 'boost_attributes' => [['attribute' => 141, 'factor' => 2]], 'exact_numbers' => false],
            'de' => ['scale' => 500],
        ]);

        $this->setStore(1, 'nl');
        $this->assertSame(800, config('rapidez.semantic-search.semantic.scale'));
        $this->assertSame(['ebike_type' => 2.0], config('rapidez.semantic-search.boost_attributes'));
        $this->assertFalse(config('rapidez.searchkit.exact_numbers'));

        $this->setStore(2, 'de');
        $this->assertSame(500, config('rapidez.semantic-search.semantic.scale'));
        $this->assertSame(['ebike_type' => 2.0], config('rapidez.semantic-search.boost_attributes'));
    }

    #[Test]
    public function it_adds_the_word_lists_to_the_files(): void
    {
        $this->makeGlobalSet(['nl' => [
            'stemmer_overrides' => [['word' => 'fietsen', 'stem' => 'fiets']],
            'decompound_words'  => ['helm'],
        ]]);
        $this->setStore(1, 'nl');

        $this->assertSame(['fiets => fiets', 'fietsen => fiets'], Eventy::filter('semantic-search.stemmer_overrides', ['fiets => fiets'], 'nl'));
        $this->assertSame(['slot', 'helm'], Eventy::filter('semantic-search.decompound_words', ['slot', 'helm'], 'nl'));
    }

    #[Test]
    public function it_uses_the_new_values_after_the_global_set_is_saved(): void
    {
        $this->makeGlobalSet(['nl' => ['scale' => 800]]);
        $this->setStore(1, 'nl');

        GlobalSet::find(SemanticSearchGlobals::HANDLE)->in('nl')->set('scale', 900)->save();
        $this->setStore(1, 'nl');

        $this->assertSame(900, config('rapidez.semantic-search.semantic.scale'));
    }

    #[Test]
    public function it_supplies_the_blueprint_of_the_package(): void
    {
        $blueprint = Blueprint::find('globals.' . SemanticSearchGlobals::HANDLE);

        $this->assertSame('Scale', $blueprint->field('scale')->display());
        $this->assertSame('grid', $blueprint->field('boost_attributes')->type());
    }

    protected function setStore(int $storeId, string $code): void
    {
        config()->set('rapidez.store', $storeId);
        config()->set('rapidez.store_code', $code);
        Event::dispatch('rapidez:store-set', [['store_id' => $storeId, 'code' => $code]]);
    }

    /**
     * @param  array<string, array<string, mixed>>  $valuesPerSite
     */
    protected function makeGlobalSet(array $valuesPerSite): void
    {
        $globalSet = GlobalSet::make(SemanticSearchGlobals::HANDLE)->sites(['nl' => null, 'de' => 'nl']);
        $globalSet->save();

        foreach ($valuesPerSite as $site => $values) {
            $globalSet->in($site)->data($values)->save();
        }
    }
}
