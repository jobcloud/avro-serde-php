<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects\Schema;

use FlixTech\AvroSerializer\Objects\Schema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Schema::class)]
#[CoversClass(Schema\ComplexType::class)]
#[CoversClass(Schema\FixedType::class)]
class FixedTypeTest extends TestCase
{
    public function testItShouldSerializeFixedTypes(): void
    {
        $serializedFixedType = Schema::fixed()
            ->namespace('org.acme')
            ->name('md5')
            ->size(16)
            ->aliases('hash', 'fileHash')
            ->serialize();

        $expectedFixedType = [
            'type' => 'fixed',
            'namespace' => 'org.acme',
            'name' => 'md5',
            'size' => 16,
            'aliases' => ['hash', 'fileHash'],
        ];

        $this->assertEquals($expectedFixedType, $serializedFixedType);
    }

    public function testItShouldParseFixedTypes(): void
    {
        $parsedSchema = Schema::fixed()
            ->namespace('org.acme')
            ->name('md5')
            ->size(16)
            ->aliases('hash', 'fileHash')
            ->parse();

        $this->assertEquals('fixed', $parsedSchema->type());
    }
}
