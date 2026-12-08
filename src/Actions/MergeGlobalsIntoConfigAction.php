<?php

declare(strict_types=1);

namespace Rapidez\StatamicSemanticSearch\Actions;

use Illuminate\Support\Arr;

class MergeGlobalsIntoConfigAction
{
    /**
     * @var array<string, array<int, string>>
     */
    public const CONFIG_MAPPING = [
        'k'                             => ['semantic.k', 'int'],
        'min_score'                     => ['semantic.min_score', 'float'],
        'scale'                         => ['semantic.scale', 'int'],
        'join_query_words'              => ['join_query_words', 'bool'],
        'language_field_weight'         => ['language_field_weight', 'float'],
        'compound_heads_weight'         => ['compound_heads_weight', 'float'],
        'compound_modifiers_weight'     => ['compound_modifiers_weight', 'float'],
        'product_type_weight'           => ['product_type_weight', 'float'],
        'category_weight'               => ['category_weight', 'int'],
        'product_type_boost_factor'     => ['product_type_boost_factor', 'int'],
        'content_description_attribute' => ['content_description_attribute', 'string'],
        'content_description_length'    => ['content_description_length', 'int'],
    ];

    /**
     * @var list<string>
     */
    public const LISTS = [
        'product_type_attributes',
        'product_type_excluded_category_prefixes',
        'decompound_source_attributes',
    ];

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function __invoke(array $config, array $values): array
    {
        foreach (self::CONFIG_MAPPING as $handle => [$key, $type]) {
            if (blank($values[$handle] ?? null)) {
                continue;
            }

            Arr::set($config, $key, match ($type) {
                'bool'   => (bool) $values[$handle],
                'float'  => (float) $values[$handle],
                'int'    => (int) $values[$handle],
                'string' => (string) $values[$handle],
            });
        }

        foreach (self::LISTS as $handle) {
            if ($list = $this->list($values[$handle] ?? null)) {
                $config[$handle] = $list;
            }
        }

        // The category names contain many compound words, but they are index fields, not attributes to select.
        if ($this->list($values['decompound_source_attributes'] ?? null)) {
            $config['decompound_source_attributes'] = array_values(array_unique([...$config['decompound_source_attributes'], 'category_lvl2', 'category_lvl3']));
        }

        $grids = [
            'boost_attributes'   => $this->grid($values['boost_attributes'] ?? null, 'attribute', fn (array $row): float => (float) ($row['factor'] ?? 1)),
            'content_attributes' => collect($this->grid($values['content_attributes'] ?? null, 'label', fn (array $row): string => (string) ($row['attribute'] ?? '')))->filter()->all(),
        ];

        foreach (array_filter($grids) as $key => $grid) {
            $config[$key] = $grid;
        }

        return $config;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    public function stemmerOverrides(array $values): array
    {
        $rows = collect(is_array($values['stemmer_overrides'] ?? null) ? $values['stemmer_overrides'] : [])
            ->filter(fn ($row): bool => is_array($row) && filled($row['stem'] ?? null))
            ->all();

        return array_values($this->grid($rows, 'word', fn (array $row, string $word): string => $word . ' => ' . trim((string) $row['stem'])));
    }

    /**
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    public function decompoundWords(array $values): array
    {
        return $this->list($values['decompound_words'] ?? null);
    }

    /**
     * @return list<string>
     */
    protected function list(mixed $value): array
    {
        return array_values(collect(Arr::wrap($value))
            ->map(fn ($item): string => trim((string) $item))
            ->filter()
            ->unique()
            ->all());
    }

    /**
     * @param  callable(array<string, mixed>, string): mixed  $value
     * @return array<string, mixed>
     */
    protected function grid(mixed $rows, string $keyColumn, callable $value): array
    {
        return collect(is_array($rows) ? $rows : [])
            ->filter(fn ($row): bool => is_array($row) && filled($row[$keyColumn] ?? null))
            ->mapWithKeys(fn (array $row): array => [trim((string) $row[$keyColumn]) => $value($row, trim((string) $row[$keyColumn]))])
            ->all();
    }
}
