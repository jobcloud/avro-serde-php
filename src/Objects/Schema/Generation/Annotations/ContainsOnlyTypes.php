<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Objects\Schema\Generation\Annotations;

use FlixTech\AvroSerializer\Objects\Schema\Generation\SchemaAttribute;
use FlixTech\AvroSerializer\Objects\Schema\Generation\SchemaAttributes;

trait ContainsOnlyTypes
{
    /**
     * @psalm-var string|AvroType|array<string|AvroType>
     */
    public string|array|AvroType $value;

    /**
     * @return array<SchemaAttribute>
     */
    public function value(): array
    {
        if (!\is_array($this->value)) {
            return [$this->valueToType($this->value)];
        }

        return \array_map($this->valueToType(...), $this->value);
    }

    public function attributes(): SchemaAttributes
    {
        return new SchemaAttributes(...$this->value());
    }

    private function valueToType(string|AvroType $value): AvroType
    {
        if ($value instanceof AvroType) {
            return $value;
        }

        return AvroType::create($value);
    }
}
