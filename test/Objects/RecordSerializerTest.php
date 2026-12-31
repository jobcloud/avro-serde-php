<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects;

use AvroIOException;
use AvroSchemaParseException;
use Closure;
use FlixTech\AvroSerializer\Objects\Exceptions\AvroEncodingException;
use FlixTech\AvroSerializer\Objects\RecordSerializer;
use FlixTech\AvroSerializer\Test\AbstractFunctionalTestCase;
use FlixTech\SchemaRegistryApi\Exception\SchemaNotFoundException;
use FlixTech\SchemaRegistryApi\Exception\SchemaRegistryException;
use FlixTech\SchemaRegistryApi\Exception\SubjectNotFoundException;
use FlixTech\SchemaRegistryApi\Registry;
use GuzzleHttp\Promise\FulfilledPromise;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\MockObject\MockObject;
use Widmogrod\Monad\Either\Right;

use function FlixTech\AvroSerializer\Common\memoize;

#[CoversClass(RecordSerializer::class)]
#[CoversFunction('FlixTech\AvroSerializer\Common\memoize')]
class RecordSerializerTest extends AbstractFunctionalTestCase
{
    private const SCHEMA_ID_OF_CACHE_TESTS = 9;

    private Registry|MockObject $registryMock;

    private RecordSerializer $recordSerializer;

    /**
     * @throws AvroSchemaParseException
     * @throws AvroIOException
     * @throws Exception
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->registryMock = $this->getMockBuilder(Registry::class)->getMock();
        $this->recordSerializer = new RecordSerializer($this->registryMock);
    }

    protected function tearDown(): void
    {
        // Clear memoization between tests
        memoize();
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldEncodeARecordWithSchemaAndSubject(): void
    {
        $this->registryMock
            ->expects($this->exactly(2))
            ->method('schemaId')
            ->willReturnOnConsecutiveCalls(self::SCHEMA_ID, new FulfilledPromise(self::SCHEMA_ID));

        $this->assertSame(
            self::HEX_BIN,
            \bin2hex($this->recordSerializer->encodeRecord('test', $this->avroSchema, self::TEST_RECORD)),
        );

        // Second call to ensure memoized functions work as expected
        $this->assertSame(
            self::HEX_BIN,
            \bin2hex($this->recordSerializer->encodeRecord('test', $this->avroSchema, self::TEST_RECORD)),
        );
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldThrowEncodingExceptionOnInvalidSchema(): void
    {
        $this->expectException(AvroEncodingException::class);
        $this->expectExceptionCode(501);
        $this->registryMock
            ->expects($this->once())
            ->method('schemaId')
            ->with('test', $this->invalidSchema)
            ->willReturn(self::SCHEMA_ID);

        $this->recordSerializer->encodeRecord('test', $this->invalidSchema, self::TEST_RECORD);
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldNotRegisterNewSchemasByDefault(): void
    {
        $this->expectException(SchemaNotFoundException::class);
        $this->registryMock
            ->expects($this->once())
            ->method('schemaId')
            ->with('test', $this->avroSchema)
            ->willThrowException(new SchemaNotFoundException());

        $this->registryMock
            ->expects($this->never())
            ->method('register');

        $this->recordSerializer->encodeRecord('test', $this->avroSchema, self::TEST_RECORD);
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroIOException
     */
    public function testItShouldRegisterNewSchemasWhenConfigured(): void
    {
        $recordSerializer = new RecordSerializer($this->registryMock, ['register_missing_schemas' => true]);

        $this->registryMock
            ->expects($this->exactly(2))
            ->method('schemaId')
            ->with('test', $this->avroSchema)
            ->willThrowException(new SchemaNotFoundException());

        $this->registryMock
            ->expects($this->exactly(2))
            ->method('register')
            ->willReturn(self::SCHEMA_ID, new FulfilledPromise(self::SCHEMA_ID));

        $this->assertSame(
            self::HEX_BIN,
            \bin2hex($recordSerializer->encodeRecord('test', $this->avroSchema, self::TEST_RECORD)),
        );

        // Second call to ensure memoized functions work as expected
        $this->assertSame(
            self::HEX_BIN,
            \bin2hex($recordSerializer->encodeRecord('test', $this->avroSchema, self::TEST_RECORD)),
        );
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldFailWhenTheSubjectIsNotFound(): void
    {
        $this->expectException(SubjectNotFoundException::class);
        $this->registryMock
            ->expects($this->once())
            ->method('schemaId')
            ->with('test', $this->avroSchema)
            ->willThrowException(new SubjectNotFoundException());

        $this->registryMock
            ->expects($this->never())
            ->method('register');

        $this->recordSerializer->encodeRecord('test', $this->avroSchema, self::TEST_RECORD);
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroIOException
     */
    public function testItShouldRegisterNewSubjectWhenConfigured(): void
    {
        $recordSerializer = new RecordSerializer($this->registryMock, ['register_missing_subjects' => true]);

        $this->registryMock
            ->expects($this->exactly(2))
            ->method('schemaId')
            ->with('test', $this->avroSchema)
            ->willThrowException(new SubjectNotFoundException());

        $this->registryMock
            ->expects($this->exactly(2))
            ->method('register')
            ->willReturnOnConsecutiveCalls(self::SCHEMA_ID, new FulfilledPromise(self::SCHEMA_ID));

        $this->assertSame(
            self::HEX_BIN,
            \bin2hex($recordSerializer->encodeRecord('test', $this->avroSchema, self::TEST_RECORD)),
        );

        // Second call to ensure memoized functions work as expected
        $this->assertSame(
            self::HEX_BIN,
            \bin2hex($recordSerializer->encodeRecord('test', $this->avroSchema, self::TEST_RECORD)),
        );
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldFailWhenTheSubjectIsNotFoundViaPromise(): void
    {
        $this->expectException(SubjectNotFoundException::class);
        $this->registryMock
            ->expects($this->once())
            ->method('schemaId')
            ->with('test', $this->avroSchema)
            ->willReturn(new FulfilledPromise(new SubjectNotFoundException()));

        $this->registryMock
            ->expects($this->never())
            ->method('register');

        $this->recordSerializer->encodeRecord('test', $this->avroSchema, self::TEST_RECORD);
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldFailWhenAnUnexpectedExceptionIsWrappedInAPromise(): void
    {
        $this->expectException(LogicException::class);
        $this->registryMock
            ->expects($this->once())
            ->method('schemaId')
            ->with('test', $this->avroSchema)
            ->willThrowException(new LogicException());

        $this->registryMock
            ->expects($this->never())
            ->method('register');

        $this->recordSerializer->encodeRecord('test', $this->avroSchema, self::TEST_RECORD);
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldDecodeWireProtocolMessagesCorrectly(): void
    {
        $this->registryMock
            ->expects($this->exactly(2))
            ->method('schemaForId')
            ->willReturnOnConsecutiveCalls($this->avroSchema, new FulfilledPromise($this->avroSchema));

        $this->assertSame(
            self::TEST_RECORD,
            $this->recordSerializer->decodeMessage(\hex2bin(self::HEX_BIN)),
        );

        // Second call to ensure memoized functions work as expected
        $this->assertSame(
            self::TEST_RECORD,
            $this->recordSerializer->decodeMessage(\hex2bin(self::HEX_BIN)),
        );
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldDecodeWithReadersSchema(): void
    {
        $this->registryMock
            ->expects($this->exactly(2))
            ->method('schemaForId')
            ->willReturnOnConsecutiveCalls($this->avroSchema, new FulfilledPromise($this->avroSchema));

        $this->assertSame(
            self::READERS_TEST_RECORD,
            $this->recordSerializer->decodeMessage(\hex2bin(self::HEX_BIN), $this->readersSchema),
        );

        // Second call to ensure memoized functions work as expected
        $this->assertSame(
            self::READERS_TEST_RECORD,
            $this->recordSerializer->decodeMessage(\hex2bin(self::HEX_BIN), $this->readersSchema),
        );
    }

    public function testItShouldRejectMessagesWithoutAReadableSchemaId(): void
    {
        $this->registryMock->expects($this->never())->method('schemaForId');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Could not read the schema id from the message.');

        $this->recordSerializer->decodeMessage("\x00");
    }

    public function testItShouldRejectANonSchemaRegistryResponseOnDecoding(): void
    {
        $this->registryMock
            ->expects($this->once())
            ->method('schemaForId')
            ->willReturn(new FulfilledPromise('not a schema'));

        $this->expectException(InvalidArgumentException::class);

        $this->recordSerializer->decodeMessage(\hex2bin(self::HEX_BIN));
    }

    public function testItShouldRejectANonIntegerSchemaIdOnEncoding(): void
    {
        $this->registryMock
            ->expects($this->once())
            ->method('schemaId')
            ->willReturn(new FulfilledPromise('not an id'));

        $this->expectException(InvalidArgumentException::class);

        $this->recordSerializer->encodeRecord('test', $this->avroSchema, self::TEST_RECORD);
    }

    /**
     * @return array<string, array{string, Closure, string}>
     */
    public static function provideCachedEncoders(): array
    {
        return [
            'writer' => ['writer_', static fn() => new Right('cached'), "\x00\x00\x00\x00\x09cached"],
            'encoder' => ['encoder_', static fn() => new Right('cached'), 'cached'],
        ];
    }

    #[DataProvider('provideCachedEncoders')]
    public function testItShouldMemoizeEncodingFunctionsPerSchemaId(
        string $prefix,
        Closure $cached,
        string $expected,
    ): void {
        memoize(static fn() => $cached, [], $prefix . self::SCHEMA_ID_OF_CACHE_TESTS);
        $this->registryMock
            ->expects($this->once())
            ->method('schemaId')
            ->willReturn(self::SCHEMA_ID_OF_CACHE_TESTS);

        $this->assertSame(
            $expected,
            $this->recordSerializer->encodeRecord('test', $this->avroSchema, self::TEST_RECORD),
        );
    }

    public function testItShouldMemoizeReadersPerSchemaId(): void
    {
        memoize(static fn() => static fn() => static fn() => new Right('cached'), [], 'reader_' . self::SCHEMA_ID);
        $this->registryMock
            ->expects($this->once())
            ->method('schemaForId')
            ->willReturn($this->avroSchema);

        $this->assertSame('cached', $this->recordSerializer->decodeMessage(\hex2bin(self::HEX_BIN)));
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function provideBrokenEncoders(): array
    {
        return [
            'writer is not callable' => ['writer_', 'not callable'],
            'writer returns no Either' => ['writer_', static fn() => 'no either'],
            'encoder returns no Either' => ['encoder_', static fn() => 'no either'],
            'encoder returns no string' => ['encoder_', static fn() => new Right(42)],
        ];
    }

    #[DataProvider('provideBrokenEncoders')]
    public function testItShouldAssertTheResultsOfTheEncodingFunctions(string $prefix, mixed $cached): void
    {
        memoize(static fn() => $cached, [], $prefix . self::SCHEMA_ID_OF_CACHE_TESTS);
        $this->registryMock
            ->expects($this->once())
            ->method('schemaId')
            ->willReturn(self::SCHEMA_ID_OF_CACHE_TESTS);

        $this->expectException(InvalidArgumentException::class);

        $this->recordSerializer->encodeRecord('test', $this->avroSchema, self::TEST_RECORD);
    }

    public function testItShouldAssertThatTheReaderIsCallable(): void
    {
        memoize(static fn() => static fn() => 'not callable', [], 'reader_' . self::SCHEMA_ID);
        $this->registryMock
            ->expects($this->once())
            ->method('schemaForId')
            ->willReturn($this->avroSchema);

        $this->expectException(InvalidArgumentException::class);

        $this->recordSerializer->decodeMessage(\hex2bin(self::HEX_BIN));
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldFailToDecodeMessagesWithAnInvalidWireProtocol(): void
    {
        $this->registryMock
            ->expects($this->once())
            ->method('schemaForId')
            ->willReturn($this->avroSchema);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Could not validate message wire protocol.');

        $this->recordSerializer->decodeMessage("\x01" . \pack('N', 1) . 'data');
    }
}
