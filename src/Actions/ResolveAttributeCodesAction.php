<?php

declare(strict_types=1);

namespace Rapidez\StatamicSemanticSearch\Actions;

use Illuminate\Support\Arr;
use StatamicRadPack\Runway\Resource;
use StatamicRadPack\Runway\Runway;

class ResolveAttributeCodesAction
{
    public const RESOURCE = 'product_attribute';

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function __invoke(array $values): array
    {
        $codes = $this->attributeCodes($this->attributeIds($values));
        $code = fn (mixed $value): ?string => is_numeric($id = Arr::first(Arr::wrap($value))) ? ($codes[(int) $id] ?? null) : null;

        foreach (['product_type_attributes', 'decompound_source_attributes'] as $handle) {
            if (isset($values[$handle])) {
                $values[$handle] = array_values(array_filter(array_map($code, Arr::wrap($values[$handle]))));
            }
        }

        if (isset($values['content_description_attribute'])) {
            $values['content_description_attribute'] = $code($values['content_description_attribute']);
        }

        foreach (['boost_attributes', 'content_attributes'] as $handle) {
            if (isset($values[$handle]) && is_array($values[$handle])) {
                $values[$handle] = array_map(fn ($row): mixed => is_array($row) ? [...$row, 'attribute' => $code($row['attribute'] ?? null)] : $row, $values[$handle]);
            }
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return list<int>
     */
    protected function attributeIds(array $values): array
    {
        return array_values(collect([
            ...Arr::wrap($values['product_type_attributes'] ?? []),
            ...Arr::wrap($values['decompound_source_attributes'] ?? []),
            ...Arr::wrap($values['content_description_attribute'] ?? []),
            ...Arr::pluck(is_array($values['boost_attributes'] ?? null) ? $values['boost_attributes'] : [], 'attribute'),
            ...Arr::pluck(is_array($values['content_attributes'] ?? null) ? $values['content_attributes'] : [], 'attribute'),
        ])->flatten()->filter(fn ($id): bool => is_numeric($id))->map(fn ($id): int => (int) $id)->unique()->all());
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string> Attribute id => attribute code
     */
    protected function attributeCodes(array $ids): array
    {
        if ($ids === [] || ! ($resource = Runway::findResource(self::RESOURCE)) instanceof Resource) {
            return [];
        }

        // Without the global scopes: the joins with the labels and options are not necessary here.
        return $resource->model()->newQuery()
            ->withoutGlobalScopes()
            // Not whereKey(): that only uses the first id on this model.
            ->whereIn($resource->model()->qualifyColumn($resource->primaryKey()), $ids)
            ->pluck('attribute_code', $resource->primaryKey())
            ->mapWithKeys(fn ($code, $id): array => [(int) $id => (string) $code])
            ->all();
    }
}
