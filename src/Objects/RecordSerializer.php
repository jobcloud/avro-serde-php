<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Objects;

use Assert\Assertion;
use AvroIOException;
use AvroSchema;
use Exception;
use FlixTech\SchemaRegistryApi\Exception\SchemaNotFoundException;
use FlixTech\SchemaRegistryApi\Exception\SchemaRegistryException;
use FlixTech\SchemaRegistryApi\Exception\SubjectNotFoundException;
use FlixTech\SchemaRegistryApi\Registry;
use GuzzleHttp\Promise\PromiseInterface;
use InvalidArgumentException;
use Widmogrod\Monad\Either\Either;

use function FlixTech\AvroSerializer\Common\memoize;
use function FlixTech\AvroSerializer\Protocol\decode;
use function FlixTech\AvroSerializer\Protocol\encoder;
use function FlixTech\AvroSerializer\Protocol\validator;
use function FlixTech\AvroSerializer\Serialize\avroDatumReader;
use function FlixTech\AvroSerializer\Serialize\avroDatumWriter;
use function Widmogrod\Functional\curryN;
use function Widmogrod\Functional\valueOf;

use const FlixTech\AvroSerializer\Common\get;
use const FlixTech\AvroSerializer\Protocol\PROTOCOL_ACCESSOR_AVRO;
use const FlixTech\AvroSerializer\Protocol\PROTOCOL_ACCESSOR_SCHEMA_ID;
use const FlixTech\AvroSerializer\Protocol\WIRE_FORMAT_PROTOCOL_VERSION;
use const Widmogrod\Functional\identity;
use const Widmogrod\Functional\reThrow;

class RecordSerializer
{
    public const string OPTION_REGISTER_MISSING_SCHEMAS = 'register_missing_schemas';
    public const string OPTION_REGISTER_MISSING_SUBJECTS = 'register_missing_subjects';

    protected Registry $registry;

    /**
     * @var callable
     */
    protected $datumWriterFactoryFunc;

    /**
     * @var callable
     */
    protected $datumReaderFactoryFunc;

    /**
     * @var callable
     */
    protected $protocolEncoderFactoryFunc;

    /**
     * @var callable
     */
    protected $schemaIdGetter;

    /**
     * @var callable
     */
    protected $avroBinaryGetter;

    protected bool $registerMissingSchemas;

    protected bool $registerNonExistingSubjects;

    /**
     * @var callable
     */
    protected $protocolValidatorFunc;

    /**
     * @param array<string,mixed> $options
     *
     * @throws AvroIOException
     */
    public function __construct(Registry $registry, array $options = [])
    {
        $this->registry = $registry;

        $this->datumWriterFactoryFunc = avroDatumWriter();
        $this->datumReaderFactoryFunc = avroDatumReader();

        $this->protocolEncoderFactoryFunc = encoder(WIRE_FORMAT_PROTOCOL_VERSION);
        $this->protocolValidatorFunc = validator(WIRE_FORMAT_PROTOCOL_VERSION);

        $get = curryN(2, get);

        /** @var mixed $schemaIdGetter */
        $schemaIdGetter = $get(PROTOCOL_ACCESSOR_SCHEMA_ID);
        Assertion::isCallable($schemaIdGetter);
        $this->schemaIdGetter = $schemaIdGetter;

        /** @var mixed $avroBinaryGetter */
        $avroBinaryGetter = $get(PROTOCOL_ACCESSOR_AVRO);
        Assertion::isCallable($avroBinaryGetter);
        $this->avroBinaryGetter = $avroBinaryGetter;

        $this->registerMissingSchemas = \boolval($options[self::OPTION_REGISTER_MISSING_SCHEMAS] ?? false);
        $this->registerNonExistingSubjects = \boolval($options[self::OPTION_REGISTER_MISSING_SUBJECTS] ?? false);
    }

    /**
     * @throws Exception
     * @throws SchemaRegistryException
     */
    public function encodeRecord(string $subject, AvroSchema $schema, mixed $record): string
    {
        $schemaId = $this->getSchemaIdForSchema($subject, $schema);
        $cachedWriter = $this->memoizedCallable($this->datumWriterFactoryFunc, $schema, 'writer_' . $schemaId);

        /** @var mixed $written */
        $written = $cachedWriter($record);
        Assertion::isInstanceOf($written, Either::class);

        /** @var mixed $encoded */
        $encoded = $written->bind(
            $this->memoizedCallable($this->protocolEncoderFactoryFunc, $schemaId, 'encoder_' . $schemaId),
        );
        Assertion::isInstanceOf($encoded, Either::class);

        /** @var mixed $message */
        $message = $encoded->either(reThrow, identity);
        Assertion::string($message);

        return $message;
    }

    /**
     * @throws InvalidArgumentException
     * @throws Exception
     * @throws SchemaRegistryException
     */
    public function decodeMessage(string $binaryMessage, ?AvroSchema $readersSchema = null): mixed
    {
        $decoded = decode($binaryMessage);
        /** @var mixed $schemaId */
        $schemaId = valueOf($decoded->bind($this->schemaIdGetter));
        Assertion::integer($schemaId, 'Could not read the schema id from the message.');

        /** @var mixed $writersSchema */
        $writersSchema = $this->extractValueFromRegistryResponse($this->registry->schemaForId($schemaId));
        Assertion::isInstanceOf($writersSchema, AvroSchema::class);
        $readersSchema ??= $writersSchema;
        $cachedReader = $this->memoizedCallable($this->datumReaderFactoryFunc, $writersSchema, 'reader_' . $schemaId);

        /** @var \Widmogrod\Monad\Maybe\Maybe $validated */
        $validated = $decoded->bind($this->protocolValidatorFunc);

        /** @var mixed $datumReader */
        $datumReader = $cachedReader($readersSchema);
        Assertion::isCallable($datumReader);

        /** @var Either $read */
        $read = $validated
            ->orElse(static function () {
                throw new InvalidArgumentException('Could not validate message wire protocol.');
            })
            ->bind($this->avroBinaryGetter)
            ->bind($datumReader);

        return $read->either(reThrow, identity);
    }

    private function memoizedCallable(callable $factory, mixed $argument, string $key): callable
    {
        /** @var mixed $memoized */
        $memoized = memoize($factory, [$argument], $key);
        Assertion::isCallable($memoized);

        return $memoized;
    }

    /**
     * @throws Exception
     * @throws SchemaRegistryException
     */
    private function getSchemaIdForSchema(string $subject, AvroSchema $schema): int
    {
        try {
            /** @var mixed $schemaId */
            $schemaId = $this->extractValueFromRegistryResponse($this->registry->schemaId($subject, $schema));
        } catch (SchemaRegistryException $e) {
            $this->handleSubjectOrSchemaNotFound($e);

            /** @var mixed $schemaId */
            $schemaId = $this->extractValueFromRegistryResponse($this->registry->register($subject, $schema));
        }

        Assertion::integer($schemaId);

        return $schemaId;
    }

    /**
     * Promises of the asynchronous registries may be fulfilled with an exception instead of being rejected.
     *
     * @throws Exception
     */
    private function extractValueFromRegistryResponse(int|AvroSchema|PromiseInterface $response): mixed
    {
        if (!$response instanceof PromiseInterface) {
            return $response;
        }

        /** @var mixed $value */
        $value = $response->wait();

        if ($value instanceof Exception) {
            throw $value;
        }

        return $value;
    }

    /**
     * @throws SchemaRegistryException
     */
    private function handleSubjectOrSchemaNotFound(SchemaRegistryException $e): void
    {
        switch (\get_class($e)) {
            case SchemaNotFoundException::class:
                if (!$this->registerMissingSchemas) {
                    throw $e;
                }

                break;
            case SubjectNotFoundException::class:
                if (!$this->registerNonExistingSubjects) {
                    throw $e;
                }

                break;
            default:
                // @codeCoverageIgnoreStart
                throw $e;
                // @codeCoverageIgnoreEnd
        }
    }
}
