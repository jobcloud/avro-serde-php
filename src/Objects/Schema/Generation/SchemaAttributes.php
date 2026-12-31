<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Objects\Schema\Generation;

use Assert\Assertion;
use Countable;
use FlixTech\AvroSerializer\Objects\Schema\AttributeName;

class SchemaAttributes implements Countable
{
    /**
     * @var array<string, array<SchemaAttribute>>
     */
    private array $attributes = [];

    /**
     * @var array<SchemaAttribute>
     */
    private array $optionAttributes = [];

    public function __construct(SchemaAttribute ...$attributes)
    {
        foreach ($attributes as $attribute) {
            $this->add($attribute);
        }
    }

    /**
     * @return array<Type>
     */
    public function types(): array
    {
        return \array_map(
            static function (SchemaAttribute $schemaAttribute): Type {
                /** @var mixed $typeName */
                $typeName = $schemaAttribute->value();
                Assertion::string($typeName);

                return new Type($typeName, $schemaAttribute->attributes());
            },
            $this->attributes[AttributeName::TYPE] ?? [],
        );
    }

    /**
     * @return array<SchemaAttribute>
     */
    public function options(): array
    {
        return $this->optionAttributes;
    }

    public function has(string $name): bool
    {
        return isset($this->attributes[$name]);
    }

    public function get(string $name): mixed
    {
        return $this->attributes[$name][0]->value();
    }

    public function count(): int
    {
        return \count($this->attributes);
    }

    private function add(SchemaAttribute $attribute): void
    {
        $this->attributes[$attribute->name()][] = $attribute;

        if (AttributeName::TYPE !== $attribute->name()) {
            $this->optionAttributes[] = $attribute;
        }
    }
}
