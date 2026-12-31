<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Objects\Schema;

class TypeName
{
    public const string RECORD = 'record';
    public const string NULL = 'null';
    public const string BOOLEAN = 'boolean';
    public const string INT = 'int';
    public const string LONG = 'long';
    public const string FLOAT = 'float';
    public const string DOUBLE = 'double';
    public const string BYTES = 'bytes';
    public const string STRING = 'string';
    public const string ARRAY = 'array';
    public const string MAP = 'map';
    public const string ENUM = 'enum';
    public const string FIXED = 'fixed';
    public const string DATE = 'date';
    public const string DURATION = 'duration';
    public const string LOCAL_TIMESTAMP_MICROS = 'local-timestamp-micros';
    public const string LOCAL_TIMESTAMP_MILLIS = 'local-timestamp-millis';
    public const string TIME_MICROS = 'time-micros';
    public const string TIME_MILLIS = 'time-millis';
    public const string TIMESTAMP_MICROS = 'timestamp-micros';
    public const string TIMESTAMP_MILLIS = 'timestamp-millis';
    public const string UUID = 'uuid';
}
