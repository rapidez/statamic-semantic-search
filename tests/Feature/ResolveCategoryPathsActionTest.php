<?php

declare(strict_types=1);

namespace Rapidez\StatamicSemanticSearch\Tests\Feature;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Rapidez\StatamicSemanticSearch\Actions\ResolveCategoryPathsAction;
use Rapidez\StatamicSemanticSearch\Tests\TestCase;

class ResolveCategoryPathsActionTest extends TestCase
{
    #[Test]
    public function it_replaces_the_runway_category_ids_with_the_category_paths(): void
    {
        $this->partialMock(ResolveCategoryPathsAction::class, function (MockInterface $mock): void {
            $mock->shouldAllowMockingProtectedMethods()
                ->shouldReceive('categoryPaths')
                ->with([12, 34, 99999])
                ->andReturn([12 => 'Collecties', 34 => 'Fietsen > Acties']);
        });

        $values = app(ResolveCategoryPathsAction::class)([
            'product_type_excluded_category_prefixes' => [12, '34', 99999],
        ]);

        $this->assertSame(['Collecties', 'Fietsen > Acties'], $values['product_type_excluded_category_prefixes']);
    }

    #[Test]
    public function it_builds_the_category_paths_without_the_root_categories(): void
    {
        $category = new class extends Model
        {
            /**
             * @param  array<int, string>|string  $columns
             * @return Collection<int, static>
             */
            public static function all($columns = ['*']): Collection
            {
                return new Collection(array_map(fn (array $attributes): static => (new self)->forceFill($attributes), [
                    ['entity_id' => 1, 'path' => '1', 'name' => 'Root Catalog'],
                    ['entity_id' => 2, 'path' => '1/2', 'name' => 'Default Category'],
                    ['entity_id' => 12, 'path' => '1/2/12', 'name' => 'Collecties'],
                    ['entity_id' => 30, 'path' => '1/2/30', 'name' => 'Fietsen'],
                    ['entity_id' => 34, 'path' => '1/2/30/34', 'name' => ' Acties '],
                ]));
            }
        };
        config()->set('rapidez.models.category', $category::class);

        $values = app(ResolveCategoryPathsAction::class)([
            'product_type_excluded_category_prefixes' => [12, '34', 99999],
        ]);

        $this->assertSame(['Collecties', 'Fietsen > Acties'], $values['product_type_excluded_category_prefixes']);
    }
}
