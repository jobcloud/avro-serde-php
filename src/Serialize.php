<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Serialize;

use Assert\Assertion;
use AvroException;
use AvroIOBinaryDecoder;
use AvroIOBinaryEncoder;
use AvroIODatumReader;
use AvroIODatumWriter;
use AvroIOException;
use AvroSchema;
use AvroStringIO;
use FlixTech\AvroSerializer\Objects\Exceptions\Exceptions;
use Widmogrod\Monad\Either\Either;
use Widmogrod\Monad\Either\Left;
use Widmogrod\Monad\Either\Right;

use function Widmogrod\Functional\curryN;
use function Widmogrod\Functional\tryCatch;

const avroStringIo = '\FlixTech\AvroSerializer\Serialize\avroStringIo';

/**
 * @throws AvroIOException
 */
function avroStringIo(string $contents): AvroStringIO
{
    return new AvroStringIO($contents);
}

const avroBinaryEncoder = '\FlixTech\AvroSerializer\Serialize\avroBinaryEncoder';

function avroBinaryEncoder(AvroStringIO $io): AvroIOBinaryEncoder
{
    return new AvroIOBinaryEncoder($io);
}

const avroBinaryDecoder = '\FlixTech\AvroSerializer\Serialize\avroBinaryDecoder';

function avroBinaryDecoder(AvroStringIO $io): AvroIOBinaryDecoder
{
    return new AvroIOBinaryDecoder($io);
}

const avroDatumWriter = '\FlixTech\AvroSerializer\Serialize\avroDatumWriter';

/**
 * @throws AvroIOException
 */
function avroDatumWriter(): callable
{
    $writer = new AvroIODatumWriter();
    $io = avroStringIo('');

    /** @var mixed $withWriter */
    $withWriter = curryN(4, writeDatum)($writer);
    Assertion::isCallable($withWriter);

    /** @var mixed $datumWriter */
    $datumWriter = $withWriter($io);
    Assertion::isCallable($datumWriter);

    return $datumWriter;
}

const writeDatum = '\FlixTech\AvroSerializer\Serialize\writeDatum';

function writeDatum(AvroIODatumWriter $writer, AvroStringIO $io, AvroSchema $schema, mixed $record): Either
{
    /** @var mixed $result */
    $result = tryCatch(
        static function (mixed $record) use ($schema, $writer, $io): Right {
            $io->truncate();
            $writer->write_data($schema, $record, avroBinaryEncoder($io));

            return new Right($io->string());
        },
        static fn(AvroException $e): Left => new Left(
            Exceptions::forEncode($record, $schema, $e),
        ),
        $record,
    );
    Assertion::isInstanceOf($result, Either::class);

    return $result;
}

const avroDatumReader = '\FlixTech\AvroSerializer\Serialize\avroDatumReader';

/**
 * @throws AvroIOException
 */
function avroDatumReader(): callable
{
    $reader = new AvroIODatumReader();
    $io = avroStringIo('');

    /** @var mixed $withReader */
    $withReader = curryN(5, readDatum)($reader);
    Assertion::isCallable($withReader);

    /** @var mixed $datumReader */
    $datumReader = $withReader($io);
    Assertion::isCallable($datumReader);

    return $datumReader;
}

const readDatum = '\FlixTech\AvroSerializer\Serialize\readDatum';

function readDatum(
    AvroIODatumReader $reader,
    AvroStringIO $io,
    AvroSchema $writersSchema,
    AvroSchema $readersSchema,
    mixed $data,
): Either {
    Assertion::string($data);

    /** @var mixed $result */
    $result = tryCatch(
        static function (string $data) use ($writersSchema, $readersSchema, $reader, $io): Right {
            $io->truncate();
            $io->write($data);
            $io->seek(0);

            return new Right($reader->read_data($writersSchema, $readersSchema, avroBinaryDecoder($io)));
        },
        static fn(AvroException $e): Left => new Left(
            Exceptions::forDecode($data, $e),
        ),
        $data,
    );
    Assertion::isInstanceOf($result, Either::class);

    return $result;
}
