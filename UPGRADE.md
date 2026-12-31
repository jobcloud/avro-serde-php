# Upgrade notes

## Upgrading from 3.x

- PHP 8.3 or newer and Schema Registry Client 9.x are required.
- `AttributeName::NAMESPACE` has been renamed to `AttributeName::SCHEMA_NAMESPACE`.
- `AvroNameConverter` implements `NameConverterInterface` instead of the `AdvancedNameConverterInterface`, which
  was removed in Symfony 8.
- Class constants and signatures have native types, including the return type of `Protocol\validator()`.
- Invalid input now mostly throws `Assert\InvalidArgumentException` instead of a `TypeError`.
