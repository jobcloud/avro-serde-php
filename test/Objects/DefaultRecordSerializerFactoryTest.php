<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects;

use AvroSchema;
use FlixTech\AvroSerializer\Objects\DefaultRecordSerializerFactory;
use FlixTech\SchemaRegistryApi\Registry\CacheAdapter;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function FlixTech\AvroSerializer\Common\memoize;

#[CoversClass(DefaultRecordSerializerFactory::class)]
class DefaultRecordSerializerFactoryTest extends TestCase
{
    public function testItShouldProduceADefaultRecordSerializer(): void
    {
        $one = DefaultRecordSerializerFactory::get('http://localhost');
        $two = DefaultRecordSerializerFactory::get('http://localhost');

        $this->assertNotSame($one, $two);
    }

    public function testItShouldRejectAnInvalidSchemaRegistryUrl(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DefaultRecordSerializerFactory::get('not-a-url');
    }

    /**
     * @return array<string, array{int}>
     */
    public static function provideNotFoundErrorCodes(): array
    {
        return [
            'subject not found' => [40401],
            'schema not found' => [40403],
        ];
    }

    #[DataProvider('provideNotFoundErrorCodes')]
    public function testItShouldRegisterMissingSubjectsAndSchemasAtTheGivenRegistry(int $errorCode): void
    {
        $history = [];
        $handler = HandlerStack::create(new MockHandler([
            new Response(404, [], \sprintf('{"error_code":%d,"message":"Not found"}', $errorCode)),
            new Response(200, [], '{"id":7}'),
        ]));
        $handler->push(Middleware::history($history));

        $serializer = DefaultRecordSerializerFactory::get('http://registry.example.com', ['handler' => $handler]);
        $message = $serializer->encodeRecord('test', AvroSchema::parse('"string"'), 'foo');

        $this->assertSame('000000000706666f6f', \bin2hex($message));
        $this->assertSame(
            [
                'http://registry.example.com/subjects/test',
                'http://registry.example.com/subjects/test/versions',
            ],
            \array_map(static fn(array $transaction): string => (string) $transaction['request']->getUri(), $history),
        );
    }

    public function testItShouldUseTheGivenCacheAdapter(): void
    {
        $adapter = $this->createMock(CacheAdapter::class);
        $adapter->expects($this->once())->method('hasSchemaIdForHash')->willReturn(true);
        $adapter->expects($this->once())->method('getIdWithHash')->willReturn(9);

        $serializer = DefaultRecordSerializerFactory::get(
            'http://registry.example.com',
            ['handler' => HandlerStack::create(new MockHandler())],
            $adapter,
        );
        $message = $serializer->encodeRecord('test', AvroSchema::parse('"string"'), 'foo');

        $this->assertSame('000000000906666f6f', \bin2hex($message));
    }

    protected function tearDown(): void
    {
        // Clear memoization between tests
        memoize();
    }
}
