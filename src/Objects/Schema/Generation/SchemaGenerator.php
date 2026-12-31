<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Objects\Schema\Generation;

use Assert\Assertion;
use FlixTech\AvroSerializer\Objects\Schema;
use FlixTech\AvroSerializer\Objects\Schema\AttributeName;
use FlixTech\AvroSerializer\Objects\Schema\Record\FieldOrder;
use FlixTech\AvroSerializer\Objects\Schema\TypeName;
use ReflectionClass;
use ReflectionException;
use ReflectionProperty;

class SchemaGenerator
{
    private SchemaAttributeReader $reader;

    private TypeMapper $typeMapper;

    public function __construct(SchemaAttributeReader $reader)
    {
        $this->reader = $reader;
        $this->typeMapper = new TypeMapper($this);
    }

    /**
     * @param class-string<object> $className
     *
     * @throws ReflectionException
     */
    public function generate(string $className): Schema
    {
        $class = new ReflectionClass($className);
        $attributes = $this->reader->readClassAttributes($class);

        return $this->generateFromClass($class, new Type(TypeName::RECORD, $attributes));
    }

    /**
     * @param ReflectionClass<object> $class
     */
    private function generateFromClass(ReflectionClass $class, Type $type): Schema
    {
        /** @var Schema\RecordType $schema */
        $schema = $this->schemaFromType($type);

        foreach ($class->getProperties() as $property) {
            $schema = $this->parseField($property, $schema);
        }

        return $schema;
    }

    private function schemaFromTypes(Type ...$types): Schema
    {
        if (\count($types) > 1) {
            $unionSchemas = \array_map([$this, 'schemaFromType'], $types);

            return Schema::union(...$unionSchemas);
        }

        return $this->schemaFromType($types[0]);
    }

    private function schemaFromType(Type $type): Schema
    {
        return $this->applyAttributes(
            $this->typeMapper->toSchema($type),
            $type->getAttributes(),
        );
    }

    private function parseField(ReflectionProperty $property, Schema\RecordType $rootSchema): Schema\RecordType
    {
        $attributes = $this->reader->readPropertyAttributes($property);

        if (0 === \count($attributes)) {
            return $rootSchema;
        }

        $fieldSchema = $this->schemaFromTypes(...$attributes->types());

        $fieldName = $attributes->has(AttributeName::NAME)
            ? $this->stringAttribute($attributes, AttributeName::NAME)
            : $property->getName();
        $options = [];

        if ($attributes->has(AttributeName::DOC)) {
            $options[] = Schema\Record\FieldOption::doc($this->stringAttribute($attributes, AttributeName::DOC));
        }

        if ($attributes->has(AttributeName::DEFAULT)) {
            $options[] = Schema\Record\FieldOption::default($attributes->get(AttributeName::DEFAULT));
        }

        if ($attributes->has(AttributeName::ORDER)) {
            $options[] = new FieldOrder($this->stringAttribute($attributes, AttributeName::ORDER));
        }

        if ($attributes->has(AttributeName::ALIASES)) {
            /** @var mixed $aliases */
            $aliases = $attributes->get(AttributeName::ALIASES);
            Assertion::isArray($aliases);
            Assertion::allString($aliases);
            /** @var array<array-key, string> $aliases */
            $options[] = Schema\Record\FieldOption::aliases(...$aliases);
        }

        return $rootSchema->field($fieldName, $fieldSchema, ...$options);
    }

    private function stringAttribute(SchemaAttributes $attributes, string $name): string
    {
        /** @var mixed $value */
        $value = $attributes->get($name);
        Assertion::string($value);

        return $value;
    }

    private function applyAttributes(Schema $schema, SchemaAttributes $attributes): Schema
    {
        foreach ($attributes->options() as $attribute) {
            if ($attribute instanceof VariadicAttribute) {
                $schema = $this->applyAttribute($schema, $attribute->name(), ...$attribute->value());

                continue;
            }

            if ($attribute instanceof TypeOnlyAttribute) {
                $types = $attribute->attributes()->types();
                $schema = $this->applyAttribute($schema, $attribute->name(), $this->schemaFromTypes(...$types));

                continue;
            }

            if ('' === $attribute->name() || AttributeName::TARGET_CLASS === $attribute->name()) {
                continue;
            }

            $schema = $this->applyAttribute($schema, $attribute->name(), $attribute->value());
        }

        return $schema;
    }

    /**
     * Attribute names map to the fluent methods of the schema types.
     */
    private function applyAttribute(Schema $schema, string $method, mixed ...$arguments): Schema
    {
        $callable = [$schema, $method];
        Assertion::isCallable($callable);

        /** @var mixed $result */
        $result = $callable(...$arguments);
        Assertion::isInstanceOf($result, Schema::class);

        return $result;
    }
}
