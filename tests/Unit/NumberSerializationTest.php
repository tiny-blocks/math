<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Math\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Math\Models\Quotation;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\BigInteger;
use TinyBlocks\Math\BigRational;
use TinyBlocks\Math\Percentage;
use TinyBlocks\Math\Ratio;

final class NumberSerializationTest extends TestCase
{
    private const array WRITTEN = [
        'price'      => '10.50',
        'share'      => '3/4',
        'discount'   => '12.5%',
        'quantity'   => '92233720368547758070',
        'proportion' => '16:9'
    ];

    public function testToObjectWhenPropertiesAreStringsThenReadsTheNumbersBack(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a quotation read from the string forms */
        $quotation = $mapper->toObject(type: Quotation::class, source: self::WRITTEN);

        /** @When the quotation is written again */
        $actual = $mapper->toArray(source: $quotation);

        /** @Then no digit, scale, or sign is lost */
        self::assertSame(self::WRITTEN, $actual);
    }

    public function testToArrayWhenPropertiesAreNumbersThenWritesTheirStringForms(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a quotation holding one number of each kind */
        $quotation = new Quotation(
            price: BigDecimal::of(value: '10.50'),
            share: BigRational::of(value: '3/4'),
            discount: Percentage::of(value: '12.5'),
            quantity: BigInteger::of(value: '92233720368547758070'),
            proportion: Ratio::of(antecedent: 16, consequent: 9)
        );

        /** @When the quotation is written */
        $actual = $mapper->toArray(source: $quotation);

        /** @Then each number is a string, never its internal structure */
        self::assertSame(self::WRITTEN, $actual);
    }
}
