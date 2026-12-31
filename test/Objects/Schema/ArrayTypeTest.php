<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects\Schema;

use FlixTech\AvroSerializer\Objects\Schema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Schema::class)]
#[CoversClass(Schema\ArrayType::class)]
#[CoversClass(Schema\ComplexType::class)]
class ArrayTypeTest extends TestCase
{
    public function testItShouldSerializeArrayTypes(): void
    {
        $serializedArray = Schema::array()
            ->items(Schema::string())
            ->default(['foo', 'bar'])
            ->serialize();

        $expectedArray = [
            'type' => 'array',
            'items' => 'string',
            'default' => ['foo', 'bar'],
        ];

        $this->assertEquals($expectedArray, $serializedArray);
    }

    public function testItShouldParseArrayTypes(): void
    {
        $parsedSchema = Schema::array()
            ->items(Schema::string())
            ->default(['foo', 'bar'])
            ->parse();

        $this->assertEquals('array', $parsedSchema->type());
    }
}
