<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects;

use FlixTech\AvroSerializer\Objects\DefaultSchemaGeneratorFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DefaultSchemaGeneratorFactory::class)]
class DefaultSchemaGeneratorFactoryTest extends TestCase
{
    public function testItShouldProduceANewSchemaGeneratorOnEachCall(): void
    {
        $this->assertNotSame(
            DefaultSchemaGeneratorFactory::get(),
            DefaultSchemaGeneratorFactory::get(),
        );
    }
}
