<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects\SchemaResolvers;

use AvroSchema;
use AvroSchemaParseException;
use FlixTech\AvroSerializer\Objects\HasSchemaDefinitionInterface;
use FlixTech\AvroSerializer\Objects\SchemaResolvers\DefinitionInterfaceResolver;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DefinitionInterfaceResolver::class)]
class DefinitionInterfaceResolverTest extends TestCase
{
    /**
     * @throws AvroSchemaParseException
     */
    public function testItShouldAllowCorrectInterfaces(): void
    {
        $definitionInterfaceResolver = new DefinitionInterfaceResolver();
        $definitionClass = $this->createAnonymousDefinitionInterface();

        $this->assertEquals(
            AvroSchema::parse('{"type": "string"}'),
            $definitionInterfaceResolver->valueSchemaFor($definitionClass),
        );

        $this->assertNull($definitionInterfaceResolver->keySchemaFor($definitionClass));

        $definitionClass = $this->createAnonymousDefinitionInterface(
            '{"type": "int"}',
        );

        $this->assertEquals(
            AvroSchema::parse('{"type": "string"}'),
            $definitionInterfaceResolver->valueSchemaFor($definitionClass),
        );

        $this->assertEquals(
            AvroSchema::parse('{"type": "int"}'),
            $definitionInterfaceResolver->keySchemaFor($definitionClass),
        );
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function testItShouldFailForRecordsNotImplementingTheInterfaceForValueSchema(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $definitionInterfaceResolver = new DefinitionInterfaceResolver();

        $definitionInterfaceResolver->valueSchemaFor([]);
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function testItShouldFailForRecordsNotImplementingTheInterfaceForKeySchema(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $definitionInterfaceResolver = new DefinitionInterfaceResolver();

        $definitionInterfaceResolver->keySchemaFor([]);
    }

    private function createAnonymousDefinitionInterface(?string $keySchema = null): HasSchemaDefinitionInterface
    {
        $class = new class() implements HasSchemaDefinitionInterface {
            public static string $valueSchema;

            public static ?string $keySchema;

            public static function valueSchemaJson(): string
            {
                return self::$valueSchema;
            }

            public static function keySchemaJson(): ?string
            {
                return self::$keySchema;
            }
        };

        $class::$valueSchema = '{"type": "string"}';
        $class::$keySchema = $keySchema;

        return $class;
    }
}
