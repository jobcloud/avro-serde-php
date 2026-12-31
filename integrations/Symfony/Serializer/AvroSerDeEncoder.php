<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Integrations\Symfony\Serializer;

use Assert\Assert;
use Assert\Assertion;
use AvroSchema;
use AvroSchemaParseException;
use FlixTech\AvroSerializer\Objects\RecordSerializer;
use Symfony\Component\Serializer\Encoder\DecoderInterface;
use Symfony\Component\Serializer\Encoder\EncoderInterface;

class AvroSerDeEncoder implements EncoderInterface, DecoderInterface
{
    public const string FORMAT_AVRO = 'avro_with_registry';

    public const string CONTEXT_ENCODE_WRITERS_SCHEMA = self::FORMAT_AVRO . '.writers_schema';
    public const string CONTEXT_ENCODE_SUBJECT = self::FORMAT_AVRO . '.subject';
    public const string CONTEXT_DECODE_READERS_SCHEMA = self::FORMAT_AVRO . '.readers_schema';

    private RecordSerializer $recordSerializer;

    public function __construct(RecordSerializer $recordSerializer)
    {
        $this->recordSerializer = $recordSerializer;
    }

    /**
     * @throws \FlixTech\SchemaRegistryApi\Exception\SchemaRegistryException
     */
    public function decode(string $data, string $format, array $context = []): mixed
    {
        /** @var mixed $readersSchema */
        $readersSchema = $context[self::CONTEXT_DECODE_READERS_SCHEMA] ?? null;

        if (null !== $readersSchema) {
            Assertion::isInstanceOf($readersSchema, AvroSchema::class);
        }

        return $this->recordSerializer->decodeMessage($data, $readersSchema);
    }

    public function supportsDecoding($format): bool
    {
        return self::FORMAT_AVRO === $format;
    }

    /**
     * @throws AvroSchemaParseException
     * @throws \FlixTech\SchemaRegistryApi\Exception\SchemaRegistryException
     */
    public function encode($data, $format, array $context = []): string
    {
        [$subject, $writersSchema] = $this->validateEncodeContext($context);

        return $this->recordSerializer->encodeRecord(
            $subject,
            AvroSchema::parse((string) $writersSchema),
            $data,
        );
    }

    public function supportsEncoding($format): bool
    {
        return self::FORMAT_AVRO === $format;
    }

    /**
     * @param array<array-key, mixed> $context
     *
     * @return array{string, AvroSchema} subject and writers schema
     */
    private function validateEncodeContext(array $context): array
    {
        Assert::that($context)
            ->keyIsset(self::CONTEXT_ENCODE_WRITERS_SCHEMA)
            ->keyIsset(self::CONTEXT_ENCODE_SUBJECT);

        /** @var mixed $writersSchema */
        $writersSchema = $context[self::CONTEXT_ENCODE_WRITERS_SCHEMA];
        Assertion::isInstanceOf($writersSchema, AvroSchema::class);

        /** @var mixed $subject */
        $subject = $context[self::CONTEXT_ENCODE_SUBJECT];
        Assertion::string($subject);
        Assert::that($subject)
            ->notBlank()
            ->notEmpty();

        return [$subject, $writersSchema];
    }
}
