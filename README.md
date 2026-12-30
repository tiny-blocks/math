# Math

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/math/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [BigDecimal](#bigdecimal)
        - [of](#of)
        - [fromFloat](#fromfloat)
        - [ofUnscaledValue](#ofunscaledvalue)
        - [plus, minus, and multipliedBy](#plus-minus-and-multipliedby)
        - [dividedBy](#dividedby)
        - [dividedToScale](#dividedtoscale)
        - [power](#power)
        - [squareRoot](#squareroot)
        - [toScale](#toscale)
        - [toScaleExact](#toscaleexact)
        - [withoutTrailingZeros](#withouttrailingzeros)
        - [negated and absolute](#negated-and-absolute)
        - [Reading the parts](#reading-the-parts)
        - [Converting a decimal](#converting-a-decimal)
    + [Rounding](#rounding)
        - [Rounding modes](#rounding-modes)
        - [Native rounding modes](#native-rounding-modes)
        - [roundsAwayFromZero](#roundsawayfromzero)
    + [Allocating](#allocating)
        - [allocate](#allocate)
        - [split](#split)
        - [BigDecimals](#bigdecimals)
    + [BigRational](#bigrational)
        - [of](#of-1)
        - [ofFraction](#offraction)
        - [plus, minus, multipliedBy, and dividedBy](#plus-minus-multipliedby-and-dividedby)
        - [power](#power-1)
        - [reciprocal](#reciprocal)
        - [numerator and denominator](#numerator-and-denominator)
        - [toDecimal](#todecimal)
        - [toDecimalExact and hasTerminatingDecimal](#todecimalexact-and-hasterminatingdecimal)
        - [Converting a fraction](#converting-a-fraction)
    + [Percentage](#percentage)
        - [of](#of-2)
        - [fromRatio](#fromratio)
        - [applyTo](#applyto)
        - [increase and decrease](#increase-and-decrease)
        - [rate and toRatio](#rate-and-toratio)
    + [Ratio](#ratio)
        - [of](#of-3)
        - [from](#from)
        - [between](#between)
        - [applyTo](#applyto-1)
        - [inverted](#inverted)
        - [toPercentage](#topercentage)
        - [Reading a ratio](#reading-a-ratio)
    + [BigInteger](#biginteger)
        - [of](#of-4)
        - [fromBase and toBase](#frombase-and-tobase)
        - [plus, minus, and multipliedBy](#plus-minus-and-multipliedby-1)
        - [Dividing integers](#dividing-integers)
        - [power](#power-2)
        - [squareRoot](#squareroot-1)
        - [greatestCommonDivisor](#greatestcommondivisor)
        - [isEven and isOdd](#iseven-and-isodd)
        - [Converting an integer](#converting-an-integer)
    + [Comparing](#comparing)
        - [isEqualTo](#isequalto)
        - [compareTo](#compareto)
        - [Other comparisons](#other-comparisons)
        - [equals and hashCode](#equals-and-hashcode)
        - [Percentages and ratios](#percentages-and-ratios)
    + [Serializing](#serializing)
        - [JSON](#json)
        - [Mapper](#mapper)
    + [Calculation backend](#calculation-backend)
        - [Calculators](#calculators)
        - [Calculator](#calculator)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

Arbitrary-precision numbers for PHP, where arithmetic is exact and rounding is explicit. A PHP `float` cannot hold a
value such as `0.1` exactly, so sums and prices drift. This library offers decimals, integers, fractions, percentages,
and ratios that keep every digit.

Rounding happens only where you ask for it, by naming a scale and a rounding mode. There is no global precision setting
and no default rounding mode. Amounts here have no currency. For currency codes and their fraction digits, use
[tiny-blocks/currency](https://github.com/tiny-blocks/currency).

Documentation: [tiny-blocks.github.io/math](https://tiny-blocks.github.io/math/)

## Installation

```bash
composer require tiny-blocks/math
```

The `bcmath` extension is optional. It makes calculations faster and gives the same results.

## How to use

Every type is immutable, so an operation never changes the object it is called on. Calculate with exact values, and
round the final result.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\Percentage;
use TinyBlocks\Math\RoundingMode;

$price = BigDecimal::of(value: '19.99');
$total = $price->multipliedBy(multiplier: BigDecimal::of(value: 3));
$discounted = Percentage::of(value: '12.5')->decrease(amount: $total);

$total->toString();                                                           # 59.97
$discounted->toString();                                                      # 52.47375
$discounted->toScale(scale: 2, rounding: RoundingMode::HalfEven)->toString(); # 52.47
```

The short examples below use the classes of the same namespace, `TinyBlocks\Math`.

| Type                          | Use it for                                          | Example |
|-------------------------------|-----------------------------------------------------|---------|
| [`BigDecimal`](#bigdecimal)   | Prices and measures, with a fixed number of digits. | `19.99` |
| [`BigRational`](#bigrational) | Exact fractions, such as the result of a division.  | `100/3` |
| [`BigInteger`](#biginteger)   | Counters, identifiers, and modular arithmetic.      | `42`    |
| [`Percentage`](#percentage)   | Discounts, taxes, and growth.                       | `12.5%` |
| [`Ratio`](#ratio)             | A proportion between two quantities.                | `16:9`  |

The exceptions of the library are in `TinyBlocks\Math\Exceptions`. All of them implement `MathFailure`, so one `catch`
of this interface covers the library.

### BigDecimal

A decimal number of any size. Its scale is the number of digits after the decimal point, from 0 to 10000. In every type,
a method whose argument or result needs a scale outside this range raises `ScaleOutOfRange`.

#### of

Creates a decimal from a text or an `int`. The trailing zeros are kept, since they are part of the scale. `fromString`
does the same and takes only a text. `zero` and `one` create `0` and `1`.

```php
BigDecimal::of(value: '1.50')->toString();   # 1.50
BigDecimal::of(value: '1.5e-3')->toString(); # 0.0015
```

Raises `NumberNotWellFormed` when the text is not a number, and spaces and thousands separators are not accepted. It is
also raised when the exponent of the scientific notation is beyond 10000. Under strict types, a `float` is a
`TypeError`. **Without strict types, PHP cuts the float to an integer before the library sees it, so `19.99` becomes
`19`.**

#### fromFloat

Creates a decimal from a `float`, for when a float is all you have. It gives the shortest decimal that PHP reads back as
the same float.

```php
BigDecimal::fromFloat(value: 0.1)->toString();       # 0.1
BigDecimal::fromFloat(value: 0.1 + 0.2)->toString(); # 0.30000000000000004
```

As the second line shows, a digit that the float has already lost does not come back. Prefer a text whenever there is
one.

Raises `NumberNotWellFormed` for `NAN` and for an infinite value.

#### ofUnscaledValue

Creates a decimal from its digits without the decimal point and its scale. Use it for amounts stored in cents.

```php
BigDecimal::ofUnscaledValue(scale: 2, unscaled: BigInteger::of(value: 1999))->toString(); # 19.99
```

#### plus, minus, and multipliedBy

Calculate with another decimal, exactly.

| Method                      | Scale of the result    | `1.50` and `2.255` |
|-----------------------------|------------------------|--------------------|
| `plus(addend:)`             | The larger of the two. | `3.755`            |
| `minus(subtrahend:)`        | The larger of the two. | `-0.755`           |
| `multipliedBy(multiplier:)` | The sum of the two.    | `3.38250`          |

```php
BigDecimal::of(value: '19.99')->plus(addend: BigDecimal::of(value: '5.5'))->toString(); # 25.49
```

#### dividedBy

Divides by another decimal. The result is an exact fraction, a [BigRational](#bigrational), so nothing is lost until you
choose a scale.

```php
$share = BigDecimal::of(value: '100.00')->dividedBy(divisor: BigDecimal::of(value: 3));
$share->toString();                                                        # 100/3
$share->toDecimal(scale: 2, rounding: RoundingMode::HalfEven)->toString(); # 33.33
```

Raises `DivisionByZero` when the divisor is zero. It extends `DivisionByZeroError`, so `catch (Exception)` does not
catch it, and `catch (MathFailure)` does.

#### dividedToScale

Divides by another decimal and rounds the result once, to a scale. Use it for the last step of a calculation, and
[dividedBy](#dividedby) when the result goes into another one.

```php
$amount = BigDecimal::of(value: '100.00');
$divisor = BigDecimal::of(value: 3);
$amount->dividedToScale(scale: 2, divisor: $divisor, rounding: RoundingMode::HalfEven)->toString(); # 33.33
```

Raises `DivisionByZero` when the divisor is zero.

#### power

Multiplies the decimal by itself, exactly. The scale is multiplied by the exponent.

```php
BigDecimal::of(value: '1.05')->power(exponent: 3)->toString(); # 1.157625
```

Raises `NegativeExponent` when the exponent is negative. Convert to a [BigRational](#power-1) for that. Raises
`ExponentOutOfRange` when it is beyond 2147483647.

#### squareRoot

Returns the square root, rounded to a scale.

```php
BigDecimal::of(value: 2)->squareRoot(scale: 4, rounding: RoundingMode::HalfEven)->toString(); # 1.4142
```

Raises `NegativeRoot` when the decimal is negative.

#### toScale

Changes the number of digits after the decimal point. It rounds by the [mode](#rounding-modes) when digits are dropped,
and adds zeros when there are more.

```php
$amount = BigDecimal::of(value: '2.345');
$amount->toScale(scale: 2, rounding: RoundingMode::HalfUp)->toString(); # 2.35
$amount->toScale(scale: 4, rounding: RoundingMode::HalfUp)->toString(); # 2.3450
```

#### toScaleExact

Changes the scale without rounding. Use it to refuse an amount with more digits than the currency has.

```php
BigDecimal::of(value: '1.500')->toScaleExact(scale: 2)->toString(); # 1.50
```

Raises `InexactConversion` when a digit other than zero would be dropped.

#### withoutTrailingZeros

Reduces the scale to the smallest one that keeps the value.

```php
BigDecimal::of(value: '100.500')->withoutTrailingZeros()->toString(); # 100.5
```

#### negated and absolute

Return the opposite number, and the number without its sign. The scale stays. All the number types have both.

```php
BigDecimal::of(value: '-1.50')->negated()->toString();  # 1.50
BigDecimal::of(value: '-1.50')->absolute()->toString(); # 1.50
```

#### Reading the parts

| Method             | Returns                                                 | For `-12.75` |
|--------------------|---------------------------------------------------------|--------------|
| `scale()`          | The number of digits after the decimal point.           | `2`          |
| `unscaledValue()`  | The digits without the point, a `BigInteger`.           | `-1275`      |
| `integralPart()`   | The part before the point, a `BigInteger`.              | `-12`        |
| `fractionalPart()` | The part after the point, a `BigDecimal` with the sign. | `-0.75`      |

#### Converting a decimal

| Method            | Returns                                                                                    |
|-------------------|--------------------------------------------------------------------------------------------|
| `toString()`      | The text, with the trailing zeros and never in scientific notation.                        |
| `toBigInteger()`  | A `BigInteger`. Raises `InexactConversion` when there is a fraction.                       |
| `toBigRational()` | The exact fraction.                                                                        |
| `toFloat()`       | The nearest `float`, which may lose digits. Raises `IntegerOverflow` when it does not fit. |

```php
BigDecimal::of(value: '5.00')->toBigInteger()->toString();  # 5
BigDecimal::of(value: '0.75')->toBigRational()->toString(); # 3/4
```

A number, a percentage, or a ratio cast to `string` gives the text of `toString`.

### Rounding

A rounding mode decides what happens to the digits that are dropped. Every method that rounds requires one.

#### Rounding modes

`RoundingMode` is an enum, and its values can be kept in a configuration file.

| Case       | Value       | Rounds                               | `2.345` | `-2.345` | Native case        |
|------------|-------------|--------------------------------------|---------|----------|--------------------|
| `Up`       | `up`        | Away from zero.                      | `2.35`  | `-2.35`  | `AwayFromZero`     |
| `Down`     | `down`      | Toward zero.                         | `2.34`  | `-2.34`  | `TowardsZero`      |
| `Ceiling`  | `ceiling`   | Toward positive infinity.            | `2.35`  | `-2.34`  | `PositiveInfinity` |
| `Floor`    | `floor`     | Toward negative infinity.            | `2.34`  | `-2.35`  | `NegativeInfinity` |
| `HalfUp`   | `half-up`   | To nearest, a tie away from zero.    | `2.35`  | `-2.35`  | `HalfAwayFromZero` |
| `HalfDown` | `half-down` | To nearest, a tie toward zero.       | `2.34`  | `-2.34`  | `HalfTowardsZero`  |
| `HalfEven` | `half-even` | To nearest, a tie to the even digit. | `2.34`  | `-2.34`  | `HalfEven`         |
| `HalfOdd`  | `half-odd`  | To nearest, a tie to the odd digit.  | `2.35`  | `-2.35`  | `HalfOdd`          |

No case means "do not round". For that, use [toScaleExact](#toscaleexact) or
[toDecimalExact](#todecimalexact-and-hasterminatingdecimal).

#### Native rounding modes

`fromNativeRoundingMode` and `toNativeRoundingMode` convert from and to the `RoundingMode` enum of PHP.

```php
RoundingMode::fromNativeRoundingMode(mode: \RoundingMode::HalfEven)->value; # half-even
RoundingMode::HalfUp->toNativeRoundingMode()->name;                         # HalfAwayFromZero
```

#### roundsAwayFromZero

Applies the rule itself, for code that rounds its own digits. It tells whether the last kept digit grows, and is asked
only when digits are dropped.

| Argument     | Meaning                                                                                         |
|--------------|-------------------------------------------------------------------------------------------------|
| `isEven`     | Whether the last kept digit is even.                                                            |
| `comparison` | The dropped part against one half: negative when below, zero in a tie, and positive when above. |
| `isNegative` | Whether the number is negative.                                                                 |

```php
RoundingMode::HalfEven->roundsAwayFromZero(isEven: true, comparison: 0, isNegative: false);  # false
RoundingMode::HalfEven->roundsAwayFromZero(isEven: false, comparison: 0, isNegative: false); # true
```

### Allocating

Rounding each part of a split amount alone can lose or create cents. An allocation always adds up to the amount.

#### allocate

Splits a [BigDecimal](#bigdecimal) among weights, for shared costs. The parts come in the order of the weights, each one
with the scale you name.

```php
$parts = BigDecimal::of(value: '99.99')->allocate(scale: 2, weights: BigDecimals::of('70', '20', '10'));
json_encode($parts);       # ["69.99","20.00","10.00"]
$parts->sum()->toString(); # 99.99
```

Each share is first rounded toward negative infinity. The cents left over go, one by one, to the parts that lost the
most, and to the first one in a tie. A weight can be zero, and its part is then zero.

| Raises              | When                                         |
|---------------------|----------------------------------------------|
| `InexactConversion` | The amount has more digits than the scale.   |
| `NegativeWeight`    | A weight is negative.                        |
| `DivisionByZero`    | All the weights are zero, or there are none. |

#### split

Splits a [BigDecimal](#bigdecimal) into equal parts, for installments. The cents left over go, one by one, to the first
parts, the same as [allocate](#allocate) with equal weights.

```php
json_encode(BigDecimal::of(value: '100.00')->split(parts: 3, scale: 2)); # ["33.34","33.33","33.33"]
```

Raises `PartsOutOfRange` when there is less than one part, and `InexactConversion` when the amount has more digits than
the scale.

#### BigDecimals

An immutable list of decimals, for the weights and for the parts. It works with `foreach` and `count`.

| Method           | Result                                                                               |
|------------------|--------------------------------------------------------------------------------------|
| `of(...)`        | Creates the list from texts and `int` values, by the rules of [of](#of).             |
| `from(...)`      | Creates the list from `BigDecimal` objects.                                          |
| `sum()`          | The exact total, at the largest scale in the list. It is `0` when the list is empty. |
| `all()`          | The array of `BigDecimal` objects.                                                   |
| `count()`        | The number of decimals.                                                              |
| `equals(other:)` | Whether both lists have the same decimals, with the same scales, in the same order.  |
| `hashCode()`     | A text that is the same when two lists are equal.                                    |

```php
$prices = BigDecimals::from(BigDecimal::of(value: '1.5'), BigDecimal::of(value: '2.25'));
$prices->sum()->toString(); # 3.75
$prices->count();           # 2
```

### BigRational

An exact fraction, always in lowest terms.

#### of

Creates a fraction from a text or an `int`. `fromString` does the same and takes only a text. `zero` and `one` create
`0` and `1`.

```php
BigRational::of(value: '6/8')->toString();  # 3/4
BigRational::of(value: '0.75')->toString(); # 3/4
```

Raises `NumberNotWellFormed` when the text is not a number or a fraction, `InexactConversion` when a term of the
fraction is not an integer, as in `1.5/2`, and `DivisionByZero` when the denominator is zero.

#### ofFraction

Creates a fraction from two integers.

```php
BigRational::ofFraction(numerator: BigInteger::of(value: 6), denominator: BigInteger::of(value: -8))->toString(); # -3/4
```

Raises `DivisionByZero` when the denominator is zero.

#### plus, minus, multipliedBy, and dividedBy

Calculate with another fraction, exactly.

```php
$half = BigRational::of(value: '1/2');
$half->plus(addend: BigRational::of(value: '1/3'))->toString();       # 5/6
$half->dividedBy(divisor: BigRational::of(value: '1/3'))->toString(); # 3/2
```

`dividedBy` raises `DivisionByZero` when the divisor is zero.

#### power

Multiplies the fraction by itself. Unlike the other types, it accepts a negative exponent.

```php
BigRational::of(value: '3/4')->power(exponent: 2)->toString();  # 9/16
BigRational::of(value: '3/4')->power(exponent: -2)->toString(); # 16/9
```

Raises `DivisionByZero` when zero has a negative exponent, and `ExponentOutOfRange` when the exponent is beyond
2147483647, with any sign.

#### reciprocal

Exchanges the numerator and the denominator.

```php
BigRational::of(value: '3/4')->reciprocal()->toString(); # 4/3
```

Raises `DivisionByZero` when the fraction is zero.

#### numerator and denominator

Return the two terms as `BigInteger`. The numerator has the sign, and the denominator is always positive.

```php
BigRational::of(value: '-6/8')->numerator()->toString();   # -3
BigRational::of(value: '-6/8')->denominator()->toString(); # 4
```

#### toDecimal

Returns a [BigDecimal](#bigdecimal) rounded to a scale.

```php
BigRational::of(value: '2/3')->toDecimal(scale: 4, rounding: RoundingMode::HalfUp)->toString(); # 0.6667
```

#### toDecimalExact and hasTerminatingDecimal

`toDecimalExact` returns the decimal without rounding, at the smallest scale that holds it. `hasTerminatingDecimal`
tells whether the digits end.

```php
BigRational::of(value: '3/4')->toDecimalExact()->toString(); # 0.75
BigRational::of(value: '1/3')->hasTerminatingDecimal();      # false
```

`toDecimalExact` raises `NonTerminatingDecimal` when the digits repeat forever. No scale solves this, so use
[toDecimal](#todecimal).

#### Converting a fraction

| Method           | Returns                                                                     |
|------------------|-----------------------------------------------------------------------------|
| `toString()`     | `3/4`, or `3` when the denominator is one.                                  |
| `toBigInteger()` | A `BigInteger`. Raises `InexactConversion` when the denominator is not one. |
| `toFloat()`      | The nearest `float`, by the rules of [BigDecimal](#converting-a-decimal).   |

### Percentage

A rate per hundred, so `'12.5'` means 12.5%. Rates below zero and above one hundred are valid.

#### of

Creates a percentage from a text or an `int`. The percent sign is optional. `fromString` does the same and takes only a
text, and `zero` creates `0%`.

```php
Percentage::of(value: '12.5')->toString();  # 12.5%
Percentage::of(value: '12.5%')->toString(); # 12.5%
```

Raises `NumberNotWellFormed` when the text is not a number.

#### fromRatio

Creates a percentage from a [Ratio](#ratio), rounded to a scale.

```php
$third = Ratio::of(antecedent: 1, consequent: 3);
Percentage::fromRatio(ratio: $third, scale: 2, rounding: RoundingMode::HalfEven)->toString(); # 33.33%
```

#### applyTo

Returns the percentage of an amount. The result is exact, so round it at the end.

```php
Percentage::of(value: '12.5')->applyTo(amount: BigDecimal::of(value: '19.99'))->toString(); # 2.49875
```

#### increase and decrease

Return the amount plus the percentage, and minus the percentage.

```php
$price = BigDecimal::of(value: '19.99');
Percentage::of(value: '12.5')->increase(amount: $price)->toString(); # 22.48875
Percentage::of(value: '12.5')->decrease(amount: $price)->toString(); # 17.49125
```

#### rate and toRatio

Return the factor that multiplies an amount, a `BigDecimal`, and the equivalent [Ratio](#ratio).

```php
Percentage::of(value: '12.5')->rate()->toString();    # 0.125
Percentage::of(value: '12.5')->toRatio()->toString(); # 1:8
```

### Ratio

An exact proportion between two quantities, always in lowest terms.

#### of

Creates a ratio from two integers, each one an `int` or a text.

```php
Ratio::of(antecedent: 32, consequent: 18)->toString(); # 16:9
```

Raises `NumberNotWellFormed` when a term is not a number, `InexactConversion` when it is not an integer, and
`DivisionByZero` when the consequent is zero.

#### from

Reads the two terms from one text, with the same exceptions as [of](#of-3).

```php
Ratio::from(value: '16:9')->consequent()->toString(); # 9
```

#### between

Creates the ratio of two numbers of any type. Use it for decimals and fractions.

```php
Ratio::between(antecedent: BigDecimal::of(value: '1.5'), consequent: BigInteger::of(value: 2))->toString(); # 3:4
```

Raises `DivisionByZero` when the consequent is zero.

#### applyTo

Multiplies a number of any type by the ratio. The result is a [BigRational](#bigrational).

```php
$ratio = Ratio::of(antecedent: 16, consequent: 9);
$ratio->applyTo(amount: BigDecimal::of(value: '4.5'))->toString(); # 8
```

#### inverted

Exchanges the two terms.

```php
Ratio::of(antecedent: 16, consequent: 9)->inverted()->toString(); # 9:16
```

Raises `DivisionByZero` when the antecedent is zero.

#### toPercentage

Returns the equivalent [Percentage](#percentage), rounded to a scale.

```php
$ratio = Ratio::of(antecedent: 16, consequent: 9);
$ratio->toPercentage(scale: 2, rounding: RoundingMode::HalfEven)->toString(); # 177.78%
```

#### Reading a ratio

| Method            | Returns                                       | For `16:9` |
|-------------------|-----------------------------------------------|------------|
| `antecedent()`    | The first term, a `BigInteger` with the sign. | `16`       |
| `consequent()`    | The second term, a positive `BigInteger`.     | `9`        |
| `toBigRational()` | The proportion as a fraction.                 | `16/9`     |
| `toString()`      | The text.                                     | `16:9`     |

### BigInteger

An integer of any size.

#### of

Creates an integer from a text or an `int`. A fraction of zeros is accepted. `fromString` does the same and takes only a
text. `zero` and `one` create `0` and `1`.

```php
BigInteger::of(value: '9007199254740993')->toString(); # 9007199254740993
BigInteger::of(value: '5.00')->toString();             # 5
```

Raises `NumberNotWellFormed` when the text is not a number, and `InexactConversion` when it has a fraction, as in
`5.10`.

#### fromBase and toBase

Read and write an integer in a base from 2 to 36. The letters can be upper or lower case when read, and are lower case
when written.

```php
BigInteger::fromBase(base: 16, value: 'FF')->toString(); # 255
BigInteger::of(value: 255)->toBase(base: 2);             # 11111111
```

Both raise `BaseOutOfRange` for another base. `fromBase` raises `NumberNotWellFormed` when a character is not a digit of
the base.

#### plus, minus, and multipliedBy

Calculate with another integer, exactly.

```php
$number = BigInteger::of(value: '9007199254740993');
$number->plus(addend: BigInteger::one())->toString();   # 9007199254740994
$number->multipliedBy(multiplier: $number)->toString(); # 81129638414606699710187514626049
```

#### Dividing integers

Every method raises `DivisionByZero` when its argument is zero.

| Method                | Returns                                                         | `-7` by `3` |
|-----------------------|-----------------------------------------------------------------|-------------|
| `dividedBy(divisor:)` | The exact fraction, a [BigRational](#bigrational).              | `-7/3`      |
| `quotient(divisor:)`  | The integer result, truncated toward zero.                      | `-2`        |
| `remainder(divisor:)` | What is left after `quotient`. It has the sign of the dividend. | `-1`        |
| `modulo(modulus:)`    | The remainder that is never negative.                           | `2`         |

```php
$number = BigInteger::of(value: -7);
$number->remainder(divisor: BigInteger::of(value: 3))->toString(); # -1
$number->modulo(modulus: BigInteger::of(value: 3))->toString();    # 2
```

Use `modulo` for positions that go around, such as hours in a clock or slots in a table.

#### power

Multiplies the integer by itself, with the same exceptions as the [power](#power) of a decimal.

```php
BigInteger::of(value: 2)->power(exponent: 100)->toString(); # 1267650600228229401496703205376
```

#### squareRoot

Returns the square root without its fraction.

```php
BigInteger::of(value: 17)->squareRoot()->toString(); # 4
```

Raises `NegativeRoot` when the integer is negative.

#### greatestCommonDivisor

Returns the largest integer that divides both. It is never negative.

```php
BigInteger::of(value: -12)->greatestCommonDivisor(other: BigInteger::of(value: 18))->toString(); # 6
```

#### isEven and isOdd

Tell whether the integer is divisible by two, or not.

```php
BigInteger::of(value: 42)->isEven(); # true
BigInteger::of(value: 42)->isOdd();  # false
```

#### Converting an integer

| Method            | Returns                                                     |
|-------------------|-------------------------------------------------------------|
| `toString()`      | The digits.                                                 |
| `toInt()`         | A PHP `int`. Raises `IntegerOverflow` when it does not fit. |
| `toBigDecimal()`  | A `BigDecimal` with scale 0.                                |
| `toBigRational()` | A `BigRational` with denominator one.                       |

### Comparing

`BigDecimal`, `BigInteger`, and `BigRational` implement the `Number` interface, and compare exactly with each other. A
function can receive a `Number` and work with any of them.

**Do not use `==`, `<`, `>`, `max()`, `min()`, or `sort()` on these objects.** PHP compares their inner fields, or reads
them as floats when the other side is a text, and gives wrong answers without a warning.

#### isEqualTo

Tells whether two numbers have the same value, whatever the scale and the type. Use it to compare prices.

```php
BigDecimal::of(value: '5.00')->isEqualTo(other: BigDecimal::of(value: '5.0')); # true
BigDecimal::of(value: '5.00')->isEqualTo(other: BigInteger::of(value: 5));     # true
```

#### compareTo

Returns a negative number, zero, or a positive number, when this number is below, equal to, or above the other. It is
ready for `usort`.

```php
$prices = [BigDecimal::of(value: '10'), BigDecimal::of(value: '9.5')];
usort($prices, static fn(BigDecimal $left, BigDecimal $right): int => $left->compareTo(other: $right));
$prices[0]->toString(); # 9.5
```

#### Other comparisons

| Method                           | True when the number is          |
|----------------------------------|----------------------------------|
| `isLessThan(other:)`             | Below the other.                 |
| `isLessThanOrEqualTo(other:)`    | Below the other, or equal to it. |
| `isGreaterThan(other:)`          | Above the other.                 |
| `isGreaterThanOrEqualTo(other:)` | Above the other, or equal to it. |
| `isZero()`                       | Zero, at any scale.              |
| `isNegative()`                   | Below zero.                      |
| `isPositive()`                   | Above zero.                      |

```php
BigDecimal::of(value: '0.5')->isGreaterThan(other: BigRational::of(value: '1/3')); # true
```

#### equals and hashCode

`equals` tells whether two objects of the same type have the same digits and the same scale. `hashCode` returns a text
that is the same when they are equal, so it can be the key of an array.

```php
BigDecimal::of(value: '5.00')->equals(other: BigDecimal::of(value: '5.0'));  # false
BigRational::of(value: '6/8')->equals(other: BigRational::of(value: '3/4')); # true
```

Passing another type to `equals` is a `TypeError`.

#### Percentages and ratios

They are not a `Number`, since a rate is not added to an amount. `Percentage` has every method of this topic, and
compares only with another `Percentage`. `Ratio` has `compareTo`, `equals`, and `hashCode`.

```php
Percentage::of(value: '10')->isEqualTo(other: Percentage::of(value: '10.0')); # true
Percentage::of(value: '10')->equals(other: Percentage::of(value: '10.0'));    # false
```

### Serializing

A number is written as a text. A JSON number would lose digits in readers that use floats, such as JavaScript.

#### JSON

`json_encode` writes the text of `toString`, and `BigDecimals` as a list of texts.

```php
json_encode(['price' => BigDecimal::of(value: '1.50'), 'tax' => Percentage::of(value: '12.5')]);
# {"price":"1.50","tax":"12.5%"}
```

Each of these types also has `toJson`, which returns the same JSON as text.

```php
Percentage::of(value: '12.5')->toJson(); # "12.5%"
```

#### Mapper

[tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) writes the same form and reads it back. It is a separate
package, installed with `composer require tiny-blocks/mapper`. Reading `BigDecimals` needs the mapper 3.4 or later.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\BigDecimals;
use TinyBlocks\Math\Percentage;

final readonly class Invoice
{
    public function __construct(
        public BigDecimal $amount,
        public Percentage $discount,
        public BigDecimals $installments
    ) {
    }
}

$mapper = Mapper::create();
$source = '{"amount":"10.50","discount":"12.5%","installments":["5.25","5.25"]}';
$invoice = $mapper->toObject(type: Invoice::class, source: $source);

$invoice->installments->sum()->toString(); # 10.50
$mapper->toJson(source: $invoice);
# {"amount":"10.50","discount":"12.5%","installments":["5.25","5.25"]}
```

A JSON number such as `10.5` may have lost digits already, so it raises
`TinyBlocks\Mapper\Exceptions\UnmappableSource`. A text that is not a number raises `NumberNotWellFormed`.

An object of your own that holds only one of these values, such as a `Price` with one `BigDecimal`, is written as the
text alone when it is a property of another object.

### Calculation backend

The library calculates with native integers while the digits of a number fit one, about 18 digits. Beyond that, it uses
`bcmath` when the extension is loaded, and pure PHP when it is not. The results are the same in every case. Install the
extension on hosts that use very large numbers.

#### Calculators

Controls which backend the process uses.

| Method                  | Result                                                                                 |
|-------------------------|----------------------------------------------------------------------------------------|
| `active()`              | The backend in use. It is chosen the first time a number does not fit an integer.      |
| `register(calculator:)` | Replaces the backend for the whole process. Call it once, when the application starts. |
| `reset()`               | Returns to the automatic choice.                                                       |

In this example, `GmpCalculator` is a class of your own:

```php
Calculators::register(calculator: new GmpCalculator());
```

`register` raises `CalculatorNotAvailable` when `isAvailable` of the backend is `false`. `active` raises it when neither
`bcmath` nor 64-bit integers are present.

#### Calculator

The interface to implement for another engine. Every operand is an integer as text, such as `-1999`, without leading
zeros. The library handles the scale, so a backend changes the speed and never the result.

| Method                                              | Must return                                              |
|-----------------------------------------------------|----------------------------------------------------------|
| `add(string $left, string $right)`                  | The sum.                                                 |
| `subtract(string $minuend, string $subtrahend)`     | The difference.                                          |
| `multiply(string $left, string $right)`             | The product.                                             |
| `quotient(string $numerator, string $denominator)`  | Truncated toward zero. Raises `DivisionByZero`.          |
| `remainder(string $numerator, string $denominator)` | With the sign of the numerator. Raises `DivisionByZero`. |
| `power(string $base, int $exponent)`                | The power. Raises `NegativeExponent`.                    |
| `squareRoot(string $radicand)`                      | Truncated toward zero. Raises `NegativeRoot`.            |
| `compare(string $left, string $right)`              | Exactly `-1`, `0`, or `1`.                               |
| `isAvailable()`                                     | Whether the backend can run in this process.             |

## FAQ

### 01. Why does division return a BigRational and not a BigDecimal?

Many divisions have no exact decimal, such as `1 / 3`. A fraction is always exact, so nothing is rounded without your
decision. Call [toDecimal](#todecimal) when you need the decimal, or divide with [dividedToScale](#dividedtoscale) when
the division is the last step.

### 02. When should I round?

Once, at the end, when you show or store the value. Each extra rounding adds an error. For money, the scale is the
number of fraction digits of the currency, which `Currency::getFractionDigits()` of
[tiny-blocks/currency](https://github.com/tiny-blocks/currency) returns.

### 03. Why are 5.0 and 5.00 not always equal?

They have the same value, but the scale is part of a decimal, because `5.00` also says that cents are counted.
[isEqualTo](#isequalto) compares only the value, and [equals](#equals-and-hashcode) compares the whole object.

## License

**Math** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
