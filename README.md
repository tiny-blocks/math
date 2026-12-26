# Math

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/math/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [BigDecimal](#bigdecimal)
    + [RoundingMode](#roundingmode)
    + [BigRational](#bigrational)
    + [Percentage](#percentage)
    + [Ratio](#ratio)
    + [Splitting an amount](#splitting-an-amount)
    + [BigInteger](#biginteger)
    + [Comparing numbers](#comparing-numbers)
    + [JSON and mapper](#json-and-mapper)
    + [Exceptions](#exceptions)
    + [Calculation backend](#calculation-backend)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

Arbitrary-precision numbers for PHP, where arithmetic is exact and rounding is explicit. A PHP `float` cannot hold a
value such as `0.1` exactly, so sums and prices drift. This library offers decimals, integers, fractions, percentages
and ratios that keep every digit.

Addition, subtraction, multiplication and division never round. Rounding happens only where you ask for it, by naming a
scale and a rounding mode. There is no global precision setting and no default rounding mode. Amounts here have no
currency. For currency codes and their fraction digits, use
[tiny-blocks/currency](https://github.com/tiny-blocks/currency).

## Installation

```bash
composer require tiny-blocks/math
```

The `bcmath` extension is optional. It makes calculations faster and gives the same results.

## How to use

Every type is immutable. Each operation returns a new instance.

### BigDecimal

A decimal number of any size. Its scale is the number of digits after the decimal point, and trailing zeros are kept.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Math\BigDecimal;

$price = BigDecimal::of(value: '19.99');
$shipping = BigDecimal::of(value: '5.5');

$price->plus(addend: $shipping)->toString();                            # 25.49
$price->multipliedBy(multiplier: BigDecimal::of(value: 3))->toString(); # 59.97
```

Pass a string or an integer to `of`. Scientific notation such as `1.5e-3` is accepted. Spaces and thousands separators
raise `NumberNotWellFormed`. Under strict types, a float raises a `TypeError`, because it may have lost digits already.
Use `fromFloat` when a float is all you have.

| Method                                                      | Result                                              |
|-------------------------------------------------------------|-----------------------------------------------------|
| `of(string\|int $value)`, `fromString(string $value)`       | Keeps the scale of the literal.                     |
| `zero()`, `one()`                                           | Scale 0.                                            |
| `fromFloat(float $value)`                                   | Shortest decimal of the float, so `0.1` is `0.1`.   |
| `ofUnscaledValue(int $scale, BigInteger $unscaled)`         | Digits `1999` at scale 2 are `19.99`.               |
| `plus(BigDecimal $addend)`, `minus(BigDecimal $subtrahend)` | Exact, at the larger of the two scales.             |
| `multipliedBy(BigDecimal $multiplier)`                      | Exact, at the sum of the two scales.                |
| `dividedBy(BigDecimal $divisor)`                            | Exact fraction, see [BigRational](#bigrational).    |
| `power(int $exponent)`                                      | Exact. The exponent cannot be negative.             |
| `squareRoot(int $scale, RoundingMode $rounding)`            | Rounded to the scale.                               |
| `toScale(int $scale, RoundingMode $rounding)`               | Rounded to the scale.                               |
| `toScaleExact(int $scale)`                                  | Raises `InexactConversion` if digits would be lost. |
| `withoutTrailingZeros()`                                    | Smallest scale for the same value.                  |
| `allocate(int $scale, BigDecimals $weights)`                | See [Splitting an amount](#splitting-an-amount).    |
| `negated()`, `absolute()`                                   | Same scale.                                         |
| `scale()`, `unscaledValue()`                                | The two parts `ofUnscaledValue` takes.              |
| `integralPart()`, `fractionalPart()`                        | `-12.75` gives `-12` and `-0.75`.                   |
| `toBigInteger()`                                            | Raises `InexactConversion` if there is a fraction.  |
| `toBigRational()`                                           | Exact.                                              |
| `toFloat()`                                                 | Nearest float, may lose precision.                  |
| `toString()`                                                | Never in scientific notation.                       |

A scale goes from 0 to 10000. Outside this range the operation raises `ScaleOutOfRange`.

### RoundingMode

The rule for the digits that are discarded. Every method that rounds requires one.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\RoundingMode;

$amount = BigDecimal::of(value: '2.345');

$amount->toScale(scale: 2, rounding: RoundingMode::HalfUp)->toString();   # 2.35
$amount->toScale(scale: 2, rounding: RoundingMode::HalfEven)->toString(); # 2.34
```

| Case       | Value       | Rounds                               | `2.345` | `-2.345` |
|------------|-------------|--------------------------------------|---------|----------|
| `Up`       | `up`        | Away from zero.                      | `2.35`  | `-2.35`  |
| `Down`     | `down`      | Toward zero.                         | `2.34`  | `-2.34`  |
| `Ceiling`  | `ceiling`   | Toward positive infinity.            | `2.35`  | `-2.34`  |
| `Floor`    | `floor`     | Toward negative infinity.            | `2.34`  | `-2.35`  |
| `HalfUp`   | `half-up`   | To nearest, a tie away from zero.    | `2.35`  | `-2.35`  |
| `HalfDown` | `half-down` | To nearest, a tie toward zero.       | `2.34`  | `-2.34`  |
| `HalfEven` | `half-even` | To nearest, a tie to the even digit. | `2.34`  | `-2.34`  |
| `HalfOdd`  | `half-odd`  | To nearest, a tie to the odd digit.  | `2.35`  | `-2.35`  |

`RoundingMode::fromNativeRoundingMode()` and `toNativeRoundingMode()` convert from and to the `RoundingMode` enum of
PHP. `roundsAwayFromZero()` exposes the rule itself, for code that rounds its own digits.

### BigRational

An exact fraction, always in lowest terms. Every `dividedBy` returns one, so a division loses nothing until you choose a
scale.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\RoundingMode;

$share = BigDecimal::of(value: '100.00')->dividedBy(divisor: BigDecimal::of(value: 3));

$share->toString();                                                        # 100/3
$share->toDecimal(scale: 2, rounding: RoundingMode::HalfEven)->toString(); # 33.33
```

| Method                                                       | Result                                             |
|--------------------------------------------------------------|----------------------------------------------------|
| `of(string\|int $value)`, `fromString(string $value)`        | Reads `3/4`, `0.75` and `3`.                       |
| `ofFraction(BigInteger $numerator, BigInteger $denominator)` | `6` and `8` give `3/4`.                            |
| `zero()`, `one()`                                            | `0` and `1`.                                       |
| `plus()`, `minus()`, `multipliedBy()`, `dividedBy()`         | Exact. Each takes another `BigRational`.           |
| `power(int $exponent)`                                       | Exact. A negative exponent is allowed.             |
| `negated()`, `absolute()`, `reciprocal()`                    | `reciprocal()` turns `3/4` into `4/3`.             |
| `numerator()`, `denominator()`                               | The numerator carries the sign.                    |
| `toDecimal(int $scale, RoundingMode $rounding)`              | Rounded to the scale.                              |
| `toDecimalExact()`                                           | Raises `NonTerminatingDecimal` if digits repeat.   |
| `hasTerminatingDecimal()`                                    | Tells whether `toDecimalExact()` will succeed.     |
| `toBigInteger()`                                             | Raises `InexactConversion` if there is a fraction. |
| `toFloat()`                                                  | Nearest float, may lose precision.                 |
| `toString()`                                                 | `3/4`, or `3` when the denominator is one.         |

### Percentage

A rate per hundred. `'12.5'` means 12.5%. Applying it to an amount is exact, so you round only the final result.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\Percentage;
use TinyBlocks\Math\RoundingMode;

$price = BigDecimal::of(value: '19.99');
$discount = Percentage::of(value: '12.5');

$final = $discount->decrease(amount: $price);

$final->toString();                                                      # 17.49125
$final->toScale(scale: 2, rounding: RoundingMode::HalfEven)->toString(); # 17.49
```

| Method                                                        | Result                                   |
|---------------------------------------------------------------|------------------------------------------|
| `of(string\|int $value)`, `fromString(string $value)`         | Reads `12.5` and `12.5%`.                |
| `fromRatio(Ratio $ratio, int $scale, RoundingMode $rounding)` | Rounded to the scale.                    |
| `zero()`                                                      | `0%`.                                    |
| `applyTo(BigDecimal $amount)`                                 | The percentage of the amount.            |
| `increase(BigDecimal $amount)`                                | The amount plus the percentage.          |
| `decrease(BigDecimal $amount)`                                | The amount minus the percentage.         |
| `rate()`                                                      | The factor, `0.125` for 12.5%.           |
| `toRatio()`                                                   | The equivalent `Ratio`, `1:8` for 12.5%. |
| `toString()`                                                  | `12.5%`.                                 |

Rates below zero and above one hundred are valid. The [comparison methods](#comparing-numbers) take another
`Percentage`.

### Ratio

An exact proportion between two quantities, always in lowest terms.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\Ratio;
use TinyBlocks\Math\RoundingMode;

$ratio = Ratio::of(antecedent: 32, consequent: 18);

$ratio->toString();                                                           # 16:9
$ratio->applyTo(amount: BigDecimal::of(value: '4.5'))->toString();            # 8
$ratio->toPercentage(scale: 2, rounding: RoundingMode::HalfEven)->toString(); # 177.78%
```

| Method                                                 | Result                                          |
|--------------------------------------------------------|-------------------------------------------------|
| `of(int\|string $antecedent, int\|string $consequent)` | Both terms must be integers.                    |
| `from(string $value)`                                  | Reads `16:9`.                                   |
| `between(Number $antecedent, Number $consequent)`      | Exact, for decimals and fractions as well.      |
| `applyTo(Number $amount)`                              | The amount times the ratio, as a `BigRational`. |
| `inverted()`                                           | `9:16`.                                         |
| `antecedent()`, `consequent()`                         | The antecedent carries the sign.                |
| `toPercentage(int $scale, RoundingMode $rounding)`     | Rounded to the scale.                           |
| `toBigRational()`                                      | `16/9`.                                         |

### Splitting an amount

`allocate` splits an amount among weights, and the parts always add up to the original amount. Use it for installments
and shared costs, where rounding each part alone would lose or create cents.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\BigDecimals;

$parts = BigDecimal::of(value: '100.00')->allocate(scale: 2, weights: BigDecimals::of('1', '1', '1'));

json_encode($parts);       # ["33.34","33.33","33.33"]
$parts->sum()->toString(); # 100.00
```

The parts come in the order of the weights. The cents left over go to the parts that lost the most in the truncation,
and a tie goes to the first. A weight can be zero but not negative, and at least one weight must be positive. The amount
must fit the scale, otherwise `InexactConversion` is raised.

`BigDecimals` is an ordered collection. It works with `foreach` and `count()`.

| Method                        | Result                                   |
|-------------------------------|------------------------------------------|
| `of(string\|int ...$values)`  | Creates the collection from literals.    |
| `from(BigDecimal ...$values)` | Creates the collection from decimals.    |
| `sum()`                       | Exact total. An empty collection is `0`. |
| `all()`                       | The list of `BigDecimal`.                |
| `count()`                     | The number of decimals.                  |

### BigInteger

An integer of any size, for counters, identifiers and modular arithmetic.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Math\BigInteger;

$number = BigInteger::of(value: '9007199254740993');

$number->multipliedBy(multiplier: $number)->toString(); # 81129638414606699710187514626049
$number->toBase(base: 16);                              # 20000000000001
```

| Method                                                | Result                                             |
|-------------------------------------------------------|----------------------------------------------------|
| `of(string\|int $value)`, `fromString(string $value)` | Accepts `5.00`. `5.10` raises `InexactConversion`. |
| `fromBase(int $base, string $value)`                  | Bases 2 to 36, upper or lower case.                |
| `zero()`, `one()`                                     | `0` and `1`.                                       |
| `plus()`, `minus()`, `multipliedBy()`                 | Exact. Each takes another `BigInteger`.            |
| `dividedBy(BigInteger $divisor)`                      | Exact fraction, a `BigRational`.                   |
| `quotient(BigInteger $divisor)`                       | Truncated toward zero. `-7` by `3` is `-2`.        |
| `remainder(BigInteger $divisor)`                      | Has the sign of the dividend. `-7` by `3` is `-1`. |
| `modulo(BigInteger $modulus)`                         | Never negative. `-7` by `3` is `2`.                |
| `power(int $exponent)`                                | The exponent cannot be negative.                   |
| `squareRoot()`                                        | Truncated to an integer.                           |
| `greatestCommonDivisor(BigInteger $other)`            | Never negative.                                    |
| `negated()`, `absolute()`                             | The opposite sign, and no sign.                    |
| `isEven()`, `isOdd()`                                 | `bool`.                                            |
| `toBase(int $base)`                                   | Lowercase string.                                  |
| `toInt()`                                             | Raises `IntegerOverflow` outside the range of PHP. |
| `toBigDecimal()`, `toBigRational()`                   | Exact.                                             |

### Comparing numbers

`BigDecimal`, `BigInteger` and `BigRational` implement `Number`. Its comparisons are exact between any two of them.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\BigInteger;

$decimal = BigDecimal::of(value: '5.00');

$decimal->isEqualTo(other: BigInteger::of(value: 5));     # true
$decimal->isGreaterThan(other: BigInteger::of(value: 4)); # true
$decimal->isEqualTo(other: BigDecimal::of(value: '5.0')); # true
$decimal->equals(other: BigDecimal::of(value: '5.0'));    # false
```

`isEqualTo` compares the value. `equals` also compares the scale and accepts only the same type. To compare prices, use
`isEqualTo`.

| Method                                                     | Result                                               |
|------------------------------------------------------------|------------------------------------------------------|
| `compareTo(Number $other)`                                 | `int`, negative, zero or positive.                   |
| `isEqualTo(Number $other)`                                 | `bool`, whatever the scale or type.                  |
| `isLessThan(Number $other)`, `isLessThanOrEqualTo()`       | `bool`.                                              |
| `isGreaterThan(Number $other)`, `isGreaterThanOrEqualTo()` | `bool`.                                              |
| `isZero()`, `isNegative()`, `isPositive()`                 | `bool`. Zero is neither negative nor positive.       |
| `equals()`                                                 | `bool`, same type, digits and scale.                 |
| `hashCode()`                                               | `string`, the same for two values that are `equals`. |

`Percentage` has all of these methods except `compareTo`, and compares only with another `Percentage`. `Ratio` has
`equals` and `hashCode`.

### JSON and mapper

`json_encode` writes every type as a string, and `BigDecimals` as a list of strings. A JSON number would lose digits in
readers that use floats, such as JavaScript.

[tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) writes the same strings and reads them back. It is a
separate package, installed with `composer require tiny-blocks/mapper`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\Percentage;

final readonly class Discount
{
    public function __construct(public BigDecimal $amount, public Percentage $percentage)
    {
    }
}

$mapper = Mapper::create();
$discount = $mapper->toObject(type: Discount::class, source: '{"amount":"10.50","percentage":"12.5%"}');

$mapper->toJson(source: $discount); # {"amount":"10.50","percentage":"12.5%"}
```

The mapper reads only strings. A JSON number such as `10.5` is refused, because it may have lost digits. `BigDecimals`
is written but cannot be read back by the mapper. Rebuild it with `BigDecimals::of(...$values)`.

### Exceptions

All of them are in `TinyBlocks\Math\Exceptions` and implement `MathFailure`, so one `catch` covers the library.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\Exceptions\MathFailure;

try {
    BigDecimal::of(value: '19.99')->dividedBy(divisor: BigDecimal::zero());
} catch (MathFailure $failure) {
    echo $failure->getMessage(); # Cannot divide <1999/100> by zero.
}
```

| Exception                | Extends                    | Raised when                                                 |
|--------------------------|----------------------------|-------------------------------------------------------------|
| `NumberNotWellFormed`    | `InvalidArgumentException` | A text is not a number, or its exponent is beyond 10000.    |
| `DivisionByZero`         | `DivisionByZeroError`      | A divisor, a denominator or the sum of the weights is zero. |
| `InexactConversion`      | `DomainException`          | An exact conversion would discard digits.                   |
| `NonTerminatingDecimal`  | `DomainException`          | An exact decimal was asked of a fraction that repeats.      |
| `ScaleOutOfRange`        | `InvalidArgumentException` | A scale is outside 0 to 10000.                              |
| `NegativeExponent`       | `InvalidArgumentException` | An integer or a decimal is raised to a negative power.      |
| `ExponentOutOfRange`     | `InvalidArgumentException` | The exponent of `power` is beyond 2147483647.               |
| `NegativeRoot`           | `DomainException`          | The square root of a negative number is asked.              |
| `NegativeWeight`         | `InvalidArgumentException` | A weight of `allocate` is negative.                         |
| `BaseOutOfRange`         | `InvalidArgumentException` | A base is outside 2 to 36.                                  |
| `IntegerOverflow`        | `OverflowException`        | A value does not fit a PHP `int` or `float`.                |
| `CalculatorNotAvailable` | `RuntimeException`         | A calculation backend cannot run in this process.           |

`DivisionByZeroError` is an `Error`, so `catch (Exception)` does not catch `DivisionByZero`.

### Calculation backend

The library uses `bcmath` when the extension is loaded, and pure PHP on 64-bit integers when it is not. Install the
extension on hosts that calculate a lot or use very large numbers.

To use another engine, implement `Calculator` and register it once, when the application starts. In this example,
`GmpCalculator` is a class of your own.

```php
Calculators::register(calculator: new GmpCalculator());
```

| Method of `Calculators`            | Result                                                                               |
|------------------------------------|--------------------------------------------------------------------------------------|
| `active()`                         | The backend in use.                                                                  |
| `register(Calculator $calculator)` | Replaces it for the whole process. Raises `CalculatorNotAvailable` if it cannot run. |
| `reset()`                          | Returns to the automatic choice.                                                     |

Every operand of `Calculator` is an integer as a string, such as `-1999`, without leading zeros. The library handles the
scale.

| Method of `Calculator`                              | Must return                                             |
|-----------------------------------------------------|---------------------------------------------------------|
| `add(string $left, string $right)`                  | The sum.                                                |
| `subtract(string $minuend, string $subtrahend)`     | The difference.                                         |
| `multiply(string $left, string $right)`             | The product.                                            |
| `quotient(string $numerator, string $denominator)`  | Truncated toward zero. Raises `DivisionByZero`.         |
| `remainder(string $numerator, string $denominator)` | Has the sign of the numerator. Raises `DivisionByZero`. |
| `power(string $base, int $exponent)`                | The power. Raises `NegativeExponent`.                   |
| `squareRoot(string $radicand)`                      | Truncated. Raises `NegativeRoot`.                       |
| `compare(string $left, string $right)`              | Exactly `-1`, `0` or `1`.                               |
| `isAvailable()`                                     | Whether the backend can run in this process.            |

## FAQ

### 01. Why does division return a BigRational and not a BigDecimal?

Many divisions have no exact decimal, such as `1 / 3`. A fraction is always exact, so nothing is rounded without your
decision. Call `toDecimal` with a scale and a rounding mode when you need the decimal.

### 02. When should I round?

Once, at the end, when you show or store the value. Intermediate results are exact, and each extra rounding adds an
error. For money, the scale is the number of fraction digits of the currency, which `Currency::getFractionDigits()` of
[tiny-blocks/currency](https://github.com/tiny-blocks/currency) returns.

## License

**Math** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
