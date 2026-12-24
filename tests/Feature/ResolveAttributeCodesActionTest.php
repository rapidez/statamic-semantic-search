<?php

declare(strict_types=1);

namespace Rapidez\StatamicSemanticSearch\Tests\Feature;

use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Rapidez\StatamicSemanticSearch\Actions\ResolveAttributeCodesAction;
use Rapidez\StatamicSemanticSearch\Tests\TestCase;

class ResolveAttributeCodesActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->partialMock(ResolveAttributeCodesAction::class, function (MockInterface $mock): void {
            $mock->shouldAllowMockingProtectedMethods()
                ->shouldReceive('attributeCodes')
                ->andReturn([73 => 'name', 75 => 'description', 141 => 'ebike_type', 142 => 'bike_type']);
        });
    }

    #[Test]
    public function it_replaces_the_runway_attribute_ids_with_the_attribute_codes(): void
    {
        $values = app(ResolveAttributeCodesAction::class)([
            'product_type_attributes'       => [142, '141'],
            'decompound_source_attributes'  => [73],
            'content_description_attribute' => 75,
            'boost_attributes'              => [['attribute' => 141, 'factor' => 2]],
            'content_attributes'            => [['label' => 'Type', 'attribute' => [142]]],
            'scale'                         => 800,
        ]);

        $this->assertSame(['bike_type', 'ebike_type'], $values['product_type_attributes']);
        $this->assertSame(['name'], $values['decompound_source_attributes']);
        $this->assertSame('description', $values['content_description_attribute']);
        $this->assertSame([['attribute' => 'ebike_type', 'factor' => 2]], $values['boost_attributes']);
        $this->assertSame([['label' => 'Type', 'attribute' => 'bike_type']], $values['content_attributes']);
        $this->assertSame(800, $values['scale']);
    }

    #[Test]
    public function it_removes_unknown_attribute_ids(): void
    {
        $values = app(ResolveAttributeCodesAction::class)([
            'product_type_attributes' => [142, 999],
            'boost_attributes'        => [['attribute' => 999, 'factor' => 2]],
        ]);

        $this->assertSame(['bike_type'], $values['product_type_attributes']);
        $this->assertNull($values['boost_attributes'][0]['attribute']);
    }
}
