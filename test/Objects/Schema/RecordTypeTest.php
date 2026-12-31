<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects\Schema;

use FlixTech\AvroSerializer\Objects\Schema;
use FlixTech\AvroSerializer\Objects\Schema\Record\FieldOption;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Schema::class)]
#[CoversClass(Schema\ComplexType::class)]
#[CoversClass(Schema\Record\Field::class)]
#[CoversClass(Schema\Record\FieldAliases::class)]
#[CoversClass(Schema\Record\FieldDefault::class)]
#[CoversClass(Schema\Record\FieldDoc::class)]
#[CoversClass(FieldOption::class)]
#[CoversClass(Schema\Record\FieldOrder::class)]
#[CoversClass(Schema\RecordType::class)]
class RecordTypeTest extends TestCase
{
    public function testItShouldSerializeRecordTypes(): void
    {
        $serializedRecord = Schema::record()
            ->name('object')
            ->namespace('org.acme')
            ->doc('A test object')
            ->aliases(['stdClass', 'array'])
            ->field('name', Schema::string(), FieldOption::doc('Name of the object'), FieldOption::orderDesc())
            ->field(
                'answer',
                Schema::int(),
                FieldOption::default(42),
                FieldOption::orderAsc(),
                FieldOption::aliases('wrong', 'correct'),
            )
            ->field('ignore', Schema::boolean(), FieldOption::orderIgnore())
            ->serialize();

        $expectedRecord = [
            'type' => 'record',
            'name' => 'object',
            'namespace' => 'org.acme',
            'doc' => 'A test object',
            'aliases' => ['stdClass', 'array'],
            'fields' => [
                [
                    'name' => 'name',
                    'type' => 'string',
                    'doc' => 'Name of the object',
                    'order' => 'descending',
                ],
                [
                    'name' => 'answer',
                    'type' => 'int',
                    'default' => 42,
                    'order' => 'ascending',
                    'aliases' => ['wrong', 'correct'],
                ],
                [
                    'name' => 'ignore',
                    'type' => 'boolean',
                    'order' => 'ignore',
                ],
            ],
        ];

        $this->assertEquals($expectedRecord, $serializedRecord);
    }

    public function testItShouldNotModifySchemasWhenChangingAttributesOrFields(): void
    {
        $record = Schema::record();
        $named = $record->name('object');
        $withField = $named->field('name', Schema::string());

        $this->assertSame(['type' => 'record', 'fields' => []], $record->serialize());
        $this->assertSame(['type' => 'record', 'name' => 'object', 'fields' => []], $named->serialize());
        $this->assertNotSame($named, $withField);
    }

    public function testItShouldExposeTheFieldOrders(): void
    {
        $this->assertEquals(new Schema\Record\FieldOrder('ascending'), Schema\Record\FieldOrder::asc());
        $this->assertEquals(new Schema\Record\FieldOrder('descending'), Schema\Record\FieldOrder::desc());
        $this->assertEquals(new Schema\Record\FieldOrder('ignore'), Schema\Record\FieldOrder::ignore());
    }

    public function testItShouldParseRecordTypes(): void
    {
        $parsedSchema = Schema::record()
            ->name('object')
            ->namespace('org.acme')
            ->doc('A test object')
            ->aliases(['stdClass', 'array'])
            ->field('name', Schema::string(), FieldOption::doc('Name of the object'), FieldOption::orderDesc())
            ->field(
                'answer',
                Schema::int(),
                FieldOption::default(42),
                FieldOption::orderAsc(),
                FieldOption::aliases('wrong', 'correct'),
            )
            ->field('ignore', Schema::boolean(), FieldOption::orderIgnore())
            ->parse();

        $this->assertEquals('record', $parsedSchema->type());
    }
}
