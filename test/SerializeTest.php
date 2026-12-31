<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test;

use AvroIOBinaryDecoder;
use AvroIOBinaryEncoder;
use AvroIODatumReader;
use AvroIODatumWriter;
use AvroIOException;
use AvroStringIO;
use FlixTech\AvroSerializer\Objects\Exceptions\AvroDecodingException;
use FlixTech\AvroSerializer\Objects\Exceptions\AvroEncodingException;
use FlixTech\AvroSerializer\Objects\Exceptions\Exceptions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use Widmogrod\Monad\Either\Left;
use Widmogrod\Monad\Either\Right;

use function FlixTech\AvroSerializer\Serialize\avroBinaryDecoder;
use function FlixTech\AvroSerializer\Serialize\avroBinaryEncoder;
use function FlixTech\AvroSerializer\Serialize\avroDatumReader;
use function FlixTech\AvroSerializer\Serialize\avroDatumWriter;
use function FlixTech\AvroSerializer\Serialize\avroStringIo;
use function FlixTech\AvroSerializer\Serialize\readDatum;
use function FlixTech\AvroSerializer\Serialize\writeDatum;
use function Widmogrod\Functional\curryN;

use const FlixTech\AvroSerializer\Serialize\readDatum;
use const FlixTech\AvroSerializer\Serialize\writeDatum;

#[CoversClass(Exceptions::class)]
#[CoversFunction('FlixTech\AvroSerializer\Serialize\avroBinaryDecoder')]
#[CoversFunction('FlixTech\AvroSerializer\Serialize\avroBinaryEncoder')]
#[CoversFunction('FlixTech\AvroSerializer\Serialize\avroDatumReader')]
#[CoversFunction('FlixTech\AvroSerializer\Serialize\avroDatumWriter')]
#[CoversFunction('FlixTech\AvroSerializer\Serialize\avroStringIo')]
#[CoversFunction('FlixTech\AvroSerializer\Serialize\readDatum')]
#[CoversFunction('FlixTech\AvroSerializer\Serialize\writeDatum')]
class SerializeTest extends AbstractFunctionalTestCase
{
    /**
     * @throws AvroIOException
     */
    public function testAvroStringIoShouldProduceNewInstancesOfAvroStringIO(): void
    {
        $avroStringIo = avroStringIo('test');
        $instance = new AvroStringIO('test');

        $this->assertEquals($instance, $avroStringIo);
        $this->assertNotSame($instance, $avroStringIo);
    }

    /**
     * @throws AvroIOException
     */
    public function testAvroBinaryEncoderShouldProduceNewInstancesOfAvroBinaryEncoder(): void
    {
        $avroStringIo = avroStringIo('test');

        $binaryEncoder = avroBinaryEncoder($avroStringIo);
        $instance = new AvroIOBinaryEncoder($avroStringIo);

        $this->assertEquals($instance, $binaryEncoder);
        $this->assertNotSame($instance, $binaryEncoder);
    }

    /**
     * @throws AvroIOException
     */
    public function testAvroBinaryDecoderShouldProduceNewInstancesOfAvroBinaryDecoder(): void
    {
        $avroStringIo = avroStringIo('test');

        $binaryDecoder = avroBinaryDecoder($avroStringIo);
        $instance = new AvroIOBinaryDecoder($avroStringIo);

        $this->assertEquals($instance, $binaryDecoder);
        $this->assertNotSame($instance, $binaryDecoder);
    }

    /**
     * @throws AvroIOException
     */
    public function testAvroDatumWriterShouldCreateCurriedFunction(): void
    {
        $writer = new AvroIODatumWriter();
        $io = avroStringIo('');

        $this->assertEquals(
            curryN(4, writeDatum)($writer)($io),
            avroDatumWriter(),
        );
    }

    /**
     * @throws AvroIOException
     */
    public function testWriteDatumShouldCorrectlyProduceAvroEncodedBinaryStringRightMonad(): void
    {
        $writer = new AvroIODatumWriter();
        $io = avroStringIo('');

        $firstCall = writeDatum($writer, $io, $this->avroSchema, self::TEST_RECORD);

        $this->assertInstanceOf(Right::class, $firstCall);
        $this->assertSame(self::AVRO_ENCODED_RECORD_HEX_BIN, \bin2hex($firstCall->extract()));

        $secondCall = writeDatum($writer, $io, $this->avroSchema, self::TEST_RECORD);

        $this->assertInstanceOf(Right::class, $secondCall);
        $this->assertSame(self::AVRO_ENCODED_RECORD_HEX_BIN, \bin2hex($secondCall->extract()));

        $this->assertEquals($firstCall, $secondCall);
        $this->assertNotSame($firstCall, $secondCall);
    }

    /**
     * @throws AvroIOException
     */
    public function testWriteDatumShouldProduceLeftMonadForInvalidInputs(): void
    {
        $writer = new AvroIODatumWriter();
        $io = avroStringIo('');

        $left = writeDatum($writer, $io, $this->avroSchema, self::INVALID_TEST_RECORD);

        $this->assertInstanceOf(Left::class, $left);
        $this->assertInstanceOf(AvroEncodingException::class, $left->extract());
    }

    /**
     * @throws AvroIOException
     */
    public function testAvroDatumReaderShouldReturnCurriedFunction(): void
    {
        $writer = new AvroIODatumReader();
        $io = avroStringIo('');

        $this->assertEquals(
            curryN(5, readDatum)($writer)($io),
            avroDatumReader(),
        );
    }

    /**
     * @throws AvroIOException
     */
    public function testReadDatumShouldReturnRightMonadForValidInputs(): void
    {
        $reader = new AvroIODatumReader();
        $io = avroStringIo('');
        $data = \hex2bin(self::AVRO_ENCODED_RECORD_HEX_BIN);

        $firstCall = readDatum($reader, $io, $this->avroSchema, $this->avroSchema, $data);

        $this->assertInstanceOf(Right::class, $firstCall);
        $this->assertEquals(self::TEST_RECORD, $firstCall->extract());

        $secondCall = readDatum($reader, $io, $this->avroSchema, $this->avroSchema, $data);

        $this->assertInstanceOf(Right::class, $secondCall);
        $this->assertEquals(self::TEST_RECORD, $secondCall->extract());

        $readerSchemaCall = readDatum($reader, $io, $this->avroSchema, $this->readersSchema, $data);

        $this->assertInstanceOf(Right::class, $readerSchemaCall);
        $this->assertEquals(self::READERS_TEST_RECORD, $readerSchemaCall->extract());
    }

    /**
     * @throws AvroIOException
     */
    public function testReadDatumShouldTurnLeftMonadForInvalidReaderAndWriterSchemas(): void
    {
        $reader = new AvroIODatumReader();
        $io = avroStringIo('');
        $data = \hex2bin(self::INVALID_AVRO_ENCODED_RECORD_HEX_BIN);

        $firstCall = readDatum($reader, $io, $this->avroSchema, $this->invalidSchema, $data);

        $this->assertInstanceOf(Left::class, $firstCall);
        $this->assertInstanceOf(AvroDecodingException::class, $firstCall->extract());
    }
}
