<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects\Schema;

use FlixTech\AvroSerializer\Objects\Schema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Schema::class)]
#[CoversClass(Schema\ComplexType::class)]
#[CoversClass(Schema\MapType::class)]
class MapTypeTest extends TestCase
{
    public function testItShouldSerializeMapTypes(): void
    {
        $serializedMap = Schema::map()
            ->values(Schema::long())
            ->default(['answer' => 42])
            ->serialize();

        $expectedMap = [
            'type' => 'map',
            'values' => 'long',
            'default' => [
                'answer' => 42,
            ],
        ];

        $this->assertEquals($expectedMap, $serializedMap);
    }

    public function testItShouldParseMapTypes(): void
    {
        $parsedSchema = Schema::map()
            ->values(Schema::long())
            ->default(['answer' => 42])
            ->parse();

        $this->assertEquals('map', $parsedSchema->type());
    }
}
