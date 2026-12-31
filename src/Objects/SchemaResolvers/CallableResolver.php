<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Objects\SchemaResolvers;

use Assert\Assertion;
use AvroSchema;
use AvroSchemaParseException;
use FlixTech\AvroSerializer\Objects\SchemaResolverInterface;
use Stringable;

class CallableResolver implements SchemaResolverInterface
{
    /**
     * @var callable
     */
    private $valueSchemaResolverCallable;

    /**
     * @var callable|null
     */
    private $keySchemaResolverCallable;

    public function __construct(callable $valueSchemaResolverCallable, ?callable $keySchemaResolverCallable = null)
    {
        $this->valueSchemaResolverCallable = $valueSchemaResolverCallable;
        $this->keySchemaResolverCallable = $keySchemaResolverCallable;
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function valueSchemaFor(mixed $record): AvroSchema
    {
        return $this->resolveSchema($this->valueSchemaResolverCallable, $record);
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function keySchemaFor(mixed $record): ?AvroSchema
    {
        if (!$this->keySchemaResolverCallable) {
            return null;
        }

        return $this->resolveSchema($this->keySchemaResolverCallable, $record);
    }

    /**
     * @throws AvroSchemaParseException
     */
    private function resolveSchema(callable $resolver, mixed $record): AvroSchema
    {
        /** @var mixed $schema */
        $schema = \call_user_func($resolver, $record);

        // Resolvers may return the JSON string or e.g. an AvroSchema instance
        if ($schema instanceof Stringable) {
            $schema = (string) $schema;
        }

        Assertion::string($schema);

        return AvroSchema::parse($schema);
    }
}
