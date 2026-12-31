<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Objects\SchemaResolvers;

use Assert\Assert;
use Assert\Assertion;
use AvroSchema;
use AvroSchemaParseException;
use FlixTech\AvroSerializer\Objects\SchemaResolverInterface;

class FileResolver implements SchemaResolverInterface
{
    private string $baseDir;

    /**
     * @var callable
     */
    private $inflector;

    public function __construct(string $baseDir, callable $inflector)
    {
        $this->baseDir = $baseDir;
        $this->inflector = $inflector;
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function valueSchemaFor(mixed $record): AvroSchema
    {
        $inflectedFileName = $this->inflectFileName($record, false);

        $filePath = $this->getFilePath($inflectedFileName);

        Assert::that($filePath)->string()->file();

        // @mago-expect lint:no-error-control-operator
        return AvroSchema::parse((string) @\file_get_contents($filePath));
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function keySchemaFor(mixed $record): ?AvroSchema
    {
        $inflectedFileName = $this->inflectFileName($record, true);

        // A missing key schema file is expected and results in `null`
        // @mago-expect lint:no-error-control-operator
        $fileContents = @\file_get_contents($this->getFilePath($inflectedFileName));

        if (false === $fileContents) {
            return null;
        }

        return AvroSchema::parse($fileContents);
    }

    private function inflectFileName(mixed $record, bool $isKey): string
    {
        /** @var mixed $inflectedFileName */
        $inflectedFileName = \call_user_func($this->inflector, $record, $isKey);
        Assertion::string($inflectedFileName);
        Assertion::notEmpty($inflectedFileName);

        return $inflectedFileName;
    }

    private function getFilePath(string $inflectedFileName): string
    {
        return \sprintf(
            '%s/%s',
            $this->baseDir,
            $inflectedFileName,
        );
    }
}
