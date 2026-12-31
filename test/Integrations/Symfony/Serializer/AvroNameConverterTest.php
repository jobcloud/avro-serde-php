<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Integrations\Symfony\Serializer;

use Doctrine\Common\Annotations\AnnotationReader as DoctrineAnnotationReader;
use FlixTech\AvroSerializer\Integrations\Symfony\Serializer\AvroSerDeEncoder;
use FlixTech\AvroSerializer\Integrations\Symfony\Serializer\NameConverter\AvroNameConverter;
use FlixTech\AvroSerializer\Integrations\Symfony\Serializer\NameConverter\PropertyNameMap;
use FlixTech\AvroSerializer\Objects\Schema\AttributeName;
use FlixTech\AvroSerializer\Objects\Schema\Generation\AnnotationReader;
use FlixTech\AvroSerializer\Objects\Schema\Generation\SchemaAttribute;
use FlixTech\AvroSerializer\Objects\Schema\Generation\SchemaAttributeReader;
use FlixTech\AvroSerializer\Objects\Schema\Generation\SchemaAttributes;
use FlixTech\AvroSerializer\Test\Integrations\Symfony\Serializer\Fixture\SampleUserRecord;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Normalizer\PropertyNormalizer;

#[CoversClass(AvroNameConverter::class)]
#[CoversClass(PropertyNameMap::class)]
class AvroNameConverterTest extends TestCase
{
    private AvroNameConverter $nameConverter;

    protected function setUp(): void
    {
        $this->nameConverter = new AvroNameConverter(
            new AnnotationReader(new DoctrineAnnotationReader()),
        );
    }

    public function testItShouldReturnTheNormalizedPropertyName(): void
    {
        $normalizedName = $this->nameConverter
            ->normalize('name', SampleUserRecord::class, AvroSerDeEncoder::FORMAT_AVRO);
        $this->assertEquals('Name', $normalizedName);
    }

    public function testItShouldReadTheAttributesOfAClassOnlyOnce(): void
    {
        $reader = $this->createMock(SchemaAttributeReader::class);
        $reader
            ->expects($this->once())
            ->method('readPropertyAttributes')
            ->willReturn(new SchemaAttributes());
        $nameConverter = new AvroNameConverter($reader);
        $class = new class() {
            public string $name = '';
        };

        $nameConverter->normalize('name', $class::class, AvroSerDeEncoder::FORMAT_AVRO);
        $nameConverter->normalize('name', $class::class, AvroSerDeEncoder::FORMAT_AVRO);
    }

    public function testItShouldRejectANonStringAvroName(): void
    {
        $avroName = $this->createStub(SchemaAttribute::class);
        $avroName->method('name')->willReturn(AttributeName::NAME);
        $avroName->method('value')->willReturn(42);
        $reader = $this->createStub(SchemaAttributeReader::class);
        $reader->method('readPropertyAttributes')->willReturn(new SchemaAttributes($avroName));

        $this->expectException(InvalidArgumentException::class);

        (new AvroNameConverter($reader))
            ->normalize('name', SampleUserRecord::class, AvroSerDeEncoder::FORMAT_AVRO);
    }

    public function testItShouldNotModifyAPropertyNameMapWhenAddingNames(): void
    {
        $map = new PropertyNameMap();

        $this->assertSame('Name', $map->add('name', 'Name')->getNormalized('name'));
        $this->assertSame('name', $map->getNormalized('name'));
    }

    public function testItShouldReturnTheDenormalizedPropertyName(): void
    {
        $normalizedName = $this->nameConverter
            ->denormalize('Name', SampleUserRecord::class, AvroSerDeEncoder::FORMAT_AVRO);
        $this->assertEquals('name', $normalizedName);
    }

    public function testItShouldReturnThePropertyNameUnchangedWithoutClassOrAvroFormat(): void
    {
        $this->assertSame('name', $this->nameConverter->normalize('name'));
        $this->assertSame('name', $this->nameConverter->normalize(
            'name',
            'UnknownClass',
            AvroSerDeEncoder::FORMAT_AVRO,
        ));
        $this->assertSame('name', $this->nameConverter->normalize('name', SampleUserRecord::class, 'json'));
    }

    public function testItShouldReceiveClassAndFormatFromSymfonyNormalizers(): void
    {
        $normalizer = new PropertyNormalizer(null, $this->nameConverter);

        $normalized = $normalizer->normalize(new SampleUserRecord(), AvroSerDeEncoder::FORMAT_AVRO);

        $this->assertIsArray($normalized);
        $this->assertArrayHasKey('Name', $normalized);
    }

    public function testItShouldCacheTheNameMapAndKeepPropertiesWithoutAvroName(): void
    {
        $this->assertSame('Name', $this->nameConverter->normalize(
            'name',
            SampleUserRecord::class,
            AvroSerDeEncoder::FORMAT_AVRO,
        ));
        $this->assertSame('Name', $this->nameConverter->normalize(
            'name',
            SampleUserRecord::class,
            AvroSerDeEncoder::FORMAT_AVRO,
        ));
        $this->assertSame('other', $this->nameConverter->normalize(
            'other',
            SampleUserRecord::class,
            AvroSerDeEncoder::FORMAT_AVRO,
        ));
    }
}
