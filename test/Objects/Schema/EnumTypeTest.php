<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects\Schema;

use FlixTech\AvroSerializer\Objects\Schema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Schema::class)]
#[CoversClass(Schema\ComplexType::class)]
#[CoversClass(Schema\EnumType::class)]
#[CoversClass(Schema\NamedType::class)]
class EnumTypeTest extends TestCase
{
    public function testItShouldSerializeEnumTypes(): void
    {
        $serializedEnum = Schema::enum()
            ->name('Suit')
            ->namespace('com.org.acme')
            ->aliases('outfit', 'elegant')
            ->doc('Suit up!')
            ->symbols(...['SPADES', 'HEARTS', 'DIAMONDS', 'CLUBS'])
            ->default('SPADES')
            ->serialize();

        $expectedEnum = [
            'type' => 'enum',
            'name' => 'Suit',
            'namespace' => 'com.org.acme',
            'aliases' => ['outfit', 'elegant'],
            'doc' => 'Suit up!',
            'symbols' => ['SPADES', 'HEARTS', 'DIAMONDS', 'CLUBS'],
            'default' => 'SPADES',
        ];

        $this->assertEquals($expectedEnum, $serializedEnum);
    }

    public function testItShouldParseEnumTypes(): void
    {
        $parsedSchema = Schema::enum()
            ->name('Suit')
            ->namespace('com.org.acme')
            ->aliases('outfit', 'elegant')
            ->doc('Suit up!')
            ->symbols('SPADES', 'HEARTS', 'DIAMONDS', 'CLUBS')
            ->default('SPADES')
            ->parse();

        $this->assertEquals('enum', $parsedSchema->type());
    }
}
