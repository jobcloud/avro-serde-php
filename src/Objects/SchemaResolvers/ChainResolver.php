<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Objects\SchemaResolvers;

use AvroSchema;
use Exception;
use FlixTech\AvroSerializer\Objects\SchemaResolverInterface;
use InvalidArgumentException;

class ChainResolver implements SchemaResolverInterface
{
    /**
     * @var SchemaResolverInterface[]
     */
    private array $chain;

    public function __construct(SchemaResolverInterface ...$chain)
    {
        $this->chain = $chain;
    }

    public function valueSchemaFor(mixed $record): AvroSchema
    {
        foreach ($this->chain as $schemaResolver) {
            try {
                return $schemaResolver->valueSchemaFor($record);
            } catch (Exception) {
                continue;
            }
        }

        throw new InvalidArgumentException(
            'No schema resolver in the chain is able to resolve the schema for the record',
        );
    }

    public function keySchemaFor(mixed $record): ?AvroSchema
    {
        foreach ($this->chain as $schemaResolver) {
            try {
                $keySchema = $schemaResolver->keySchemaFor($record);
            } catch (Exception) {
                continue;
            }

            if (null !== $keySchema) {
                return $keySchema;
            }
        }

        return null;
    }
}
