<?php

declare(strict_types=1);

namespace Rapidez\StatamicSemanticSearch\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class ResolveCategoryPathsAction
{
    public const HANDLE = 'product_type_excluded_category_prefixes';

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function __invoke(array $values): array
    {
        if (! isset($values[self::HANDLE])) {
            return $values;
        }

        $ids = array_values(array_unique(array_map(intval(...), array_filter(Arr::wrap($values[self::HANDLE]), is_numeric(...)))));
        $values[self::HANDLE] = array_values($this->categoryPaths($ids));

        return $values;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string> Category id => path
     */
    protected function categoryPaths(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        // All categories of the store, like the indexer: the name is an EAV attribute, so it can't be plucked.
        /** @var class-string<Model> $model */
        $model = config()->string('rapidez.models.category');
        $names = $model::all()->mapWithKeys(fn (Model $category): array => [(int) $category->getAttribute('entity_id') => [
            'path' => (string) $category->getAttribute('path'),
            'name' => trim((string) $category->getAttribute('name')),
        ]]);

        return collect($ids)
            ->mapWithKeys(fn (int $id): array => [$id => collect(array_slice(explode('/', $names[$id]['path'] ?? ''), 2))
                ->map(fn (string $pathId): ?string => $names[(int) $pathId]['name'] ?? null)
                ->filter()
                ->implode(' > ')])
            ->filter()
            ->all();
    }
}
