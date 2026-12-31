<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects\Schema\Generation;

use ArrayIterator;
use Doctrine\Common\Annotations\AnnotationReader;
use Doctrine\Common\Annotations\Reader;
use FlixTech\AvroSerializer\Objects\Schema;
use FlixTech\AvroSerializer\Objects\Schema\AttributeName;
use FlixTech\AvroSerializer\Objects\Schema\Generation\AnnotationReader as SchemaAnnotationReader;
use FlixTech\AvroSerializer\Objects\Schema\Generation\Annotations as SerDe;
use FlixTech\AvroSerializer\Objects\Schema\Generation\Annotations\ContainsOnlyTypes;
use FlixTech\AvroSerializer\Objects\Schema\Generation\SchemaAttribute;
use FlixTech\AvroSerializer\Objects\Schema\Generation\SchemaAttributeReader;
use FlixTech\AvroSerializer\Objects\Schema\Generation\SchemaAttributes;
use FlixTech\AvroSerializer\Objects\Schema\Generation\SchemaGenerator;
use FlixTech\AvroSerializer\Objects\Schema\Generation\Type;
use FlixTech\AvroSerializer\Objects\Schema\Generation\TypeMapper;
use FlixTech\AvroSerializer\Test\Objects\Schema\Generation\Fixture\ArraysWithComplexType;
use FlixTech\AvroSerializer\Test\Objects\Schema\Generation\Fixture\EmptyRecord;
use FlixTech\AvroSerializer\Test\Objects\Schema\Generation\Fixture\MapsWithComplexType;
use FlixTech\AvroSerializer\Test\Objects\Schema\Generation\Fixture\PrimitiveTypes;
use FlixTech\AvroSerializer\Test\Objects\Schema\Generation\Fixture\RecordWithComplexTypes;
use FlixTech\AvroSerializer\Test\Objects\Schema\Generation\Fixture\RecordWithRecordType;
use FlixTech\AvroSerializer\Test\Objects\Schema\Generation\Fixture\RecordWithUnannotatedProperty;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionException;
use stdClass;

#[CoversClass(SerDe\AvroItems::class)]
#[CoversClass(SerDe\AvroType::class)]
#[CoversClass(SerDe\AvroValues::class)]
#[CoversClass(SchemaAnnotationReader::class)]
#[CoversClass(SchemaAttributes::class)]
#[CoversClass(SchemaGenerator::class)]
#[CoversClass(Type::class)]
#[CoversClass(TypeMapper::class)]
#[CoversTrait(ContainsOnlyTypes::class)]
class SchemaGeneratorTest extends TestCase
{
    private SchemaGenerator $generator;

    protected function setUp(): void
    {
        $this->generator = new SchemaGenerator(
            new Schema\Generation\AnnotationReader(
                new AnnotationReader(),
            ),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testItShouldGenerateAnEmptyRecord(): void
    {
        $schema = $this->generator->generate(EmptyRecord::class);

        $expected = Schema::record()
            ->name('EmptyRecord')
            ->namespace('org.acme');

        $this->assertEquals($expected, $schema);
    }

    /**
     * @throws ReflectionException
     */
    public function testItShouldGenerateARecordSchemaWithPrimitiveTypes(): void
    {
        $schema = $this->generator->generate(PrimitiveTypes::class);

        $expected = Schema::record()
            ->name('PrimitiveTypes')
            ->namespace('org.acme')
            ->field(
                'nullType',
                Schema::null(),
                Schema\Record\FieldOption::doc('null type'),
            )
            ->field(
                'isItTrue',
                Schema::boolean(),
                Schema\Record\FieldOption::default(false),
            )
            ->field(
                'intType',
                Schema::int(),
            )
            ->field(
                'longType',
                Schema::long(),
                Schema\Record\FieldOption::orderAsc(),
            )
            ->field(
                'floatType',
                Schema::float(),
                Schema\Record\FieldOption::aliases('foo', 'bar'),
            )
            ->field(
                'doubleType',
                Schema::double(),
            )
            ->field(
                'bytesType',
                Schema::bytes(),
            )
            ->field(
                'stringType',
                Schema::string(),
            );

        $this->assertEquals($expected, $schema);
    }

    /**
     * @throws ReflectionException
     */
    public function testItShouldGenerateASchemaRecordWithComplexTypes(): void
    {
        $schema = $this->generator->generate(RecordWithComplexTypes::class);

        $expected = Schema::record()
            ->name('RecordWithComplexTypes')
            ->field(
                'array',
                Schema::array()
                    ->items(Schema::string())
                    ->default(['foo', 'bar']),
            )
            ->field(
                'map',
                Schema::map()
                    ->values(Schema::int())
                    ->default(['foo' => 42, 'bar' => 42]),
            )
            ->field(
                'enum',
                Schema::enum()
                    ->name('Suit')
                    ->symbols('SPADES', 'HEARTS', 'DIAMONDS', 'CLUBS'),
                Schema\Record\FieldOrder::asc(),
            )
            ->field(
                'fixed',
                Schema::fixed()
                    ->name('md5')
                    ->namespace('org.acme')
                    ->aliases('foo', 'bar')
                    ->size(16),
            )
            ->field(
                'union',
                Schema::union(Schema::string(), Schema::int(), Schema::array()->items(Schema::string())),
            );

        $this->assertEquals($expected, $schema);
    }

    /**
     * @throws ReflectionException
     */
    public function testItShouldGenerateRecordsContainingRecords(): void
    {
        $schema = $this->generator->generate(RecordWithRecordType::class);

        $expected = Schema::record()
            ->name('RecordWithRecordType')
            ->field(
                'simpleField',
                Schema::record()
                    ->name('SimpleRecord')
                    ->namespace('org.acme')
                    ->doc('This a simple record for testing purposes')
                    ->field(
                        'intType',
                        Schema::int(),
                        Schema\Record\FieldOption::default(42),
                    ),
            )
            ->field(
                'unionField',
                Schema::union(
                    Schema::null(),
                    Schema::named('org.acme.SimpleRecord'),
                ),
            );

        $this->assertEquals($expected, $schema);
    }

    /**
     * @throws ReflectionException
     */
    public function testItShouldGenerateARecordSchemaWithArraysContainingComplexTypes(): void
    {
        $schema = $this->generator->generate(ArraysWithComplexType::class);

        $expected = Schema::record()
            ->name('ArraysWithComplexType')
            ->field(
                'arrayWithUnion',
                Schema::array()
                    ->items(
                        Schema::union(
                            Schema::string(),
                            Schema::array()->items(Schema::string()),
                        ),
                    ),
            )
            ->field(
                'arrayWithMap',
                Schema::array()
                    ->items(
                        Schema::map()->values(Schema::string()),
                    ),
            );

        $this->assertEquals($expected, $schema);
    }

    /**
     * @throws ReflectionException
     */
    public function testItShouldGenerateARecordSchemaWithMapsContainingComplexTypes(): void
    {
        $schema = $this->generator->generate(MapsWithComplexType::class);

        $expected = Schema::record()
            ->name('MapsWithComplexType')
            ->field(
                'mapWithUnion',
                Schema::map()
                    ->values(
                        Schema::union(
                            Schema::string(),
                            Schema::array()->items(Schema::string()),
                        ),
                    ),
            )
            ->field(
                'mapWithArray',
                Schema::map()
                    ->values(
                        Schema::array()->items(Schema::string()),
                    ),
            );

        $this->assertEquals($expected, $schema);
    }

    /**
     * @throws ReflectionException
     */
    public function testItShouldIgnorePropertiesWithoutAnnotations(): void
    {
        $expected = Schema::record()
            ->name('RecordWithUnannotatedProperty')
            ->namespace('org.acme');

        $this->assertEquals($expected, $this->generator->generate(RecordWithUnannotatedProperty::class));
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function provideInvalidFieldAttributes(): array
    {
        return [
            'type name is not a string' => [AttributeName::TYPE, 42],
            'aliases are not an array' => [AttributeName::ALIASES, new ArrayIterator(['foo'])],
            'alias is not a string' => [AttributeName::ALIASES, [42]],
            'doc is not a string' => [AttributeName::DOC, 42],
        ];
    }

    #[DataProvider('provideInvalidFieldAttributes')]
    public function testItShouldRejectInvalidFieldAttributeValues(string $name, mixed $value): void
    {
        $attributes = [$this->createAttribute($name, $value)];

        if (AttributeName::TYPE !== $name) {
            $attributes[] = SerDe\AvroType::create('string');
        }

        $this->expectException(InvalidArgumentException::class);

        $this->generateFromAttributes(...$attributes);
    }

    /**
     * @return array<string, array{string, mixed, string}>
     */
    public static function provideInvalidTypeAttributes(): array
    {
        return [
            'unknown schema method' => ['unknown', 'foo', 'array'],
            'method not returning a schema' => ['serialize', 'foo', 'array'],
            'target class is not a string' => [AttributeName::TARGET_CLASS, 42, 'record'],
        ];
    }

    #[DataProvider('provideInvalidTypeAttributes')]
    public function testItShouldRejectInvalidTypeAttributes(string $name, mixed $value, string $type): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->generateFromAttributes(SerDe\AvroType::create($type, $this->createAttribute($name, $value)));
    }

    public function testItShouldIgnoreAnnotationsWhichAreNoSchemaAttributes(): void
    {
        $doctrineReader = $this->createStub(Reader::class);
        $doctrineReader->method('getClassAnnotations')->willReturn([new stdClass()]);
        $doctrineReader->method('getPropertyAnnotations')->willReturn([new stdClass()]);
        $reader = new SchemaAnnotationReader($doctrineReader);
        $class = new ReflectionClass(PrimitiveTypes::class);

        $this->assertCount(0, $reader->readClassAttributes($class));
        $this->assertCount(0, $reader->readPropertyAttributes($class->getProperty('nullType')));
    }

    private function createAttribute(string $name, mixed $value): SchemaAttribute
    {
        $attribute = $this->createStub(SchemaAttribute::class);
        $attribute->method('name')->willReturn($name);
        $attribute->method('value')->willReturn($value);
        $attribute->method('attributes')->willReturn(new SchemaAttributes());

        return $attribute;
    }

    /**
     * Generates a record with a single property having the given attributes.
     *
     * @throws ReflectionException
     */
    private function generateFromAttributes(SchemaAttribute ...$attributes): void
    {
        $reader = $this->createStub(SchemaAttributeReader::class);
        $reader->method('readClassAttributes')->willReturn(new SchemaAttributes());
        $reader->method('readPropertyAttributes')->willReturn(new SchemaAttributes(...$attributes));
        $class = new class() {
            public mixed $field = null;
        };

        (new SchemaGenerator($reader))->generate($class::class);
    }
}
