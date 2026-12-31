<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects\SchemaResolvers;

use AvroSchema;
use AvroSchemaParseException;
use FlixTech\AvroSerializer\Objects\SchemaResolvers\FileResolver;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\TestCase;
use Widmogrod\Common\ValueOfInterface;

use function FlixTech\AvroSerializer\Common\inflectRecord;

#[CoversClass(FileResolver::class)]
#[CoversFunction('FlixTech\AvroSerializer\Common\inflectRecord')]
class FileResolverTest extends TestCase
{
    /**
     * @throws AvroSchemaParseException
     */
    public function testItShouldFindValueAndKeySchemasWhenDefined(): void
    {
        $fileSchemaResolver = $this->getFileSchemaResolverInstance();

        $valueSchema = $fileSchemaResolver->valueSchemaFor(new TestRecordOne());
        $this->assertEquals(AvroSchema::parse('{"type": "int"}'), $valueSchema);

        $keySchema = $fileSchemaResolver->keySchemaFor(new TestRecordOne());
        $this->assertEquals(AvroSchema::parse('{"type": "string"}'), $keySchema);

        $valueSchema = $fileSchemaResolver->valueSchemaFor(new TestRecordTwo());
        $this->assertEquals(AvroSchema::parse('{"type": "int"}'), $valueSchema);

        $this->assertNull($fileSchemaResolver->keySchemaFor(new TestRecordTwo()));
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function testItShouldFailForNonExistingValueSchema(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $fromSchemaFileResolver = $this->getFileSchemaResolverInstance();

        $this->assertNull($fromSchemaFileResolver->keySchemaFor(new TestRecordThree()));
        $fromSchemaFileResolver->valueSchemaFor(new TestRecordThree());
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function testItShouldFailForValueSchemaForInvalidInflectorResult(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $baseDir = __DIR__ . '/files';

        $inflector = static fn() => '';

        $fromSchemaFileResolver = new FileResolver($baseDir, $inflector);
        $fromSchemaFileResolver->valueSchemaFor(new TestRecordOne());
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function testItShouldFailForKeySchemaForInvalidInflectorResult(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $baseDir = __DIR__ . '/files';

        $inflector = static fn() => '';

        $fromSchemaFileResolver = new FileResolver($baseDir, $inflector);
        $fromSchemaFileResolver->keySchemaFor(new TestRecordOne());
    }

    public function testItShouldRejectInflectedFileNamesWhichAreNoStrings(): void
    {
        $resolver = new FileResolver(__DIR__ . '/files', static fn() => 42);

        $this->expectException(InvalidArgumentException::class);

        $resolver->valueSchemaFor(new TestRecordOne());
    }

    protected function getFileSchemaResolverInstance(): FileResolver
    {
        $baseDir = __DIR__ . '/files';

        $inflector = static function ($record, bool $isKey) {
            $ext = $isKey ? '.key.json' : '.json';

            /** @var ValueOfInterface $inflectedString */
            $inflectedString = inflectRecord($record)
                ->map(
                    static fn($inflectedObjectName) => $inflectedObjectName . $ext,
                );

            return $inflectedString->extract();
        };

        return new FileResolver($baseDir, $inflector);
    }
}

class TestRecordOne
{
}

class TestRecordTwo
{
}

class TestRecordThree
{
}
