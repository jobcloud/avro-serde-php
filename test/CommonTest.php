<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test;

use PHPUnit\Framework\Attributes\CoversFunction;
use Widmogrod\Monad\Maybe\Just;
use Widmogrod\Monad\Maybe\Nothing;

use function FlixTech\AvroSerializer\Common\get;
use function FlixTech\AvroSerializer\Common\getter;
use function Widmogrod\Functional\curryN;

use const FlixTech\AvroSerializer\Common\get;
use const FlixTech\AvroSerializer\Protocol\PROTOCOL_ACCESSOR_AVRO;
use const FlixTech\AvroSerializer\Protocol\PROTOCOL_ACCESSOR_SCHEMA_ID;
use const FlixTech\AvroSerializer\Protocol\PROTOCOL_ACCESSOR_VERSION;

#[CoversFunction('FlixTech\AvroSerializer\Common\get')]
#[CoversFunction('FlixTech\AvroSerializer\Common\getter')]
class CommonTest extends AbstractFunctionalTestCase
{
    public function testGetShouldReturnMaybeMonad(): void
    {
        $array = [
            PROTOCOL_ACCESSOR_VERSION => 0,
            PROTOCOL_ACCESSOR_SCHEMA_ID => self::SCHEMA_ID,
            PROTOCOL_ACCESSOR_AVRO => \hex2bin(self::HEX_BIN),
        ];

        $maybe = get(PROTOCOL_ACCESSOR_SCHEMA_ID, $array);

        $this->assertInstanceOf(Just::class, $maybe);
        $this->assertSame(self::SCHEMA_ID, $maybe->extract());
        $this->assertInstanceOf(Nothing::class, get('INVALID', $array));
    }

    public function testGetterReturnsCurriedGet(): void
    {
        $this->assertEquals(
            curryN(2, get),
            getter(),
        );
    }
}
