<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Math\Unit;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\BigDecimals;
use TinyBlocks\Math\BigInteger;
use TinyBlocks\Math\BigRational;
use TinyBlocks\Math\Calculators;
use TinyBlocks\Math\Exceptions\CalculatorNotAvailable;
use TinyBlocks\Math\Internal\Backends\BcMathCalculator;
use TinyBlocks\Math\RoundingMode;

final class CalculatorsTest extends TestCase
{
    protected function tearDown(): void
    {
        Calculators::reset();
    }

    #[RequiresPhpExtension('bcmath')]
    public function testActiveThenResolvesTheBcMathBackend(): void
    {
        /** @Given a process with no backend registered */
        Calculators::reset();

        /** @When the active backend is asked for */
        $actual = Calculators::active();

        /** @Then BCMath wins the shipped order, because the extension is loaded here */
        self::assertInstanceOf(BcMathCalculator::class, $actual);
    }

    public function testActiveWhenCalledTwiceThenResolvesToTheSameBackend(): void
    {
        /** @Given a process with no backend registered */
        Calculators::reset();

        /** @When invoked twice */
        $first = Calculators::active();
        $second = Calculators::active();

        /** @Then both calls hand back the same instance */
        self::assertSame($first, $second);
    }

    public function testConstructorThenCannotBeReachedThroughAnyPublicPath(): void
    {
        /** @Given the static surface that resolves backends */
        $surface = new ReflectionClass(Calculators::class);

        /** @When its constructor is invoked by reflection, the only way to reach it at all */
        $surface->getConstructor()?->invoke($surface->newInstanceWithoutConstructor());

        /** @Then it is private, so no public path can do the same */
        self::assertTrue($surface->getConstructor()?->isPrivate());
    }

    #[RequiresPhpExtension('bcmath')]
    #[DataProvider('nativeOperationProvider')]
    public function testRegisterWhenNumbersFitAnIntegerThenTheBackendIsNotAsked(Closure $operation): void
    {
        /** @Given a backend that records what it is asked for */
        $calculator = new CountingCalculatorMock();

        /** @And that backend registered for the process */
        Calculators::register(calculator: $calculator);

        /** @When an operation runs on numbers that a native integer holds */
        $operation();

        /** @Then the backend is not asked for anything */
        self::assertSame(0, $calculator->operations());
    }

    public function testRegisterWhenBackendIsUnavailableThenCalculatorNotAvailable(): void
    {
        /** @Given a backend that reports itself unavailable */
        $calculator = new UnavailableCalculatorMock();

        /** @Then a failure naming the rejected backend is raised */
        $this->expectException(CalculatorNotAvailable::class);
        $this->expectExceptionMessage('Calculator <Test\TinyBlocks\Math\Unit\UnavailableCalculatorMock> is not');

        /** @When it is registered */
        Calculators::register(calculator: $calculator);
    }

    #[RequiresPhpExtension('bcmath')]
    public function testResetWhenABackendWasRegisteredThenReturnsToAutomaticResolution(): void
    {
        /** @Given a registered backend that is not the one resolution would pick */
        Calculators::register(calculator: new CountingCalculatorMock());

        /** @When automatic resolution is restored */
        Calculators::reset();

        /** @Then the resolved backend is in use again */
        self::assertInstanceOf(BcMathCalculator::class, Calculators::active());
    }

    #[RequiresPhpExtension('bcmath')]
    public function testRegisterWhenNumbersDoNotFitAnIntegerThenArithmeticRunsThroughIt(): void
    {
        /** @Given a backend that records how often it is asked to add */
        $calculator = new CountingCalculatorMock();

        /** @And that backend registered for the process */
        Calculators::register(calculator: $calculator);

        /** @When an addition runs on a number that a native integer cannot hold */
        BigDecimal::of(value: '9223372036854775808')->plus(addend: BigDecimal::one());

        /** @Then the registered backend did the work */
        self::assertSame(1, $calculator->additions());
    }

    public function testAllocateWhenTheRemainderOfTheBackendIsNeverNegativeThenTheTotalIsKept(): void
    {
        /** @Given a registered backend whose remainder is never negative */
        Calculators::register(calculator: new EuclideanCalculatorMock());

        /** @And a negative amount that three parts cannot share exactly */
        $amount = BigDecimal::of(value: '-100.00');

        /** @When the amount is allocated in three equal parts */
        $actual = $amount->allocate(scale: 2, weights: BigDecimals::of(1, 1, 1));

        /** @Then the parts differ by one cent at most, and no cent is lost */
        self::assertSame(['-33.33', '-33.33', '-33.34'], $actual->jsonSerialize());
        self::assertSame('-100.00', $actual->sum()->toString());
    }

    public static function nativeOperationProvider(): array
    {
        return [
            'Power'             => [
                'operation' => static fn(): BigDecimal => BigDecimal::of(value: '1.5')->power(exponent: 3)
            ],
            'Addition'          => [
                'operation' => static fn(): BigDecimal => BigDecimal::of(value: '19.90')->plus(
                    addend: BigDecimal::of(value: '0.105')
                )
            ],
            'Negation'          => [
                'operation' => static fn(): BigDecimal => BigDecimal::of(value: '1.5')->negated()
            ],
            'Quotient'          => [
                'operation' => static fn(): BigInteger => BigInteger::of(value: -17)->quotient(
                    divisor: BigInteger::of(value: 5)
                )
            ],
            'Remainder'         => [
                'operation' => static fn(): BigInteger => BigInteger::of(value: -17)->remainder(
                    divisor: BigInteger::of(value: 5)
                )
            ],
            'Comparison'        => [
                'operation' => static fn(): int => BigDecimal::of(value: '1234.56')->compareTo(
                    other: BigDecimal::of(value: '1234.5')
                )
            ],
            'Allocation'        => [
                'operation' => static fn(): BigDecimals => BigDecimal::of(value: '-100.00')->allocate(
                    scale: 2,
                    weights: BigDecimals::of(1, 1, 1)
                )
            ],
            'Multiplication'    => [
                'operation' => static fn(): BigDecimal => BigDecimal::of(value: '19.90')->multipliedBy(
                    multiplier: BigDecimal::of(value: 3)
                )
            ],
            'Subtraction'       => [
                'operation' => static fn(): BigDecimal => BigDecimal::of(value: '19.90')->minus(
                    subtrahend: BigDecimal::of(value: '20.105')
                )
            ],
            'Rounded division'  => [
                'operation' => static fn(): BigDecimal => BigDecimal::of(value: 10)->dividedToScale(
                    scale: 4,
                    divisor: BigDecimal::of(value: 3),
                    rounding: RoundingMode::HalfUp
                )
            ],
            'Fraction addition' => [
                'operation' => static fn(): BigRational => BigRational::of(value: '1/2')->plus(
                    addend: BigRational::of(value: '1/3')
                )
            ]
        ];
    }
}
