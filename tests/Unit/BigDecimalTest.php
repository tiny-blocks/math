<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Math\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\BigDecimals;
use TinyBlocks\Math\BigInteger;
use TinyBlocks\Math\BigRational;
use TinyBlocks\Math\Calculators;
use TinyBlocks\Math\Exceptions\DivisionByZero;
use TinyBlocks\Math\Exceptions\ExponentOutOfRange;
use TinyBlocks\Math\Exceptions\InexactConversion;
use TinyBlocks\Math\Exceptions\IntegerOverflow;
use TinyBlocks\Math\Exceptions\NegativeExponent;
use TinyBlocks\Math\Exceptions\NegativeRoot;
use TinyBlocks\Math\Exceptions\NegativeWeight;
use TinyBlocks\Math\Exceptions\NumberNotWellFormed;
use TinyBlocks\Math\Exceptions\PartsOutOfRange;
use TinyBlocks\Math\Exceptions\ScaleOutOfRange;
use TinyBlocks\Math\Number;
use TinyBlocks\Math\RoundingMode;

final class BigDecimalTest extends TestCase
{
    protected function tearDown(): void
    {
        Calculators::reset();
    }

    public function testNegatedThenKeepsTheScale(): void
    {
        /** @Given a decimal with two fractional digits */
        $amount = BigDecimal::of(value: '1.50');

        /** @When it is negated */
        $actual = $amount->negated();

        /** @Then the sign flips, and the scale is untouched */
        self::assertSame('-1.50', $actual->toString());
    }

    public function testAbsoluteThenKeepsTheScale(): void
    {
        /** @Given a negative decimal */
        $amount = BigDecimal::of(value: '-1.50');

        /** @When its magnitude is taken */
        $actual = $amount->absolute();

        /** @Then the sign is gone, and the scale is untouched */
        self::assertSame('1.50', $actual->toString());
    }

    public function testOneThenHoldsOneAtScaleZero(): void
    {
        /** @Given nothing but the factory */

        /** @When one is created */
        $actual = BigDecimal::one();

        /** @Then it holds one with no fractional digits */
        self::assertSame('1', $actual->toString());
    }

    public function testZeroThenHoldsZeroAtScaleZero(): void
    {
        /** @Given nothing but the factory */

        /** @When zero is created */
        $actual = BigDecimal::zero();

        /** @Then it holds zero with no fractional digits */
        self::assertSame('0', $actual->toString());
    }

    #[DataProvider('literalProvider')]
    public function testOfThenReadsTheLiteralAndItsScale(string|int $value, string $expected, int $scale): void
    {
        /** @Given a decimal literal with the value and scale it stands for */

        /** @When a decimal is created from it */
        $actual = BigDecimal::of(value: $value);

        /** @Then both the value and the scale are read exactly */
        self::assertSame($expected, $actual->toString());
        self::assertSame($scale, $actual->scale());
    }

    public function testJsonSerializeThenEmitsAJsonString(): void
    {
        /** @Given a decimal whose trailing zero carries meaning */
        $amount = BigDecimal::of(value: '1.50');

        /** @When it is encoded */
        $actual = json_encode($amount);

        /** @Then it is a JSON string so the trailing zero survives */
        self::assertSame('"1.50"', $actual);

        /** @And toJson gives the text of json_encode */
        self::assertSame(json_encode($amount), $amount->toJson());
    }

    #[DataProvider('splitProvider')]
    public function testSplitThenHandsTheLargerPartsFirst(string $amount, int $parts, array $expected): void
    {
        /** @Given an amount, the number of parts, and the expected parts */

        /** @When the amount is split at scale two */
        $actual = BigDecimal::of(value: $amount)->split(parts: $parts, scale: 2);

        /** @Then the parts match, the larger ones first */
        self::assertSame(
            $expected,
            array_map(static fn(BigDecimal $part): string => $part->toString(), $actual->all())
        );
    }

    #[DataProvider('roundingProvider')]
    public function testToScaleThenAppliesTheRoundingMode(
        string $value,
        int $scale,
        RoundingMode $rounding,
        string $expected
    ): void {
        /** @Given a decimal, a target scale, and a rounding mode */

        /** @When it is taken to that scale */
        $actual = BigDecimal::of(value: $value)->toScale(scale: $scale, rounding: $rounding);

        /** @Then the discarded digits are resolved by the mode */
        self::assertSame($expected, $actual->toString());
    }

    public function testAllocateThenPartsSumBackToTheAmount(): void
    {
        /** @Given an amount that does not divide evenly */
        $amount = BigDecimal::of(value: '100.00');

        /** @And three equal weights */
        $weights = BigDecimals::of('1', '1', '1');

        /** @When the amount is allocated */
        $actual = $amount->allocate(scale: 2, weights: $weights);

        /** @Then the parts sum back to the amount with no unit lost */
        self::assertSame('100.00', $actual->sum()->toString());
    }

    public function testDividedByThenReturnsAnExactFraction(): void
    {
        /** @Given an amount */
        $amount = BigDecimal::of(value: '100.00');

        /** @And a divisor whose quotient repeats forever */
        $divisor = BigDecimal::of(value: '3');

        /** @When it is divided */
        $actual = $amount->dividedBy(divisor: $divisor);

        /** @Then the exact fraction is returned instead of a rounded decimal */
        self::assertSame('100/3', $actual->toString());
    }

    public function testFromStringThenReadsBackTheStringForm(): void
    {
        /** @Given the string form of a decimal */
        $literal = '10.50';

        /** @When a decimal is created from it */
        $actual = BigDecimal::fromString(value: $literal);

        /** @Then the string form is preserved */
        self::assertSame($literal, $actual->toString());
    }

    #[DataProvider('equalityProvider')]
    public function testEqualsAndIsEqualToThenDisagreeOnScale(
        string $value,
        string $other,
        bool $structural,
        bool $arithmetic
    ): void {
        /** @Given two decimal literals with their structural and arithmetic verdicts */

        /** @When both notions of equality are asked */
        $actual = BigDecimal::of(value: $value);

        /** @Then structural equality sees the scale and arithmetic equality does not */
        self::assertSame($structural, $actual->equals(other: BigDecimal::of(value: $other)));
        self::assertSame($arithmetic, $actual->isEqualTo(other: BigDecimal::of(value: $other)));
    }

    public function testToBigRationalThenReducesToLowestTerms(): void
    {
        /** @Given a decimal */
        $amount = BigDecimal::of(value: '0.75');

        /** @When it is converted to a fraction */
        $actual = $amount->toBigRational();

        /** @Then the fraction is in lowest terms */
        self::assertSame('3/4', $actual->toString());
    }

    public function testUnscaledValueThenDropsTheDecimalPoint(): void
    {
        /** @Given a decimal with two fractional digits */
        $amount = BigDecimal::of(value: '19.99');

        /** @When its unscaled digits are taken */
        $actual = $amount->unscaledValue();

        /** @Then the decimal point is gone */
        self::assertSame('1999', $actual->toString());
    }

    #[DataProvider('shortestRoundTripProvider')]
    public function testFromFloatThenReadsTheShortestRoundTrip(float $value, string $expected): void
    {
        /** @Given a float and the shortest decimal that casts back to it */

        /** @When a decimal is created from it */
        $actual = BigDecimal::fromFloat(value: $value);

        /** @Then the shortest decimal that round-trips is used */
        self::assertSame($expected, $actual->toString());
    }

    public function testDividedByWhenScalesDifferThenStaysExact(): void
    {
        /** @Given an amount with two fractional digits */
        $amount = BigDecimal::of(value: '-0.75');

        /** @When it is divided by a value with a single fractional digit */
        $actual = $amount->dividedBy(divisor: BigDecimal::of(value: '1.5'));

        /** @Then the exact fraction ignores both scales */
        self::assertSame('-1/2', $actual->toString());
    }

    #[DataProvider('squareRootProvider')]
    public function testSquareRootThenRoundsAtTheRequestedScale(
        string $value,
        int $scale,
        RoundingMode $rounding,
        string $expected
    ): void {
        /** @Given a radicand, a target scale, and a rounding mode */

        /** @When its square root is taken */
        $actual = BigDecimal::of(value: $value)->squareRoot(scale: $scale, rounding: $rounding);

        /** @Then the root is correct at that scale */
        self::assertSame($expected, $actual->toString());
    }

    #[DataProvider('dividedToScaleProvider')]
    public function testDividedToScaleThenRoundsTheExactQuotient(
        string $dividend,
        string $divisor,
        int $scale,
        RoundingMode $rounding,
        string $expected
    ): void {
        /** @Given a dividend, a divisor, a scale, and a rounding mode */
        $amount = BigDecimal::of(value: $dividend);

        /** @When the dividend is divided at that scale */
        $actual = $amount->dividedToScale(
            scale: $scale,
            divisor: BigDecimal::of(value: $divisor),
            rounding: $rounding
        );

        /** @Then the quotient is rounded once, at the requested scale */
        self::assertSame($expected, $actual->toString());
    }

    public function testHashCodeWhenScalesDifferThenHashesDiffer(): void
    {
        /** @Given a decimal at scale one */
        $amount = BigDecimal::of(value: '1.0');

        /** @And the same value at scale two */
        $other = BigDecimal::of(value: '1.00');

        /** @When both hashes are taken */
        $actual = $amount->hashCode();

        /** @Then they differ, because the hash agrees with structural equality */
        self::assertNotSame($other->hashCode(), $actual);
    }

    public function testOfUnscaledValueThenPlacesTheDecimalPoint(): void
    {
        /** @Given unscaled digits */
        $unscaled = BigInteger::of(value: 1999);

        /** @When a decimal is built at scale two */
        $actual = BigDecimal::ofUnscaledValue(scale: 2, unscaled: $unscaled);

        /** @Then the point sits two digits from the right */
        self::assertSame('19.99', $actual->toString());
    }

    #[DataProvider('powerProvider')]
    public function testPowerThenMultipliesTheScaleByTheExponent(string $value, int $exponent, string $expected): void
    {
        /** @Given a decimal, an exponent, and the expected exact power */

        /** @When it is raised to that power */
        $actual = BigDecimal::of(value: $value)->power(exponent: $exponent);

        /** @Then the result is exact, and its scale is the scale times the exponent */
        self::assertSame($expected, $actual->toString());
    }

    #[DataProvider('arithmeticProvider')]
    public function testArithmeticThenPropagatesScaleAsDocumented(
        string $left,
        string $right,
        string $sum,
        string $difference,
        string $product
    ): void {
        /** @Given two decimal literals and the expected exact results */

        /** @When the three exact operations run */
        $actual = BigDecimal::of(value: $left);

        /** @Then addition and subtraction keep the larger scale and multiplication sums them */
        self::assertSame($sum, $actual->plus(addend: BigDecimal::of(value: $right))->toString());
        self::assertSame($difference, $actual->minus(subtrahend: BigDecimal::of(value: $right))->toString());
        self::assertSame($product, $actual->multipliedBy(multiplier: BigDecimal::of(value: $right))->toString());
    }

    #[DataProvider('outOfRangePartsProvider')]
    public function testSplitWhenThereIsNoPartThenPartsOutOfRange(int $parts, string $message): void
    {
        /** @Given a decimal */
        $amount = BigDecimal::of(value: '100.00');

        /** @Then a failure naming the rejected number of parts is raised */
        $this->expectException(PartsOutOfRange::class);
        $this->expectExceptionMessage($message);

        /** @When it is split into fewer than one part */
        $amount->split(parts: $parts, scale: 2);
    }

    public function testAllocateWhenAWeightIsZeroThenThatPartIsZero(): void
    {
        /** @Given an amount */
        $amount = BigDecimal::of(value: '10.00');

        /** @And a weight of zero beside a positive one */
        $weights = BigDecimals::of('1', '0');

        /** @When the amount is allocated */
        $actual = $amount->allocate(scale: 2, weights: $weights);

        /** @Then the zero weight receives nothing */
        self::assertSame(
            ['10.00', '0.00'],
            array_map(static fn(BigDecimal $part): string => $part->toString(), $actual->all())
        );
    }

    public function testToScaleWhenZeroTakesManyDigitsThenStaysZero(): void
    {
        /** @Given a decimal holding zero */
        $zero = BigDecimal::zero();

        /** @When it is taken to a scale with more digits than a native integer holds */
        $actual = $zero->toScale(scale: 25, rounding: RoundingMode::HalfEven);

        /** @Then it is still zero */
        self::assertTrue($actual->isZero());

        /** @And it carries every digit of the scale */
        self::assertSame('0.0000000000000000000000000', $actual->toString());
    }

    public function testDividedByWhenDivisorIsZeroThenDivisionByZero(): void
    {
        /** @Given a decimal */
        $amount = BigDecimal::of(value: '1.00');

        /** @Then a failure naming the dividend is raised */
        $this->expectException(DivisionByZero::class);
        $this->expectExceptionMessage('Cannot divide <1.00> by zero.');

        /** @When it is divided by zero */
        $amount->dividedBy(divisor: BigDecimal::zero());
    }

    public function testSquareRootWhenValueIsNegativeThenNegativeRoot(): void
    {
        /** @Given a negative decimal */
        $amount = BigDecimal::of(value: '-1.00');

        /** @Then a failure naming the decimal, not its unscaled digits, is raised */
        $this->expectException(NegativeRoot::class);
        $this->expectExceptionMessage('Cannot take the square root of the negative value <-1.00>.');

        /** @When its square root is taken */
        $amount->squareRoot(scale: 2, rounding: RoundingMode::HalfEven);
    }

    public function testToScaleWhenScaleIsNegativeThenScaleOutOfRange(): void
    {
        /** @Given a decimal */
        $amount = BigDecimal::of(value: '1.00');

        /** @Then a failure describing the scale bounds is raised */
        $this->expectException(ScaleOutOfRange::class);
        $this->expectExceptionMessage('Scale must be between 0 and 10000, got <-1>.');

        /** @When it is taken to a negative scale */
        $amount->toScale(scale: -1, rounding: RoundingMode::Down);
    }

    public function testAllocateWhenWeightsSumToZeroThenDivisionByZero(): void
    {
        /** @Given an amount */
        $amount = BigDecimal::of(value: '10.00');

        /** @And weights that all hold zero */
        $weights = BigDecimals::of('0', '0');

        /** @Then a failure describing the empty total is raised */
        $this->expectException(DivisionByZero::class);
        $this->expectExceptionMessage('Allocation weights must not sum to zero.');

        /** @When the amount is allocated */
        $amount->allocate(scale: 2, weights: $weights);
    }

    public function testPowerWhenScaleWouldOverflowThenScaleOutOfRange(): void
    {
        /** @Given a decimal carrying two fractional digits */
        $amount = BigDecimal::of(value: '1.50');

        /** @Then a failure naming the scale the power would need is raised */
        $this->expectException(ScaleOutOfRange::class);
        $this->expectExceptionMessage('Scale must be between 0 and 10000, got <4294967294>.');

        /** @When it is raised to a power whose scale exceeds the supported range */
        $amount->power(exponent: 2147483647);
    }

    #[DataProvider('exactScaleProvider')]
    public function testToScaleExactWhenNoDigitIsLostThenKeepsTheValue(
        string $value,
        int $scale,
        string $expected
    ): void {
        /** @Given a decimal and a scale that holds every digit of it */

        /** @When it is taken to that scale without rounding */
        $actual = BigDecimal::of(value: $value)->toScaleExact(scale: $scale);

        /** @Then the value is the same, written at that scale */
        self::assertSame($expected, $actual->toString());
    }

    public function testAllocateWhenAWeightIsNegativeThenNegativeWeight(): void
    {
        /** @Given an amount */
        $amount = BigDecimal::of(value: '10.00');

        /** @And a negative weight */
        $weights = BigDecimals::of('-1', '1');

        /** @Then a failure naming the rejected weight is raised */
        $this->expectException(NegativeWeight::class);
        $this->expectExceptionMessage('Allocation weights must not be negative, got <-1>.');

        /** @When the amount is allocated */
        $amount->allocate(scale: 2, weights: $weights);
    }

    #[DataProvider('malformedLiteralProvider')]
    public function testOfWhenLiteralIsMalformedThenNumberNotWellFormed(string $value): void
    {
        /** @Given a literal that is not a number */

        /** @Then a failure describing the malformed literal is raised */
        $this->expectException(NumberNotWellFormed::class);

        /** @When a decimal is created from it */
        BigDecimal::of(value: $value);
    }

    public function testPowerWhenExponentIsNegativeThenNegativeExponent(): void
    {
        /** @Given a decimal */
        $amount = BigDecimal::of(value: '1.5');

        /** @Then a failure describing the negative exponent is raised */
        $this->expectException(NegativeExponent::class);

        /** @When it is raised to a negative power */
        $amount->power(exponent: -1);
    }

    #[DataProvider('wholeProvider')]
    public function testToBigIntegerWhenFractionalPartIsZeroThenDropsIt(string $value, string $expected): void
    {
        /** @Given a decimal whose fractional digits are all zero */

        /** @When it is converted to an integer */
        $actual = BigDecimal::of(value: $value)->toBigInteger();

        /** @Then only the digits before the decimal point stay */
        self::assertSame($expected, $actual->toString());
    }

    #[DataProvider('allocationProvider')]
    public function testAllocateThenHandsLeftoversToTheLargestRemainders(
        string $amount,
        BigDecimals $weights,
        array $expected
    ): void {
        /** @Given an amount, its weights, and the expected parts */

        /** @When the amount is allocated at scale two */
        $actual = BigDecimal::of(value: $amount);

        /** @Then the parts match, in the order of the weights */
        self::assertSame(
            $expected,
            array_map(
                static fn(BigDecimal $part): string => $part->toString(),
                $actual->allocate(scale: 2, weights: $weights)->all()
            )
        );
    }

    #[DataProvider('crossTypeProvider')]
    public function testCompareToWhenTheOtherIsAnotherTypeThenStaysExact(
        string $value,
        Number $other,
        int $expected
    ): void {
        /** @Given a decimal and a number of another type with the expected comparison */

        /** @When they are compared */
        $actual = BigDecimal::of(value: $value)->compareTo(other: $other);

        /** @Then the comparison crosses the type boundary */
        self::assertSame($expected, $actual);
    }

    public function testDividedToScaleWhenDivisorIsZeroThenDivisionByZero(): void
    {
        /** @Given a decimal */
        $amount = BigDecimal::of(value: '19.90');

        /** @Then a failure naming the dividend is raised */
        $this->expectException(DivisionByZero::class);
        $this->expectExceptionMessage('Cannot divide <19.90> by zero.');

        /** @When it is divided by zero */
        $amount->dividedToScale(scale: 2, divisor: BigDecimal::zero(), rounding: RoundingMode::HalfEven);
    }

    #[DataProvider('partsProvider')]
    public function testIntegralAndFractionalPartsThenReconstructTheValue(
        string $value,
        string $integral,
        string $fractional
    ): void {
        /** @Given a decimal literal with its expected parts */

        /** @When both parts are taken */
        $actual = BigDecimal::of(value: $value);

        /** @Then each part matches and the integral part truncates toward zero */
        self::assertSame($integral, $actual->integralPart()->toString());
        self::assertSame($fractional, $actual->fractionalPart()->toString());
    }

    #[DataProvider('trailingZeroProvider')]
    public function testWithoutTrailingZerosThenReducesToTheSmallestScale(string $value, string $expected): void
    {
        /** @Given a decimal literal and its smallest representation */

        /** @When trailing zeros are dropped */
        $actual = BigDecimal::of(value: $value)->withoutTrailingZeros();

        /** @Then the value is unchanged, and the scale is minimal */
        self::assertSame($expected, $actual->toString());
    }

    public function testFromFloatWhenValueIsSubnormalThenKeepsASingleDigit(): void
    {
        /** @Given the smallest positive float */
        $value = 5.0e-324;

        /** @When a decimal is created from it */
        $actual = BigDecimal::fromFloat(value: $value);

        /** @Then the only significant digit is the last one */
        self::assertSame(324, $actual->scale());
        self::assertSame('5', $actual->unscaledValue()->toString());
    }

    public function testFractionalPartWhenValueIsNegativeThenCarriesTheSign(): void
    {
        /** @Given a negative decimal */
        $amount = BigDecimal::of(value: '-19.99');

        /** @When its fractional part is taken */
        $actual = $amount->fractionalPart();

        /** @Then the sign follows the value */
        self::assertSame('-0.99', $actual->toString());
    }

    public function testFromFloatWhenValueIsInfiniteThenNumberNotWellFormed(): void
    {
        /** @Given an infinite float */
        $value = INF;

        /** @Then a failure describing the malformed literal is raised */
        $this->expectException(NumberNotWellFormed::class);

        /** @When a decimal is created from it */
        BigDecimal::fromFloat(value: $value);
    }

    public function testToScaleWhenScaleIsTheSameThenReturnsTheSameInstance(): void
    {
        /** @Given a decimal with two fractional digits */
        $amount = BigDecimal::of(value: '19.90');

        /** @When it is taken to the scale it already has */
        $actual = $amount->toScale(scale: 2, rounding: RoundingMode::HalfEven);

        /** @Then the same instance is returned */
        self::assertSame($amount, $actual);
    }

    #[DataProvider('digitsProvider')]
    #[RequiresPhpExtension('bcmath')]
    public function testCompareToWhenTheOtherHoldsDigitsThenOnlyComparesOnce(Number $other): void
    {
        /** @Given a backend that records what it is asked for */
        $calculator = new CountingCalculatorMock();

        /** @And that backend registered for the process */
        Calculators::register(calculator: $calculator);

        /** @When a decimal beyond the native range is compared with a number that is not a fraction */
        BigDecimal::of(value: '12345678901234567890.56')->compareTo(other: $other);

        /** @Then a single operation is enough */
        self::assertSame(1, $calculator->operations());
    }

    public function testDividedToScaleWhenScaleIsNegativeThenScaleOutOfRange(): void
    {
        /** @Given a decimal */
        $amount = BigDecimal::of(value: '19.90');

        /** @Then a failure describing the supported range is raised */
        $this->expectException(ScaleOutOfRange::class);

        /** @When it is divided at a negative scale */
        $amount->dividedToScale(scale: -1, divisor: BigDecimal::of(value: 3), rounding: RoundingMode::HalfEven);
    }

    public function testFromFloatWhenValueIsNotFiniteThenNumberNotWellFormed(): void
    {
        /** @Given a float that is not a number */
        $value = NAN;

        /** @Then a failure describing the malformed literal is raised */
        $this->expectException(NumberNotWellFormed::class);

        /** @When a decimal is created from it */
        BigDecimal::fromFloat(value: $value);
    }

    public function testFromFloatWhenValueIsAnAmountInCentsThenKeepsItsDigits(): void
    {
        /** @Given every amount from one cent to one hundred, written with its own digits */
        $literals = array_map(
            static fn(int $cents): string => BigDecimal::ofUnscaledValue(
                scale: 2,
                unscaled: BigInteger::of(value: $cents)
            )->withoutTrailingZeros()->toString(),
            range(1, 10000)
        );

        /** @When each of them is read back from its float */
        $actual = array_map(
            static fn(string $literal): string => BigDecimal::fromFloat(value: (float)$literal)->toString(),
            $literals
        );

        /** @Then no amount gains a digit */
        self::assertSame($literals, $actual);
    }

    public function testFromFloatWhenAdditionLostPrecisionThenTheLossIsVisible(): void
    {
        /** @Given the classic float addition that is not exact */
        $value = (0.1 + 0.2);

        /** @When a decimal is created from it */
        $actual = BigDecimal::fromFloat(value: $value);

        /** @Then the library shows the loss rather than hiding it */
        self::assertSame('0.30000000000000004', $actual->toString());
    }

    public function testSplitWhenAmountDoesNotFitTheScaleThenInexactConversion(): void
    {
        /** @Given an amount with more digits than the scale of the parts */
        $amount = BigDecimal::of(value: '10.005');

        /** @Then a failure describing the discarded digits is raised */
        $this->expectException(InexactConversion::class);

        /** @When the amount is split */
        $amount->split(parts: 3, scale: 2);
    }

    public function testToScaleExactWhenDigitsWouldBeLostThenInexactConversion(): void
    {
        /** @Given a decimal with three fractional digits */
        $amount = BigDecimal::of(value: '1.234');

        /** @Then a failure describing the discarded digits is raised */
        $this->expectException(InexactConversion::class);
        $this->expectExceptionMessage('Value <1.234> cannot be represented at scale <2> without discarding digits.');

        /** @When it is taken to scale two without rounding */
        $amount->toScaleExact(scale: 2);
    }

    public function testAllocateWhenAmountIsNegativeThenPartsSumBackToTheAmount(): void
    {
        /** @Given a negative amount that does not divide evenly */
        $amount = BigDecimal::of(value: '-100.00');

        /** @And three equal weights */
        $weights = BigDecimals::of('1', '1', '1');

        /** @When the amount is allocated */
        $actual = $amount->allocate(scale: 2, weights: $weights);

        /** @Then the parts still sum back to the amount */
        self::assertSame('-100.00', $actual->sum()->toString());
    }

    public function testOfWhenExponentIsPaddedWithZerosThenTheLiteralIsAccepted(): void
    {
        /** @Given a notation with a small exponent */
        $template = '5e%s';

        /** @And a literal in that notation whose exponent carries hundreds of leading zeros */
        $value = sprintf($template, str_pad('2', 400, '0', STR_PAD_LEFT));

        /** @When a decimal is created from it */
        $actual = BigDecimal::of(value: $value);

        /** @Then the zeros do not count */
        self::assertSame('500', $actual->toString());
    }

    public function testToFloatWhenValueExceedsTheFloatRangeThenIntegerOverflow(): void
    {
        /** @Given a decimal beyond the largest representable float */
        $amount = BigDecimal::of(value: '1e400');

        /** @Then a failure describing the overflow is raised */
        $this->expectException(IntegerOverflow::class);

        /** @When it is converted to a float */
        $amount->toFloat();
    }

    public function testFromFloatWhenValueIsExtremeThenItCastsBackToTheSameFloat(): void
    {
        /** @Given the smallest and the largest floats, with both signs */
        $floats = [PHP_FLOAT_MIN, PHP_FLOAT_MAX, -PHP_FLOAT_MAX, 5.0e-324, -5.0e-324];

        /** @When each of them is read and cast back */
        $actual = array_map(
            static fn(float $value): float => BigDecimal::fromFloat(value: $value)->toFloat(),
            $floats
        );

        /** @Then no float changes */
        self::assertSame($floats, $actual);
    }

    public function testOfWhenExponentIsAtTheNegativeLimitThenTheScaleIsAccepted(): void
    {
        /** @Given a literal carrying the smallest exponent the library expands */
        $value = '1e-10000';

        /** @When a decimal is created from it */
        $actual = BigDecimal::of(value: $value)->scale();

        /** @Then it is accepted and the exponent became the scale */
        self::assertSame(10000, $actual);
    }

    public function testAllocateWhenAmountDoesNotFitTheScaleThenInexactConversion(): void
    {
        /** @Given an amount with more digits than the allocation scale */
        $amount = BigDecimal::of(value: '10.005');

        /** @And a single weight */
        $weights = BigDecimals::of('1');

        /** @Then a failure describing the discarded digits is raised */
        $this->expectException(InexactConversion::class);

        /** @When the amount is allocated */
        $amount->allocate(scale: 2, weights: $weights);
    }

    public function testOfWhenExponentIsAtTheSupportedLimitThenTheLiteralIsAccepted(): void
    {
        /** @Given a literal carrying the largest exponent the library expands */
        $value = '1e10000';

        /** @When a decimal is created from it */
        $actual = BigDecimal::of(value: $value);

        /** @Then it is accepted and carries every digit */
        self::assertSame(10001, strlen($actual->toString()));
    }

    #[DataProvider('unrepresentableExponentProvider')]
    public function testOfWhenExponentIsBeyondTheNativeFloatThenNumberNotWellFormed(string $value): void
    {
        /** @Given a literal whose exponent no native number holds */

        /** @Then a failure describing the malformed literal is raised */
        $this->expectException(NumberNotWellFormed::class);

        /** @When a decimal is created from it */
        BigDecimal::of(value: $value);
    }

    public function testToBigIntegerWhenFractionalPartIsNotZeroThenInexactConversion(): void
    {
        /** @Given a decimal with a non-zero fractional part */
        $amount = BigDecimal::of(value: '1.5');

        /** @Then a failure describing the lost fractional part is raised */
        $this->expectException(InexactConversion::class);

        /** @When it is converted to an integer */
        $amount->toBigInteger();
    }

    public function testOfUnscaledValueWhenScaleIsTheLargestSupportedThenItIsAccepted(): void
    {
        /** @Given the largest scale the library supports */
        $scale = 10000;

        /** @When a decimal is built at that scale */
        $actual = BigDecimal::ofUnscaledValue(scale: $scale, unscaled: BigInteger::one())->scale();

        /** @Then the boundary itself is accepted */
        self::assertSame($scale, $actual);
    }

    #[DataProvider('canonicalRoundingProvider')]
    public function testToScaleWhenTheBackendRefusesLeadingZerosThenTheAmountIsRounded(
        string $value,
        RoundingMode $rounding,
        string $expected
    ): void {
        /** @Given a backend that refuses an operand with a leading zero or a signed zero */
        Calculators::register(calculator: new CanonicalCalculatorMock());

        /** @When a decimal is taken to scale two */
        $actual = BigDecimal::of(value: $value)->toScale(scale: 2, rounding: $rounding);

        /** @Then the amount is rounded by the mode */
        self::assertSame($expected, $actual->toString());
    }

    public function testPowerWhenExponentExceedsTheMagnitudeCeilingThenExponentOutOfRange(): void
    {
        /** @Given a decimal carrying a fractional digit */
        $amount = BigDecimal::of(value: '1.5');

        /** @Then a failure naming the rejected exponent is raised */
        $this->expectException(ExponentOutOfRange::class);
        $this->expectExceptionMessage('Exponent magnitude must not exceed 2147483647, got <2147483648>.');

        /** @When it is raised to an exponent beyond the supported magnitude */
        $amount->power(exponent: 2147483648);
    }

    public function testDividedToScaleWhenTheScalesSumBeyondTheLimitThenTheQuotientIsExact(): void
    {
        /** @Given a divisor whose scale and the requested scale sum beyond the supported range */
        $divisor = BigDecimal::of(value: '1e-6000');

        /** @When one is divided by it */
        $actual = BigDecimal::one()->dividedToScale(scale: 6000, divisor: $divisor, rounding: RoundingMode::HalfEven);

        /** @Then the quotient is ten raised to the scale of the divisor */
        self::assertTrue($actual->isEqualTo(other: BigDecimal::of(value: '1e6000')));
    }

    public function testPowerWhenExponentWouldOverflowTheScaleProductThenExponentOutOfRange(): void
    {
        /** @Given a decimal carrying two fractional digits */
        $amount = BigDecimal::of(value: '1.50');

        /** @Then a failure naming the rejected exponent is raised */
        $this->expectException(ExponentOutOfRange::class);
        $this->expectExceptionMessage('Exponent magnitude must not exceed 2147483647, got <9223372036854775807>.');

        /** @When it is raised to an exponent whose product with the scale would overflow */
        $amount->power(exponent: PHP_INT_MAX);
    }

    public static function partsProvider(): array
    {
        return [
            'Positive'     => ['value' => '19.99', 'integral' => '19', 'fractional' => '0.99'],
            'Negative'     => ['value' => '-19.99', 'integral' => '-19', 'fractional' => '-0.99'],
            'No fraction'  => ['value' => '19', 'integral' => '19', 'fractional' => '0'],
            'Below one'    => ['value' => '0.99', 'integral' => '0', 'fractional' => '0.99']
        ];
    }

    public static function powerProvider(): array
    {
        return [
            'Zero exponent' => ['value' => '1.5', 'exponent' => 0, 'expected' => '1'],
            'Identity'      => ['value' => '1.50', 'exponent' => 1, 'expected' => '1.50'],
            'Cube'          => ['value' => '1.5', 'exponent' => 3, 'expected' => '3.375'],
            'Negative base' => ['value' => '-1.5', 'exponent' => 2, 'expected' => '2.25']
        ];
    }

    public static function splitProvider(): array
    {
        return [
            'One part'            => ['amount' => '10.01', 'parts' => 1, 'expected' => ['10.01']],
            'Zero amount'         => ['amount' => '0.00', 'parts' => 2, 'expected' => ['0.00', '0.00']],
            'Exact split'         => ['amount' => '10.00', 'parts' => 2, 'expected' => ['5.00', '5.00']],
            'Smaller scale'       => ['amount' => '10', 'parts' => 4, 'expected' => ['2.50', '2.50', '2.50', '2.50']],
            'One unit over'       => ['amount' => '100.00', 'parts' => 3, 'expected' => ['33.34', '33.33', '33.33']],
            'Two units over'      => ['amount' => '0.05', 'parts' => 3, 'expected' => ['0.02', '0.02', '0.01']],
            'Negative amount'     => ['amount' => '-10.00', 'parts' => 3, 'expected' => ['-3.33', '-3.33', '-3.34']],
            'Fewer units'         => [
                'amount'   => '0.10',
                'parts'    => 12,
                'expected' => [
                    '0.01', '0.01', '0.01', '0.01', '0.01', '0.01', '0.01', '0.01', '0.01', '0.01', '0.00', '0.00'
                ]
            ]
        ];
    }

    public static function wholeProvider(): array
    {
        return [
            'Zero'     => ['value' => '0.00', 'expected' => '0'],
            'Integer'  => ['value' => '-12', 'expected' => '-12'],
            'Negative' => ['value' => '-120.0', 'expected' => '-120'],
            'Positive' => ['value' => '1234.00', 'expected' => '1234']
        ];
    }

    public static function digitsProvider(): array
    {
        return [
            'Decimal' => ['other' => BigDecimal::of(value: '1234.5')],
            'Integer' => ['other' => BigInteger::of(value: 1234)]
        ];
    }

    public static function literalProvider(): array
    {
        return [
            'Native integer'      => ['value' => 42, 'expected' => '42', 'scale' => 0],
            'Trailing zero kept'  => ['value' => '1.50', 'expected' => '1.50', 'scale' => 2],
            'Leading point'       => ['value' => '.5', 'expected' => '0.5', 'scale' => 1],
            'Leading plus'        => ['value' => '+5', 'expected' => '5', 'scale' => 0],
            'Leading zeros'       => ['value' => '007.500', 'expected' => '7.500', 'scale' => 3],
            'Negative zero'       => ['value' => '-0', 'expected' => '0', 'scale' => 0],
            'Zero with scale'     => ['value' => '0.000', 'expected' => '0.000', 'scale' => 3],
            'Positive exponent'   => ['value' => '1e3', 'expected' => '1000', 'scale' => 0],
            'Negative exponent'   => ['value' => '1.5E-3', 'expected' => '0.0015', 'scale' => 4],
            'Trailing point'      => ['value' => '5.', 'expected' => '5', 'scale' => 0]
        ];
    }

    public static function equalityProvider(): array
    {
        return [
            'Same scale'              => [
                'value'      => '1.0',
                'other'      => '1.0',
                'structural' => true,
                'arithmetic' => true
            ],
            'Different scale'         => [
                'value'      => '1.0',
                'other'      => '1.00',
                'structural' => false,
                'arithmetic' => true
            ],
            'Different value'         => [
                'value'      => '1.0',
                'other'      => '2.0',
                'structural' => false,
                'arithmetic' => false
            ],
            'Past the float mantissa' => [
                'value'      => '0.10000000000000000001',
                'other'      => '0.10000000000000000002',
                'structural' => false,
                'arithmetic' => false
            ]
        ];
    }

    public static function roundingProvider(): array
    {
        return [
            'Truncating up'    => [
                'value'    => '1.23456',
                'scale'    => 2,
                'rounding' => RoundingMode::HalfEven,
                'expected' => '1.23'
            ],
            'Half away'        => [
                'value'    => '0.995',
                'scale'    => 2,
                'rounding' => RoundingMode::HalfUp,
                'expected' => '1.00'
            ],
            'Half toward'      => [
                'value'    => '0.995',
                'scale'    => 2,
                'rounding' => RoundingMode::HalfDown,
                'expected' => '0.99'
            ],
            'Widening'         => [
                'value'    => '1.2',
                'scale'    => 4,
                'rounding' => RoundingMode::Down,
                'expected' => '1.2000'
            ],
            'Nothing to lose'  => [
                'value'    => '1.00',
                'scale'    => 0,
                'rounding' => RoundingMode::Up,
                'expected' => '1'
            ],
            'Everything lost'  => [
                'value'    => '0.5',
                'scale'    => 0,
                'rounding' => RoundingMode::HalfUp,
                'expected' => '1'
            ],
            'Discarded wider than the digits' => [
                'value'    => '0.0045',
                'scale'    => 0,
                'rounding' => RoundingMode::HalfUp,
                'expected' => '0'
            ],
            'Everything lost negative' => [
                'value'    => '-0.5',
                'scale'    => 0,
                'rounding' => RoundingMode::HalfUp,
                'expected' => '-1'
            ],
            'Beyond the float' => [
                'value'    => '12345678901234567890.5',
                'scale'    => 0,
                'rounding' => RoundingMode::HalfEven,
                'expected' => '12345678901234567890'
            ],
            'Exact already'    => [
                'value'    => '1.25',
                'scale'    => 2,
                'rounding' => RoundingMode::Up,
                'expected' => '1.25'
            ],
            'Toward zero'      => [
                'value'    => '-0.4',
                'scale'    => 0,
                'rounding' => RoundingMode::Down,
                'expected' => '0'
            ],
            'Above half'       => [
                'value'    => '1.226',
                'scale'    => 2,
                'rounding' => RoundingMode::HalfEven,
                'expected' => '1.23'
            ],
            'Below half'       => [
                'value'    => '1.234',
                'scale'    => 2,
                'rounding' => RoundingMode::HalfEven,
                'expected' => '1.23'
            ],
            'Tie keeps zero'   => [
                'value'    => '0.5',
                'scale'    => 0,
                'rounding' => RoundingMode::HalfEven,
                'expected' => '0'
            ],
            'Tie leaves zero'  => [
                'value'    => '-0.50',
                'scale'    => 0,
                'rounding' => RoundingMode::HalfOdd,
                'expected' => '-1'
            ]
        ];
    }

    public static function crossTypeProvider(): array
    {
        return [
            'Equal to a fraction'     => ['value' => '1.50', 'other' => BigRational::of(value: '3/2'), 'expected' => 0],
            'Below a fraction'        => ['value' => '0.2', 'other' => BigRational::of(value: '1/3'), 'expected' => -1],
            'Greater than an integer' => ['value' => '2.01', 'other' => BigInteger::of(value: 2), 'expected' => 1],
            'Equal to an integer'     => ['value' => '2.00', 'other' => BigInteger::of(value: 2), 'expected' => 0],
            'Less than an integer'    => ['value' => '1.50', 'other' => BigInteger::of(value: 2), 'expected' => -1],
            'Greater than a fraction' => ['value' => '1.50', 'other' => BigRational::of(value: '1/3'), 'expected' => 1]
        ];
    }

    public static function allocationProvider(): array
    {
        return [
            'Three equal parts'   => [
                'amount'   => '100.00',
                'weights'  => BigDecimals::of('1', '1', '1'),
                'expected' => ['33.34', '33.33', '33.33']
            ],
            'Uneven weights'      => [
                'amount'   => '0.05',
                'weights'  => BigDecimals::of('3', '7'),
                'expected' => ['0.02', '0.03']
            ],
            'Fractional weights'  => [
                'amount'   => '10.00',
                'weights'  => BigDecimals::of('1.5', '2.5'),
                'expected' => ['3.75', '6.25']
            ],
            'Mixed weight scales' => [
                'amount'   => '3.00',
                'weights'  => BigDecimals::of('0.5', '1'),
                'expected' => ['1.00', '2.00']
            ],
            'Negative amount'     => [
                'amount'   => '-100.00',
                'weights'  => BigDecimals::of('1', '1', '1'),
                'expected' => ['-33.33', '-33.33', '-33.34']
            ],
            'Single weight'       => [
                'amount'   => '100.00',
                'weights'  => BigDecimals::of('1'),
                'expected' => ['100.00']
            ],
            'Exact split'         => [
                'amount'   => '100.00',
                'weights'  => BigDecimals::of('1', '1'),
                'expected' => ['50.00', '50.00']
            ],
            'Remainder ordering'  => [
                'amount'   => '0.10',
                'weights'  => BigDecimals::of('1', '2'),
                'expected' => ['0.03', '0.07']
            ],
            'Remainder lengths'   => [
                'amount'   => '0.01',
                'weights'  => BigDecimals::of('9', '89', '2'),
                'expected' => ['0.00', '0.01', '0.00']
            ],
            'Leftovers on ties'   => [
                'amount'   => '0.03',
                'weights'  => BigDecimals::of('1', '1', '1', '1', '1'),
                'expected' => ['0.01', '0.01', '0.01', '0.00', '0.00']
            ],
            'Long remainders'     => [
                'amount'   => '0.01',
                'weights'  => BigDecimals::of('99999999999999999999999', '100000000000000000000000'),
                'expected' => ['0.00', '0.01']
            ]
        ];
    }

    public static function arithmeticProvider(): array
    {
        return [
            'Different scales' => [
                'left'       => '1.50',
                'right'      => '2.250',
                'sum'        => '3.750',
                'difference' => '-0.750',
                'product'    => '3.37500'
            ],
            'Same scale'       => [
                'left'       => '19.99',
                'right'      => '5.10',
                'sum'        => '25.09',
                'difference' => '14.89',
                'product'    => '101.9490'
            ],
            'Negative'         => [
                'left'       => '-1.5',
                'right'      => '2.5',
                'sum'        => '1.0',
                'difference' => '-4.0',
                'product'    => '-3.75'
            ],
            'Zero'             => [
                'left'       => '0.00',
                'right'      => '0.0',
                'sum'        => '0.00',
                'difference' => '0.00',
                'product'    => '0.000'
            ]
        ];
    }

    public static function exactScaleProvider(): array
    {
        return [
            'Wider scale'         => ['value' => '-1.5', 'scale' => 3, 'expected' => '-1.500'],
            'Zero at scale zero'  => ['value' => '0.00', 'scale' => 0, 'expected' => '0'],
            'One zero to discard' => ['value' => '101.50', 'scale' => 1, 'expected' => '101.5']
        ];
    }

    public static function squareRootProvider(): array
    {
        return [
            'Half down'         => [
                'value'    => '2.25',
                'scale'    => 0,
                'rounding' => RoundingMode::HalfDown,
                'expected' => '1'
            ],
            'Half to up'        => [
                'value'    => '2.25',
                'scale'    => 0,
                'rounding' => RoundingMode::HalfUp,
                'expected' => '2'
            ],
            'Above halfway'     => [
                'value'    => '3',
                'scale'    => 0,
                'rounding' => RoundingMode::HalfDown,
                'expected' => '2'
            ],
            'Exact with zeros'  => [
                'value'    => '2.25',
                'scale'    => 2,
                'rounding' => RoundingMode::Up,
                'expected' => '1.50'
            ],
            'Fewer digits up'   => [
                'value'    => '0.2500',
                'scale'    => 1,
                'rounding' => RoundingMode::Up,
                'expected' => '0.5'
            ],
            'Fewer than needed' => [
                'value'    => '0.0025',
                'scale'    => 0,
                'rounding' => RoundingMode::HalfEven,
                'expected' => '0'
            ],
            'Below halfway'     => [
                'value'    => '5',
                'scale'    => 0,
                'rounding' => RoundingMode::HalfUp,
                'expected' => '2'
            ],
            'Irrational'        => [
                'value'    => '2',
                'scale'    => 10,
                'rounding' => RoundingMode::HalfEven,
                'expected' => '1.4142135624'
            ],
            'Exact root'        => [
                'value'    => '2.25',
                'scale'    => 1,
                'rounding' => RoundingMode::HalfEven,
                'expected' => '1.5'
            ],
            'Zero'              => [
                'value'    => '0',
                'scale'    => 2,
                'rounding' => RoundingMode::HalfEven,
                'expected' => '0.00'
            ],
            'Truncated'         => [
                'value'    => '17',
                'scale'    => 0,
                'rounding' => RoundingMode::Down,
                'expected' => '4'
            ],
            'Rounded up'        => [
                'value'    => '17',
                'scale'    => 0,
                'rounding' => RoundingMode::Up,
                'expected' => '5'
            ],
            'Exact under up'    => [
                'value'    => '2.25',
                'scale'    => 1,
                'rounding' => RoundingMode::Up,
                'expected' => '1.5'
            ],
            'Scale below half'  => [
                'value'    => '0.0001',
                'scale'    => 1,
                'rounding' => RoundingMode::HalfEven,
                'expected' => '0.0'
            ]
        ];
    }

    public static function trailingZeroProvider(): array
    {
        return [
            'Some zeros' => ['value' => '1.200', 'expected' => '1.2'],
            'All zeros'  => ['value' => '1.000', 'expected' => '1'],
            'Integral'   => ['value' => '100', 'expected' => '100'],
            'Zero'       => ['value' => '0.000', 'expected' => '0'],
            'Negative'   => ['value' => '-1.500', 'expected' => '-1.5']
        ];
    }

    public static function dividedToScaleProvider(): array
    {
        return [
            'Repeating quotient'            => [
                'dividend' => '100.00',
                'divisor'  => '3',
                'scale'    => 2,
                'rounding' => RoundingMode::HalfEven,
                'expected' => '33.33'
            ],
            'Negative divisor'              => [
                'dividend' => '100.00',
                'divisor'  => '-3',
                'scale'    => 2,
                'rounding' => RoundingMode::Floor,
                'expected' => '-33.34'
            ],
            'Negative dividend'             => [
                'dividend' => '-100.00',
                'divisor'  => '3',
                'scale'    => 2,
                'rounding' => RoundingMode::Ceiling,
                'expected' => '-33.33'
            ],
            'Both negative'                 => [
                'dividend' => '-100.00',
                'divisor'  => '-3',
                'scale'    => 2,
                'rounding' => RoundingMode::Up,
                'expected' => '33.34'
            ],
            'Tie to the even digit'         => [
                'dividend' => '1',
                'divisor'  => '8',
                'scale'    => 2,
                'rounding' => RoundingMode::HalfEven,
                'expected' => '0.12'
            ],
            'Divisor with more digits'      => [
                'dividend' => '1',
                'divisor'  => '0.125',
                'scale'    => 0,
                'rounding' => RoundingMode::Down,
                'expected' => '8'
            ],
            'Dividend with more digits'     => [
                'dividend' => '12.3456',
                'divisor'  => '2',
                'scale'    => 1,
                'rounding' => RoundingMode::HalfUp,
                'expected' => '6.2'
            ],
            'Digits that already line up'   => [
                'dividend' => '4.50',
                'divisor'  => '3',
                'scale'    => 2,
                'rounding' => RoundingMode::HalfEven,
                'expected' => '1.50'
            ],
            'Zero dividend'                 => [
                'dividend' => '0.00',
                'divisor'  => '-7',
                'scale'    => 3,
                'rounding' => RoundingMode::Up,
                'expected' => '0.000'
            ],
            'Negative below a cent'         => [
                'dividend' => '-0.01',
                'divisor'  => '3',
                'scale'    => 2,
                'rounding' => RoundingMode::HalfEven,
                'expected' => '0.00'
            ]
        ];
    }

    public static function outOfRangePartsProvider(): array
    {
        return [
            'Zero'     => ['parts' => 0, 'message' => 'Parts must be at least 1, got <0>.'],
            'Negative' => ['parts' => -1, 'message' => 'Parts must be at least 1, got <-1>.']
        ];
    }

    public static function malformedLiteralProvider(): array
    {
        return [
            'Empty'           => ['value' => ''],
            'Sign only'       => ['value' => '+'],
            'Point only'      => ['value' => '.'],
            'Letters'         => ['value' => 'abc'],
            'Dangling e'      => ['value' => '1e'],
            'Underscores'     => ['value' => '1_000'],
            'Fraction'        => ['value' => '1/2'],
            'Two points'      => ['value' => '1.2.3'],
            'Leading space'   => ['value' => ' 1'],
            'Huge exponent'   => ['value' => '1e10001'],
            'Tiny exponent'   => ['value' => '1e-10001'],
            'Trailing line'   => ['value' => "12\n"]
        ];
    }

    public static function canonicalRoundingProvider(): array
    {
        return [
            'Up below one unit'        => [
                'value'    => '-0.005',
                'rounding' => RoundingMode::Up,
                'expected' => '-0.01'
            ],
            'Down below one unit'      => [
                'value'    => '-0.005',
                'rounding' => RoundingMode::Down,
                'expected' => '0.00'
            ],
            'Floor'                    => [
                'value'    => '-7.126',
                'rounding' => RoundingMode::Floor,
                'expected' => '-7.13'
            ],
            'Half up'                  => [
                'value'    => '1234.567',
                'rounding' => RoundingMode::HalfUp,
                'expected' => '1234.57'
            ],
            'Ceiling below one unit'   => [
                'value'    => '0.001',
                'rounding' => RoundingMode::Ceiling,
                'expected' => '0.01'
            ],
            'Half odd'                 => [
                'value'    => '0.045',
                'rounding' => RoundingMode::HalfOdd,
                'expected' => '0.05'
            ],
            'Half down'                => [
                'value'    => '19.999',
                'rounding' => RoundingMode::HalfDown,
                'expected' => '20.00'
            ],
            'Half even'                => [
                'value'    => '0.126',
                'rounding' => RoundingMode::HalfEven,
                'expected' => '0.13'
            ],
            'Half even below one unit' => [
                'value'    => '-0.006',
                'rounding' => RoundingMode::HalfEven,
                'expected' => '-0.01'
            ]
        ];
    }

    public static function shortestRoundTripProvider(): array
    {
        return [
            'Whole'         => ['value' => 5.0, 'expected' => '5'],
            'One tenth'     => ['value' => 0.1, 'expected' => '0.1'],
            'One third'     => ['value' => (1 / 3), 'expected' => '0.3333333333333333'],
            'Negative zero' => ['value' => -0.0, 'expected' => '0'],
            'Inexact sum'   => ['value' => (0.1 + 0.2), 'expected' => '0.30000000000000004'],
            'Cents'         => ['value' => 0.07, 'expected' => '0.07'],
            'Amount'        => ['value' => 73992.07, 'expected' => '73992.07'],
            'Negative'      => ['value' => -73992.07, 'expected' => '-73992.07'],
            'Small power'   => ['value' => 1.0e-5, 'expected' => '0.00001'],
            'Large power'   => ['value' => 1.0e23, 'expected' => '100000000000000000000000'],
            'Power of two'  => ['value' => (2.0 ** -24), 'expected' => '0.00000005960464477539063']
        ];
    }

    public static function unrepresentableExponentProvider(): array
    {
        $template = '5e%s%s';
        $exponent = str_repeat('9', 309);

        return [
            'Positive' => ['value' => sprintf($template, '+', $exponent)],
            'Negative' => ['value' => sprintf($template, '-', $exponent)]
        ];
    }
}
