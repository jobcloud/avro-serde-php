<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects\Schema;

use FlixTech\AvroSerializer\Objects\Schema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Schema::class)]
#[CoversClass(Schema\NamedType::class)]
#[CoversClass(Schema\PrimitiveType::class)]
#[CoversClass(Schema\BooleanType::class)]
#[CoversClass(Schema\BytesType::class)]
#[CoversClass(Schema\DoubleType::class)]
#[CoversClass(Schema\FloatType::class)]
#[CoversClass(Schema\IntType::class)]
#[CoversClass(Schema\LongType::class)]
#[CoversClass(Schema\NullType::class)]
#[CoversClass(Schema\StringType::class)]
class PrimitiveTypeTest extends TestCase
{
    public function testItShouldSerializeNamedTypesToTheirName(): void
    {
        $this->assertSame('org.acme.User', Schema::named('org.acme.User')->serialize());
    }

    #[DataProvider('providePrimitiveTypes')]
    public function testItShouldSerializePrimitiveTypes(callable $factory, string $expectedName): void
    {
        $this->assertEquals($expectedName, $factory()->serialize());
    }

    #[DataProvider('providePrimitiveTypes')]
    public function testItShouldParsePrimitiveTypes(callable $factory, string $expectedName): void
    {
        $parsedSchema = $factory()->parse();
        $this->assertEquals($expectedName, $parsedSchema->type());
    }

    public static function providePrimitiveTypes(): array
    {
        return [
            'null' => [Schema::null(...), 'null'],
            'boolean' => [Schema::boolean(...), 'boolean'],
            'int' => [Schema::int(...), 'int'],
            'long' => [Schema::long(...), 'long'],
            'float' => [Schema::float(...), 'float'],
            'double' => [Schema::double(...), 'double'],
            'bytes' => [Schema::bytes(...), 'bytes'],
            'string' => [Schema::string(...), 'string'],
        ];
    }
}
