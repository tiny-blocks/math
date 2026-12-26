<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Math\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Math\Models\Apportionment;
use Test\TinyBlocks\Math\Models\Quotation;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\BigDecimals;
use TinyBlocks\Math\BigInteger;
use TinyBlocks\Math\BigRational;
use TinyBlocks\Math\Exceptions\NumberNotWellFormed;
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

    #[DataProvider('decimalsDataProvider')]
    public function testToObjectWhenDecimalsAreWrittenThenTheyAreReadBack(BigDecimals $weights): void
    {
        /** @Given a strict mapper */
        $mapper = Mapper::create()->rejectingMissingKeys()->rejectingUnknownKeys();

        /** @And an apportionment holding the decimals */
        $apportionment = new Apportionment(name: 'rent', weights: $weights);

        /** @When it is written and read back */
        $rebuilt = $mapper->toObject(type: Apportionment::class, source: $mapper->toArray(source: $apportionment));

        /** @Then every decimal is kept in order */
        self::assertEquals($apportionment, $rebuilt);
    }

    #[DataProvider('decimalsDataProvider')]
    public function testToObjectWhenDecimalsAreWrittenAloneThenTheyAreReadBack(BigDecimals $weights): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And the decimals written as JSON */
        $json = $mapper->toJson(source: $weights);

        /** @When they are read back */
        $rebuilt = $mapper->toObject(type: BigDecimals::class, source: $json);

        /** @Then every decimal is kept in order */
        self::assertEquals($weights, $rebuilt);

        /** @And the JSON is the one of json_encode */
        self::assertSame(json_encode($weights), $json);
    }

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

    public function testToObjectWhenADecimalIsNotANumberThenNumberNotWellFormedIsRaised(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception indicating that the text is not a number is raised */
        $this->expectException(NumberNotWellFormed::class);

        /** @When an apportionment is read with it */
        $mapper->toObject(type: Apportionment::class, source: ['name' => 'rent', 'weights' => ['10.50', 'half']]);
    }

    #[DataProvider('refusedDecimalsDataProvider')]
    public function testToObjectWhenDecimalsAreNotAListOfStringsThenUnmappableSourceIsRaised(mixed $weights): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an unmappable-source exception is raised */
        $this->expectException(UnmappableSource::class);

        /** @When an apportionment is read with them */
        $mapper->toObject(type: Apportionment::class, source: ['name' => 'rent', 'weights' => $weights]);
    }

    public static function decimalsDataProvider(): array
    {
        return [
            'None' => [BigDecimals::from()],
            'One'  => [BigDecimals::of('10.50')],
            'Many' => [BigDecimals::of('10.50', '-3', '0.000')]
        ];
    }

    public static function refusedDecimalsDataProvider(): array
    {
        return [
            'Text'         => ['10.50'],
            'JSON numbers' => [[10.5, 3]],
            'Keyed values' => [['first' => '10.50']]
        ];
    }
}
