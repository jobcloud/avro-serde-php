<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Objects\Schema\Generation;

use Assert\Assertion;
use Closure;
use FlixTech\AvroSerializer\Objects\Schema;
use FlixTech\AvroSerializer\Objects\Schema\AttributeName;
use FlixTech\AvroSerializer\Objects\Schema\TypeName;

final class TypeMapper
{
    /**
     * @var array<string, Closure(Type): Schema>
     */
    private array $mappers;

    public function __construct(SchemaGenerator $generator)
    {
        $this->mappers = [
            TypeName::RECORD => $this->recordType($generator),
            TypeName::NULL => $this->simpleType(Schema::null()),
            TypeName::BOOLEAN => $this->simpleType(Schema::boolean()),
            TypeName::INT => $this->simpleType(Schema::int()),
            TypeName::LONG => $this->simpleType(Schema::long()),
            TypeName::FLOAT => $this->simpleType(Schema::float()),
            TypeName::DOUBLE => $this->simpleType(Schema::double()),
            TypeName::BYTES => $this->simpleType(Schema::bytes()),
            TypeName::STRING => $this->simpleType(Schema::string()),
            TypeName::ARRAY => $this->simpleType(Schema::array()),
            TypeName::MAP => $this->simpleType(Schema::map()),
            TypeName::ENUM => $this->simpleType(Schema::enum()),
            TypeName::FIXED => $this->simpleType(Schema::fixed()),
        ];
    }

    public function toSchema(Type $type): Schema
    {
        $mapper = $this->mappers[$type->getTypeName()] ?? $this->namedType();

        return $mapper($type);
    }

    /**
     * @return Closure(Type): Schema
     */
    private function simpleType(Schema $schema): Closure
    {
        return static fn(Type $_type): Schema => $schema;
    }

    /**
     * @return Closure(Type): Schema
     */
    private function recordType(SchemaGenerator $generator): Closure
    {
        return static function (Type $type) use ($generator): Schema {
            $attributes = $type->getAttributes();

            if ($attributes->has(AttributeName::TARGET_CLASS)) {
                /** @var mixed $targetClass */
                $targetClass = $attributes->get(AttributeName::TARGET_CLASS);
                Assertion::string($targetClass);

                // Unknown classes are reported by the generator's ReflectionException
                /** @var class-string $targetClass */
                return $generator->generate($targetClass);
            }

            return Schema::record();
        };
    }

    /**
     * @return Closure(Type): Schema
     */
    private function namedType(): Closure
    {
        return static fn(Type $type): Schema => Schema::named($type->getTypeName());
    }
}
