<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects\SchemaResolvers;

use AvroSchema;
use AvroSchemaParseException;
use FlixTech\AvroSerializer\Objects\SchemaResolverInterface;
use FlixTech\AvroSerializer\Objects\SchemaResolvers\ChainResolver;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use ReflectionException;

#[CoversClass(ChainResolver::class)]
class ChainResolverTest extends TestCase
{
    private SchemaResolverInterface|MockObject $chainOne;

    private SchemaResolverInterface|MockObject $chainTwo;

    private ChainResolver $chain;

    /**
     * @throws ReflectionException
     */
    protected function setUp(): void
    {
        $this->chainOne = $this->getMockBuilder(SchemaResolverInterface::class)->getMock();
        $this->chainTwo = $this->getMockBuilder(SchemaResolverInterface::class)->getMock();

        $this->chain = new ChainResolver($this->chainOne, $this->chainTwo);
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function testItWillExitEarlyWhenASchemaHasBeenResolved(): void
    {
        $record = 'I am a record';
        $avroSchema = AvroSchema::parse('{"type": "string"}');

        $this->chainOne
            ->expects($this->once())
            ->method('valueSchemaFor')
            ->with($record)
            ->willReturn($avroSchema);

        $this->chainTwo->expects($this->never())->method('valueSchemaFor');

        $actual = $this->chain->valueSchemaFor($record);

        $this->assertEquals($avroSchema, $actual);
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function testItWillExitEarlyWhenAKeySchemaHasBeenResolved(): void
    {
        $record = 'I am a record';
        $avroSchema = AvroSchema::parse('{"type": "string"}');

        $this->chainOne
            ->expects($this->once())
            ->method('keySchemaFor')
            ->with($record)
            ->willReturn($avroSchema);

        $this->chainTwo->expects($this->never())->method('keySchemaFor');

        $actual = $this->chain->keySchemaFor($record);

        $this->assertEquals($avroSchema, $actual);
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function testItWillCallAllResolvers(): void
    {
        $record = 'I am a record';
        $avroSchema = AvroSchema::parse('{"type": "string"}');

        $this->chainOne
            ->expects($this->once())
            ->method('valueSchemaFor')
            ->with($record)
            ->willThrowException(new InvalidArgumentException('I am not thrown #1'));

        $this->chainTwo
            ->expects($this->once())
            ->method('valueSchemaFor')
            ->with($record)
            ->willReturn($avroSchema);

        $actual = $this->chain->valueSchemaFor($record);

        $this->assertEquals($avroSchema, $actual);
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function testItWillCallAllResolversForKeySchemas(): void
    {
        $record = 'I am a record';
        $avroSchema = AvroSchema::parse('{"type": "string"}');

        $this->chainOne
            ->expects($this->once())
            ->method('keySchemaFor')
            ->with($record)
            ->willThrowException(new InvalidArgumentException('I am not thrown #1'));

        $this->chainTwo
            ->expects($this->once())
            ->method('keySchemaFor')
            ->with($record)
            ->willReturn($avroSchema);

        $actual = $this->chain->keySchemaFor($record);

        $this->assertEquals($avroSchema, $actual);
    }

    public function testItShouldCallAllResolversAndThrowForValueWhenNoResolverHasAResult(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No schema resolver in the chain is able to resolve the schema for the record');
        $record = 'I am a record';

        $this->chainOne
            ->expects($this->once())
            ->method('valueSchemaFor')
            ->with($record)
            ->willThrowException(new InvalidArgumentException('I am not thrown #1'));

        $this->chainTwo
            ->expects($this->once())
            ->method('valueSchemaFor')
            ->with($record)
            ->willThrowException(new InvalidArgumentException('I am not thrown #2'));

        $this->chain->valueSchemaFor($record);
    }

    public function testItShouldCallAllResolversAndReturnNullWhenNoKeyResolverHasAResult(): void
    {
        $record = 'I am a record';

        $this->chainOne
            ->expects($this->once())
            ->method('keySchemaFor')
            ->with($record)
            ->willThrowException(new InvalidArgumentException('I am not thrown #1'));

        $this->chainTwo
            ->expects($this->once())
            ->method('keySchemaFor')
            ->with($record)
            ->willThrowException(new InvalidArgumentException('I am not thrown #2'));

        $this->assertNull($this->chain->keySchemaFor($record));
    }
}
