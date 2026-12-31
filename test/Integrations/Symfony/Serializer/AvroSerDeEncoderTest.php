<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Integrations\Symfony\Serializer;

use AvroSchema;
use AvroSchemaParseException;
use FlixTech\AvroSerializer\Integrations\Symfony\Serializer\AvroSerDeEncoder;
use FlixTech\AvroSerializer\Objects\RecordSerializer;
use FlixTech\AvroSerializer\Test\AbstractFunctionalTestCase;
use FlixTech\SchemaRegistryApi\Exception\SchemaRegistryException;
use Generator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use stdClass;

#[CoversClass(AvroSerDeEncoder::class)]
class AvroSerDeEncoderTest extends AbstractFunctionalTestCase
{
    private RecordSerializer|MockObject $recordSerializerMock;

    private AvroSerDeEncoder $avroSerDeEncoder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->recordSerializerMock = $this
            ->getMockBuilder(RecordSerializer::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->avroSerDeEncoder = new AvroSerDeEncoder($this->recordSerializerMock);
    }

    public function testItShouldOnlySupportEncodingAvroFormat(): void
    {
        $this->recordSerializerMock->expects($this->never())->method('encodeRecord');

        $this->assertTrue($this->avroSerDeEncoder->supportsEncoding(AvroSerDeEncoder::FORMAT_AVRO));
        $this->assertFalse($this->avroSerDeEncoder->supportsEncoding('any'));
    }

    public function testItShouldOnlySupportDecodingAvroFormat(): void
    {
        $this->recordSerializerMock->expects($this->never())->method('decodeMessage');

        $this->assertTrue($this->avroSerDeEncoder->supportsDecoding(AvroSerDeEncoder::FORMAT_AVRO));
        $this->assertFalse($this->avroSerDeEncoder->supportsDecoding('any'));
    }

    /**
     * @throws AvroSchemaParseException
     * @throws SchemaRegistryException
     */
    public function testItShouldEncodeWithValidEncodeContext(): void
    {
        $context = [
            AvroSerDeEncoder::CONTEXT_ENCODE_WRITERS_SCHEMA => $this->avroSchema,
            AvroSerDeEncoder::CONTEXT_ENCODE_SUBJECT => 'test',
        ];

        $this->recordSerializerMock
            ->expects($this->once())
            ->method('encodeRecord')
            ->with('test', $this->avroSchema, AbstractFunctionalTestCase::TEST_RECORD)
            ->willReturn('success');

        $result = $this->avroSerDeEncoder->encode(
            AbstractFunctionalTestCase::TEST_RECORD,
            AvroSerDeEncoder::FORMAT_AVRO,
            $context,
        );

        $this->assertSame('success', $result);
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldDecodeWithValidDecodeContext(): void
    {
        $this->recordSerializerMock
            ->expects($this->exactly(2))
            ->method('decodeMessage')
            ->willReturnOnConsecutiveCalls('success-1', 'success-2');

        $result = $this->avroSerDeEncoder->decode(
            AbstractFunctionalTestCase::AVRO_ENCODED_RECORD_HEX_BIN,
            AvroSerDeEncoder::FORMAT_AVRO,
        );

        $this->assertSame('success-1', $result);

        $result = $this->avroSerDeEncoder->decode(
            AbstractFunctionalTestCase::AVRO_ENCODED_RECORD_HEX_BIN,
            AvroSerDeEncoder::FORMAT_AVRO,
            [
                AvroSerDeEncoder::CONTEXT_DECODE_READERS_SCHEMA => $this->readersSchema,
            ],
        );

        $this->assertSame('success-2', $result);
    }

    public function testItShouldRejectAReadersSchemaOfAnotherType(): void
    {
        $this->recordSerializerMock->expects($this->never())->method('decodeMessage');

        $this->expectException(InvalidArgumentException::class);

        $this->avroSerDeEncoder->decode('data', AvroSerDeEncoder::FORMAT_AVRO, [
            AvroSerDeEncoder::CONTEXT_DECODE_READERS_SCHEMA => 'not a schema',
        ]);
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroSchemaParseException
     */
    #[DataProvider('encodeContextValidationDataProvider')]
    public function testItShouldValidateEncodeContext(array $context): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->recordSerializerMock->expects($this->never())->method('encodeRecord');

        $this->avroSerDeEncoder->encode(
            AbstractFunctionalTestCase::TEST_RECORD,
            AvroSerDeEncoder::FORMAT_AVRO,
            $context,
        );
    }

    /**
     * @throws AvroSchemaParseException
     */
    public static function encodeContextValidationDataProvider(): ?Generator
    {
        yield 'Invalid writer\'s schema in encode context' => [
            [
                AvroSerDeEncoder::CONTEXT_ENCODE_WRITERS_SCHEMA => new stdClass(),
                AvroSerDeEncoder::CONTEXT_ENCODE_SUBJECT => 'test',
            ],
        ];

        yield 'Missing subject in encode context' => [
            [
                AvroSerDeEncoder::CONTEXT_ENCODE_WRITERS_SCHEMA => AvroSchema::parse(
                    AbstractFunctionalTestCase::SCHEMA_JSON,
                ),
            ],
        ];

        yield 'Invalid type for subject in encode context' => [
            [
                AvroSerDeEncoder::CONTEXT_ENCODE_WRITERS_SCHEMA => AvroSchema::parse(
                    AbstractFunctionalTestCase::SCHEMA_JSON,
                ),
                AvroSerDeEncoder::CONTEXT_ENCODE_SUBJECT => 42,
            ],
        ];

        yield 'Blank subject in encode context' => [
            [
                AvroSerDeEncoder::CONTEXT_ENCODE_WRITERS_SCHEMA => AvroSchema::parse(
                    AbstractFunctionalTestCase::SCHEMA_JSON,
                ),
                AvroSerDeEncoder::CONTEXT_ENCODE_SUBJECT => '',
            ],
        ];

        yield 'Missing writer\'s schema in encode context' => [
            [
                AvroSerDeEncoder::CONTEXT_ENCODE_SUBJECT => 'test',
            ],
        ];
    }
}
