<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Objects\Exceptions;

use AvroSchema;
use Exception;

final class Exceptions
{
    public const int ERROR_ENCODING = 501;
    public const int ERROR_DECODING = 502;

    public static function forEncode(
        mixed $record,
        AvroSchema $schema,
        ?Exception $previous = null,
    ): AvroEncodingException {
        $exportedRecord = \var_export($record, true);

        $message = <<<MESSAGE
            Could not encode record with given Schema.

            Record:
            "{$exportedRecord}"

            Schema:
            "{$schema}"
            MESSAGE;

        return new AvroEncodingException($message, self::ERROR_ENCODING, $previous);
    }

    public static function forDecode(string $binaryMessage, ?Exception $previous = null): AvroDecodingException
    {
        $convertedMessage = \bin2hex($binaryMessage);
        $message = <<<MESSAGE
            Could not decode message.

            Binary Message (as Hex):
            "{$convertedMessage}"
            MESSAGE;

        return new AvroDecodingException($message, self::ERROR_DECODING, $previous);
    }
}
