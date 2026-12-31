<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test;

use FlixTech\AvroSerializer\Objects\Exceptions\AvroDecodingException;
use PHPUnit\Framework\Attributes\CoversFunction;
use Widmogrod\Monad\Either\Left;
use Widmogrod\Monad\Either\Right;
use Widmogrod\Monad\Maybe\Just;
use Widmogrod\Monad\Maybe\Nothing;

use function FlixTech\AvroSerializer\Protocol\decode;
use function FlixTech\AvroSerializer\Protocol\encode;
use function FlixTech\AvroSerializer\Protocol\encoder;
use function FlixTech\AvroSerializer\Protocol\validate;
use function FlixTech\AvroSerializer\Protocol\validator;
use function FlixTech\AvroSerializer\Protocol\version;
use function Widmogrod\Functional\curryN;

use const FlixTech\AvroSerializer\Protocol\encode;
use const FlixTech\AvroSerializer\Protocol\PROTOCOL_ACCESSOR_AVRO;
use const FlixTech\AvroSerializer\Protocol\PROTOCOL_ACCESSOR_SCHEMA_ID;
use const FlixTech\AvroSerializer\Protocol\PROTOCOL_ACCESSOR_VERSION;
use const FlixTech\AvroSerializer\Protocol\validate;
use const FlixTech\AvroSerializer\Protocol\WIRE_FORMAT_PROTOCOL_VERSION;

#[CoversFunction('FlixTech\AvroSerializer\Protocol\decode')]
#[CoversFunction('FlixTech\AvroSerializer\Protocol\encode')]
#[CoversFunction('FlixTech\AvroSerializer\Protocol\encoder')]
#[CoversFunction('FlixTech\AvroSerializer\Protocol\validate')]
#[CoversFunction('FlixTech\AvroSerializer\Protocol\validator')]
#[CoversFunction('FlixTech\AvroSerializer\Protocol\version')]
class ProtocolTest extends AbstractFunctionalTestCase
{
    private const NULL_TERMINATED_HEX = '000000270f303000000000';
    private const NULL_TERMINATED_AVRO_HEX = '303000000000';

    public function testItShouldAlwaysProvideCorrectVersion(): void
    {
        $this->assertSame(version(), WIRE_FORMAT_PROTOCOL_VERSION);
    }

    public function testEncodeShouldProduceRightEitherMonadWithValidProtocol(): void
    {
        $encoded = encode(WIRE_FORMAT_PROTOCOL_VERSION, self::SCHEMA_ID, self::HEX_BIN);

        $this->assertInstanceOf(Right::class, $encoded);
        $this->assertSame(self::VALID_PROTOCOL_HEX_BIN, \bin2hex($encoded->extract()));
    }

    public function testEncoderFactoryShouldCreateCurriedFunction(): void
    {
        $encoder = encoder(WIRE_FORMAT_PROTOCOL_VERSION);

        $this->assertEquals(
            curryN(3, encode)(WIRE_FORMAT_PROTOCOL_VERSION),
            $encoder,
        );
    }

    public function testProtocolDecoderShouldDecodeCorrectly(): void
    {
        $binaryInput = \hex2bin(self::HEX_BIN);
        $decoded = decode($binaryInput);

        $this->assertInstanceOf(Right::class, $decoded);

        $unpacked = $decoded->extract();

        $this->assertIsArray($unpacked);
        $this->assertSame(WIRE_FORMAT_PROTOCOL_VERSION, $unpacked[PROTOCOL_ACCESSOR_VERSION]);
        $this->assertSame(self::SCHEMA_ID, $unpacked[PROTOCOL_ACCESSOR_SCHEMA_ID]);
        $this->assertSame(self::AVRO_ENCODED_RECORD_HEX_BIN, \bin2hex($unpacked[PROTOCOL_ACCESSOR_AVRO]));
    }

    public function testProtocolDecoderShouldTurnLeftWithExceptionForInvalidInputs(): void
    {
        $binaryInput = \hex2bin(self::INVALID_BIN_TOO_SHORT);
        $decoded = decode($binaryInput);

        $this->assertInstanceOf(Left::class, $decoded);
        $this->assertInstanceOf(AvroDecodingException::class, $decoded->extract());
    }

    public function testValidatorFactoryShouldReturnCurriedFunction(): void
    {
        $this->assertEquals(
            curryN(2, validate)(WIRE_FORMAT_PROTOCOL_VERSION),
            validator(WIRE_FORMAT_PROTOCOL_VERSION),
        );
    }

    public function testValidateShouldInspectUnpackedArrayCorrectly(): void
    {
        $decoded = [
            PROTOCOL_ACCESSOR_VERSION => WIRE_FORMAT_PROTOCOL_VERSION,
            PROTOCOL_ACCESSOR_SCHEMA_ID => self::SCHEMA_ID,
            PROTOCOL_ACCESSOR_AVRO => \hex2bin(self::AVRO_ENCODED_RECORD_HEX_BIN),
        ];

        $just = validate(WIRE_FORMAT_PROTOCOL_VERSION, $decoded);

        $this->assertInstanceOf(Just::class, $just);
        $this->assertSame($decoded, $just->extract());
    }

    public function testValidateReturnsNothingForInvalidUnpacked(): void
    {
        $decoded = [
            PROTOCOL_ACCESSOR_VERSION => 1,
            PROTOCOL_ACCESSOR_SCHEMA_ID => self::SCHEMA_ID,
            PROTOCOL_ACCESSOR_AVRO => \hex2bin(self::AVRO_ENCODED_RECORD_HEX_BIN),
        ];

        $this->assertInstanceOf(Nothing::class, validate(WIRE_FORMAT_PROTOCOL_VERSION, $decoded));

        $decoded = [
            PROTOCOL_ACCESSOR_VERSION => WIRE_FORMAT_PROTOCOL_VERSION,
            PROTOCOL_ACCESSOR_SCHEMA_ID => self::SCHEMA_ID,
        ];

        $this->assertInstanceOf(Nothing::class, validate(WIRE_FORMAT_PROTOCOL_VERSION, $decoded));

        $decoded = [
            PROTOCOL_ACCESSOR_VERSION => WIRE_FORMAT_PROTOCOL_VERSION,
            PROTOCOL_ACCESSOR_SCHEMA_ID => 'INVALID',
            PROTOCOL_ACCESSOR_AVRO => \hex2bin(self::AVRO_ENCODED_RECORD_HEX_BIN),
        ];

        $this->assertInstanceOf(Nothing::class, validate(WIRE_FORMAT_PROTOCOL_VERSION, $decoded));

        $decoded = [
            PROTOCOL_ACCESSOR_VERSION => WIRE_FORMAT_PROTOCOL_VERSION,
            PROTOCOL_ACCESSOR_SCHEMA_ID => self::SCHEMA_ID,
            PROTOCOL_ACCESSOR_AVRO => 1234,
        ];

        $this->assertInstanceOf(Nothing::class, validate(WIRE_FORMAT_PROTOCOL_VERSION, $decoded));
    }

    public function testNullTerminatedValuesUnpackedCorrectly(): void
    {
        $decoded = decode(\hex2bin(self::NULL_TERMINATED_HEX));

        $this->assertInstanceOf(Right::class, $decoded);

        $unpacked = $decoded->extract();

        $this->assertIsArray($unpacked);
        $this->assertSame(WIRE_FORMAT_PROTOCOL_VERSION, $unpacked[PROTOCOL_ACCESSOR_VERSION]);
        $this->assertSame(self::SCHEMA_ID, $unpacked[PROTOCOL_ACCESSOR_SCHEMA_ID]);
        $this->assertSame(self::NULL_TERMINATED_AVRO_HEX, \bin2hex($unpacked[PROTOCOL_ACCESSOR_AVRO]));
    }
}
