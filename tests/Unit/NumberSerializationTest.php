<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Math\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Stringable;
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

    private const string STORED_DECIMAL = "O:26:\"TinyBlocks\\Math\\BigDecimal\":1:{"
        . "s:34:\"\0TinyBlocks\\Math\\BigDecimal\0digits\";O:40:\"TinyBlocks\\Math\\Internal\\Decimals\\Digits\":2:{"
        . "s:5:\"scale\";O:39:\"TinyBlocks\\Math\\Internal\\Decimals\\Scale\":1:{s:5:\"value\";i:2;}"
        . "s:8:\"unscaled\";s:7:\"-123450\";}}";

    private const string STORED_INTEGER = "O:26:\"TinyBlocks\\Math\\BigInteger\":1:{"
        . "s:34:\"\0TinyBlocks\\Math\\BigInteger\0digits\";O:40:\"TinyBlocks\\Math\\Internal\\Decimals\\Digits\":2:{"
        . "s:5:\"scale\";O:39:\"TinyBlocks\\Math\\Internal\\Decimals\\Scale\":1:{s:5:\"value\";i:0;}"
        . "s:8:\"unscaled\";s:20:\"92233720368547758070\";}}";

    private const string STORED_DECIMALS = "O:27:\"TinyBlocks\\Math\\BigDecimals\":1:{"
        . "s:35:\"\0TinyBlocks\\Math\\BigDecimals\0values\";a:2:{"
        . "i:0;O:26:\"TinyBlocks\\Math\\BigDecimal\":1:{"
        . "s:34:\"\0TinyBlocks\\Math\\BigDecimal\0digits\";O:40:\"TinyBlocks\\Math\\Internal\\Decimals\\Digits\":2:{"
        . "s:5:\"scale\";O:39:\"TinyBlocks\\Math\\Internal\\Decimals\\Scale\":1:{s:5:\"value\";i:2;}"
        . "s:8:\"unscaled\";s:4:\"1050\";}}i:1;O:26:\"TinyBlocks\\Math\\BigDecimal\":1:{"
        . "s:34:\"\0TinyBlocks\\Math\\BigDecimal\0digits\";O:40:\"TinyBlocks\\Math\\Internal\\Decimals\\Digits\":2:{"
        . "s:5:\"scale\";O:39:\"TinyBlocks\\Math\\Internal\\Decimals\\Scale\":1:{s:5:\"value\";i:0;}"
        . "s:8:\"unscaled\";s:2:\"-3\";}}}}";

    private const string STORED_FRACTION = "O:27:\"TinyBlocks\\Math\\BigRational\":1:{"
        . "s:37:\"\0TinyBlocks\\Math\\BigRational\0fraction\";"
        . "O:43:\"TinyBlocks\\Math\\Internal\\Fractions\\Fraction\":2:{"
        . "s:9:\"numerator\";s:2:\"-3\";s:11:\"denominator\";s:1:\"4\";}}";

    private const string STORED_PERCENTAGE = "O:26:\"TinyBlocks\\Math\\Percentage\":1:{"
        . "s:35:\"\0TinyBlocks\\Math\\Percentage\0percent\";O:26:\"TinyBlocks\\Math\\BigDecimal\":1:{"
        . "s:34:\"\0TinyBlocks\\Math\\BigDecimal\0digits\";O:40:\"TinyBlocks\\Math\\Internal\\Decimals\\Digits\":2:{"
        . "s:5:\"scale\";O:39:\"TinyBlocks\\Math\\Internal\\Decimals\\Scale\":1:{s:5:\"value\";i:1;}"
        . "s:8:\"unscaled\";s:3:\"125\";}}}";

    private const string STORED_PROPORTION = "O:21:\"TinyBlocks\\Math\\Ratio\":1:{"
        . "s:33:\"\0TinyBlocks\\Math\\Ratio\0proportion\";O:27:\"TinyBlocks\\Math\\BigRational\":1:{"
        . "s:37:\"\0TinyBlocks\\Math\\BigRational\0fraction\";"
        . "O:43:\"TinyBlocks\\Math\\Internal\\Fractions\\Fraction\":2:{"
        . "s:9:\"numerator\";s:2:\"16\";s:11:\"denominator\";s:1:\"9\";}}}";

    #[DataProvider('textDataProvider')]
    public function testCastToStringThenGivesTheCanonicalText(Stringable $number, string $expected): void
    {
        /** @Given a number and its canonical text */

        /** @When it is cast to a string */
        $actual = (string)$number;

        /** @Then no digit, scale, or sign is lost */
        self::assertSame($expected, $actual);
    }

    #[DataProvider('storedDataProvider')]
    public function testSerializeThenAnEarlierVersionReadsTheSameForm(string $payload, object $expected): void
    {
        /** @Given a value and the serialized form that version 5.1.0 of the library gives it */

        /** @When it is serialized */
        $actual = serialize($expected);

        /** @Then the form is the same */
        self::assertSame($payload, $actual);
    }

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

    #[DataProvider('storedDataProvider')]
    public function testUnserializeWhenWrittenByAnEarlierVersionThenTheValueIsRestored(
        string $payload,
        object $expected
    ): void {
        /** @Given the serialized form version 5.1.0 of the library gives a value */

        /** @When it is read back */
        $restored = unserialize($payload);

        /** @Then no digit, scale, or sign is lost */
        self::assertEquals($expected, $restored);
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

    public static function textDataProvider(): array
    {
        return [
            'Ratio'       => ['number' => Ratio::of(antecedent: 16, consequent: 9), 'expected' => '16:9'],
            'BigDecimal'  => ['number' => BigDecimal::of(value: '-10.50'), 'expected' => '-10.50'],
            'BigInteger'  => [
                'number'   => BigInteger::of(value: '92233720368547758070'),
                'expected' => '92233720368547758070'
            ],
            'Percentage'  => ['number' => Percentage::of(value: '12.50'), 'expected' => '12.50%'],
            'BigRational' => ['number' => BigRational::of(value: '-3/4'), 'expected' => '-3/4']
        ];
    }

    public static function storedDataProvider(): array
    {
        return [
            'Ratio'       => [
                'payload'  => self::STORED_PROPORTION,
                'expected' => Ratio::of(antecedent: 16, consequent: 9)
            ],
            'BigDecimal'  => ['payload' => self::STORED_DECIMAL, 'expected' => BigDecimal::of(value: '-1234.50')],
            'BigInteger'  => [
                'payload'  => self::STORED_INTEGER,
                'expected' => BigInteger::of(value: '92233720368547758070')
            ],
            'Percentage'  => ['payload' => self::STORED_PERCENTAGE, 'expected' => Percentage::of(value: '12.5')],
            'BigDecimals' => ['payload' => self::STORED_DECIMALS, 'expected' => BigDecimals::of('10.50', '-3')],
            'BigRational' => ['payload' => self::STORED_FRACTION, 'expected' => BigRational::of(value: '-3/4')]
        ];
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
