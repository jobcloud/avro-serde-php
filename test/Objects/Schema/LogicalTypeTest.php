<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects\Schema;

use FlixTech\AvroSerializer\Objects\Schema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Schema::class)]
#[CoversClass(Schema\ComplexType::class)]
#[CoversClass(Schema\DurationType::class)]
#[CoversClass(Schema\LogicalType::class)]
#[CoversClass(Schema\NamedType::class)]
#[CoversClass(Schema\DateType::class)]
#[CoversClass(Schema\LocalTimestampMicros::class)]
#[CoversClass(Schema\LocalTimestampMillisType::class)]
#[CoversClass(Schema\TimeMicrosType::class)]
#[CoversClass(Schema\TimeMillisType::class)]
#[CoversClass(Schema\TimestampMicrosType::class)]
#[CoversClass(Schema\TimestampMillisType::class)]
#[CoversClass(Schema\UuidType::class)]
class LogicalTypeTest extends TestCase
{
    #[DataProvider('provideLogicalTypes')]
    public function testItShouldSerializeSimpleLogicalTypes(
        callable $factory,
        string $expectedAnnotatedType,
        string $expectedLogicalType,
    ): void {
        $expectedSchema = [
            'type' => $expectedAnnotatedType,
            'logicalType' => $expectedLogicalType,
        ];

        $this->assertEquals($expectedSchema, $factory()->serialize());
    }

    #[DataProvider('provideLogicalTypes')]
    public function testItShouldParseSimpleLogicalTypes(
        callable $factory,
        string $expectedType,
        string $expectedLogicalType,
    ): void {
        $parsedSchema = $factory()->parse();
        $this->assertEquals($expectedType, $parsedSchema->type());
        $this->assertEquals($expectedLogicalType, $parsedSchema->logical_type());
    }

    public function testItShouldSerializeDurationTypes(): void
    {
        $schema = Schema::duration()
            ->name('User')
            ->namespace('org.acme')
            ->aliases('foobar')
            ->serialize();

        $expected = [
            'logicalType' => 'duration',
            'type' => 'fixed',
            'name' => 'User',
            'namespace' => 'org.acme',
            'aliases' => ['foobar'],
            'size' => 12,
        ];

        $this->assertEquals($expected, $schema);
    }

    public function testItShouldParseDurationTypes(): void
    {
        $parsedSchema = Schema::duration()
            ->name('User')
            ->namespace('org.acme')
            ->aliases('foobar')
            ->parse();

        $this->assertEquals('fixed', $parsedSchema->type());
        $this->assertEquals('duration', $parsedSchema->logical_type());
    }

    /**
     * @return array<string, array{callable, string, string}>
     */
    public static function provideLogicalTypes(): array
    {
        return [
            'uuid' => [Schema::uuid(...), 'string', 'uuid'],
            'date' => [Schema::date(...), 'int', 'date'],
            'time-millis' => [Schema::timeMillis(...), 'int', 'time-millis'],
            'time-micros' => [Schema::timeMicros(...), 'long', 'time-micros'],
            'timestamp-millis' => [Schema::timestampMillis(...), 'long', 'timestamp-millis'],
            'timestamp-micros' => [Schema::timestampMicros(...), 'long', 'timestamp-micros'],
            'local-timestamp-millis' => [
                Schema::localTimestampMillis(...),
                'long',
                'local-timestamp-millis',
            ],
            'local-timestamp-micros' => [
                Schema::localTimestampMicros(...),
                'long',
                'local-timestamp-micros',
            ],
        ];
    }
}
