<?php

declare(strict_types=1);

namespace FlixTech\AvroSerializer\Test\Objects\SchemaResolvers;

use AvroSchemaParseException;
use FlixTech\AvroSerializer\Objects\SchemaResolvers\CallableResolver;
use FlixTech\AvroSerializer\Test\AbstractFunctionalTestCase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;

use function Widmogrod\Functional\constt;

#[CoversClass(CallableResolver::class)]
class CallableResolverTest extends AbstractFunctionalTestCase
{
    /**
     * @throws AvroSchemaParseException
     */
    public function testItShouldUseCallableForResolvingValueSchemas(): void
    {
        $resolver = new CallableResolver(constt($this->avroSchema));

        $this->assertEquals($resolver->valueSchemaFor('anyData'), $this->avroSchema);
        $this->assertNull($resolver->keySchemaFor('anyData'));
    }

    public function testItShouldRejectSchemasWhichAreNoStrings(): void
    {
        $resolver = new CallableResolver(constt(42));

        $this->expectException(InvalidArgumentException::class);

        $resolver->valueSchemaFor('anyData');
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function testItShouldUseCallableForResolvingKeySchemas(): void
    {
        $resolver = new CallableResolver(constt($this->avroSchema), constt($this->readersSchema));

        $this->assertEquals($resolver->keySchemaFor('anyData'), $this->readersSchema);
    }
}
