<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects;

use FlixTech\AvroSerializer\Objects\DefaultRecordSerializerFactory;
use FlixTech\AvroSerializer\Objects\RecordSerializer;
use FlixTech\AvroSerializer\Test\AbstractFunctionalTestCase;
use FlixTech\SchemaRegistryApi\Exception\IncompatibleAvroSchemaException;
use FlixTech\SchemaRegistryApi\Exception\SchemaRegistryException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Group;

#[CoversClass(DefaultRecordSerializerFactory::class)]
#[CoversClass(RecordSerializer::class)]
#[Group('integration')]
class RecordSerializerIntegrationTest extends AbstractFunctionalTestCase
{
    /**
     * @throws SchemaRegistryException
     */
    public function testItEncodesValidRecords(): RecordSerializer
    {
        $serializer = DefaultRecordSerializerFactory::get(\getenv('SCHEMA_REGISTRY_HOST'));
        $encoded = $serializer->encodeRecord('test-value', $this->avroSchema, self::TEST_RECORD);
        $decoded = $serializer->decodeMessage($encoded);

        $this->assertEquals(self::TEST_RECORD, $decoded);

        return $serializer;
    }

    /**
     * @throws SchemaRegistryException
     */
    #[Depends('testItEncodesValidRecords')]
    public function testItCannotEvolveIncompatibleSchema(RecordSerializer $serializer): void
    {
        $this->expectException(IncompatibleAvroSchemaException::class);
        $serializer->encodeRecord('test-value', $this->invalidSchema, self::TEST_RECORD);
    }

    /**
     * @throws SchemaRegistryException
     */
    #[Depends('testItEncodesValidRecords')]
    public function testItDecodesWithReadersSchema(RecordSerializer $serializer): RecordSerializer
    {
        $encoded = $serializer->encodeRecord('test-value', $this->avroSchema, self::TEST_RECORD);
        $decoded = $serializer->decodeMessage($encoded, $this->readersSchema);

        $this->assertEquals(self::READERS_TEST_RECORD, $decoded);

        return $serializer;
    }
}
