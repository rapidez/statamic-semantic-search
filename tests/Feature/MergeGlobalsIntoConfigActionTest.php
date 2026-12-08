<?php

declare(strict_types=1);

namespace Rapidez\StatamicSemanticSearch\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Rapidez\StatamicSemanticSearch\Actions\MergeGlobalsIntoConfigAction;
use Rapidez\StatamicSemanticSearch\Tests\TestCase;

class MergeGlobalsIntoConfigActionTest extends TestCase
{
    /**
     * @var array<string, mixed>
     */
    protected array $config = [
        'semantic'                => ['model' => 'intfloat/multilingual-e5-small', 'k' => 30, 'min_score' => 0.905, 'scale' => 3000],
        'join_query_words'        => true,
        'compound_heads_weight'   => 6.0,
        'product_type_attributes' => ['bike_type'],
        'boost_attributes'        => ['ebike_type' => 2],
        'content_attributes'      => ['Merk' => 'brand'],
    ];

    #[Test]
    public function it_keeps_the_config_values_for_empty_fields(): void
    {
        $config = app(MergeGlobalsIntoConfigAction::class)($this->config, [
            'k'                       => null,
            'compound_heads_weight'   => '',
            'product_type_attributes' => [],
            'boost_attributes'        => [['attribute' => '', 'factor' => 3]],
        ]);

        $this->assertSame($this->config, $config);
    }

    #[Test]
    public function it_replaces_the_config_values_with_the_types_semantic_search_reads(): void
    {
        $config = app(MergeGlobalsIntoConfigAction::class)($this->config, [
            'min_score'             => 1,
            'scale'                 => '800',
            'join_query_words'      => false,
            'compound_heads_weight' => 12,
        ]);

        $this->assertSame(1.0, $config['semantic']['min_score']);
        $this->assertSame(800, $config['semantic']['scale']);
        $this->assertSame('intfloat/multilingual-e5-small', $config['semantic']['model']);
        $this->assertFalse($config['join_query_words']);
        $this->assertSame(12.0, $config['compound_heads_weight']);
    }

    #[Test]
    public function it_maps_the_lists_and_grids_to_the_config_structure(): void
    {
        $config = app(MergeGlobalsIntoConfigAction::class)($this->config, [
            'product_type_attributes' => ['bike_type', ' ebike_type ', ''],
            'boost_attributes'        => [['id' => 'a', 'attribute' => 'frame_type', 'factor' => '1.5']],
            'content_attributes'      => [['label' => 'Kleur', 'attribute' => 'color'], ['label' => 'Leeg', 'attribute' => '']],
        ]);

        $this->assertSame(['bike_type', 'ebike_type'], $config['product_type_attributes']);
        $this->assertSame(['frame_type' => 1.5], $config['boost_attributes']);
        $this->assertSame(['Kleur' => 'color'], $config['content_attributes']);
    }

    #[Test]
    public function it_always_adds_the_category_fields_to_the_decompound_source_attributes(): void
    {
        $config = app(MergeGlobalsIntoConfigAction::class)($this->config, [
            'decompound_source_attributes' => ['name', 'bike_type'],
        ]);

        $this->assertSame(['name', 'bike_type', 'category_lvl2', 'category_lvl3'], $config['decompound_source_attributes']);
    }

    #[Test]
    public function it_maps_the_word_lists(): void
    {
        $action = app(MergeGlobalsIntoConfigAction::class);
        $values = [
            'stemmer_overrides' => [['word' => 'fietsen', 'stem' => 'fiets'], ['word' => '', 'stem' => 'x'], ['word' => 'sloten', 'stem' => ' ']],
            'decompound_words'  => ['helm', 'slot', 'helm'],
        ];

        $this->assertSame(['fietsen => fiets'], $action->stemmerOverrides($values));
        $this->assertSame(['helm', 'slot'], $action->decompoundWords($values));
    }
}
