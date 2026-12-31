# Math

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/math/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [BigDecimal](#bigdecimal)
    + [BigInteger](#biginteger)
    + [BigRational](#bigrational)
    + [Number](#number)
    + [Percentage](#percentage)
    + [Ratio](#ratio)
    + [BigDecimals](#bigdecimals)
    + [RoundingMode](#roundingmode)
    + [Calculators](#calculators)
    + [Calculator](#calculator)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

[Math](https://tiny-blocks.github.io/math/) offers arbitrary-precision numbers for PHP, where arithmetic is exact and
rounding is explicit. A PHP `float` cannot hold a value such as `0.1` exactly, so sums and prices drift. The library has
decimals, integers, fractions, percentages, and ratios that keep every digit.

Rounding happens only where you ask for it, by naming a scale and a rounding mode. There is no global precision setting
and no default rounding mode. Amounts here have no currency. For currency codes and their fraction digits, use
[tiny-blocks/currency](https://github.com/tiny-blocks/currency).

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

The exceptions are in `TinyBlocks\Math\Exceptions`. All of them implement `MathFailure`, so one `catch` of this
interface covers the library.

### BigDecimal

A decimal number of any size, for prices and measures. Its scale is the number of digits after the decimal point, from 0
to 10000. In every type, a method whose argument or result needs a scale outside this range raises `ScaleOutOfRange`.

It is a [Number](#number), and has the methods of that interface too.

#### BigDecimal::of

Creates a decimal from a text or an `int`. The trailing zeros are kept, since they are part of the scale.

```php
BigDecimal::of(value: '1.50')->toString();   # 1.50
BigDecimal::of(value: '1.5e-3')->toString(); # 0.0015
```

Under strict types, a `float` is a `TypeError`. **Without strict types, PHP cuts the float to an integer before the
library sees it, so `19.99` becomes `19`.**

Raises `NumberNotWellFormed` when the text is not a number, or when its exponent is beyond 10000. Spaces and thousands
separators are not accepted.

#### BigDecimal::fromString

Creates a decimal from a text only, by the rules of [BigDecimal::of](#bigdecimalof).

```php
BigDecimal::fromString(value: '1.50')->toString(); # 1.50
```

#### BigDecimal::fromFloat

Creates a decimal from a `float`, for when a float is all you have. It gives the shortest decimal that PHP reads back as
the same float.

```php
BigDecimal::fromFloat(value: 0.1)->toString();       # 0.1
BigDecimal::fromFloat(value: 0.1 + 0.2)->toString(); # 0.30000000000000004
```

As the second line shows, a digit that the float has already lost does not come back. Prefer a text whenever there is
one.

Raises `NumberNotWellFormed` for `NAN` and for an infinite value.

#### BigDecimal::ofUnscaledValue

Creates a decimal from its digits without the decimal point and its scale. Use it for amounts stored in cents.

```php
BigDecimal::ofUnscaledValue(scale: 2, unscaled: BigInteger::of(value: 1999))->toString(); # 19.99
```

#### BigDecimal::zero

Creates the decimal `0`.

```php
BigDecimal::zero()->toString(); # 0
```

#### BigDecimal::one

Creates the decimal `1`.

```php
BigDecimal::one()->toString(); # 1
```

#### BigDecimal::plus

Adds another decimal, exactly. The result has the larger of the two scales.

```php
BigDecimal::of(value: '1.50')->plus(addend: BigDecimal::of(value: '2.255'))->toString(); # 3.755
```

#### BigDecimal::minus

Subtracts another decimal, exactly. The result has the larger of the two scales.

```php
BigDecimal::of(value: '1.50')->minus(subtrahend: BigDecimal::of(value: '2.255'))->toString(); # -0.755
```

#### BigDecimal::multipliedBy

Multiplies by another decimal, exactly. The scale of the result is the sum of the two.

```php
BigDecimal::of(value: '1.50')->multipliedBy(multiplier: BigDecimal::of(value: '2.255'))->toString(); # 3.38250
```

#### BigDecimal::dividedBy

Divides by another decimal. The result is an exact fraction, a [BigRational](#bigrational), so nothing is lost until you
choose a scale.

```php
$share = BigDecimal::of(value: '100.00')->dividedBy(divisor: BigDecimal::of(value: 3));
$share->toString();                                                        # 100/3
$share->toDecimal(scale: 2, rounding: RoundingMode::HalfEven)->toString(); # 33.33
```

Raises `DivisionByZero` when the divisor is zero. It extends `DivisionByZeroError`, so `catch (Exception)` does not
catch it, and `catch (MathFailure)` does.

#### BigDecimal::dividedToScale

Divides by another decimal and rounds the result once, to a scale. Use it for the last step of a calculation, and
[BigDecimal::dividedBy](#bigdecimaldividedby) when the result goes into another one.

```php
$amount = BigDecimal::of(value: '100.00');
$divisor = BigDecimal::of(value: 3);
$amount->dividedToScale(scale: 2, divisor: $divisor, rounding: RoundingMode::HalfEven)->toString(); # 33.33
```

Raises `DivisionByZero` when the divisor is zero.

#### BigDecimal::power

Multiplies the decimal by itself, exactly. The scale is multiplied by the exponent.

```php
BigDecimal::of(value: '1.05')->power(exponent: 3)->toString(); # 1.157625
```

Raises `NegativeExponent` when the exponent is negative. For that, convert it to a [BigRational](#bigrational) first.
Raises `ExponentOutOfRange` when the exponent is beyond 2147483647.

#### BigDecimal::squareRoot

Returns the square root, rounded to a scale.

```php
BigDecimal::of(value: 2)->squareRoot(scale: 4, rounding: RoundingMode::HalfEven)->toString(); # 1.4142
```

Raises `NegativeRoot` when the decimal is negative.

#### BigDecimal::allocate

Splits the amount among weights, for shared costs. The parts come in the order of the weights, each one with the scale
you name, and always add up to the amount.

```php
$parts = BigDecimal::of(value: '99.99')->allocate(scale: 2, weights: BigDecimals::of('70', '20', '10'));
json_encode($parts);       # ["69.99","20.00","10.00"]
$parts->sum()->toString(); # 99.99
```

Each share is first rounded toward negative infinity. The cents left over go, one by one, to the parts that lost the
most, and to the first one in a tie. A weight can be zero, and its part is then zero.

Raises `InexactConversion` when the amount has more digits than the scale, `NegativeWeight` when a weight is negative,
and `DivisionByZero` when all the weights are zero or there are none.

#### BigDecimal::split

Splits the amount into equal parts, for installments. The cents left over go, one by one, to the first parts.

```php
json_encode(BigDecimal::of(value: '100.00')->split(parts: 3, scale: 2)); # ["33.34","33.33","33.33"]
```

Raises `PartsOutOfRange` when there is less than one part, and `InexactConversion` when the amount has more digits than
the scale.

#### BigDecimal::toScale

Changes the number of digits after the decimal point. It rounds by the [mode](#roundingmode) when digits are dropped,
and adds zeros when there are more.

```php
$amount = BigDecimal::of(value: '2.345');
$amount->toScale(scale: 2, rounding: RoundingMode::HalfUp)->toString(); # 2.35
$amount->toScale(scale: 4, rounding: RoundingMode::HalfUp)->toString(); # 2.3450
```

#### BigDecimal::toScaleExact

Changes the scale without rounding. Use it to refuse an amount with more digits than the currency has.

```php
BigDecimal::of(value: '1.500')->toScaleExact(scale: 2)->toString(); # 1.50
```

Raises `InexactConversion` when a digit other than zero would be dropped.

#### BigDecimal::withoutTrailingZeros

Reduces the scale to the smallest one that keeps the value.

```php
BigDecimal::of(value: '100.500')->withoutTrailingZeros()->toString(); # 100.5
```

#### BigDecimal::scale

Returns the number of digits after the decimal point.

```php
BigDecimal::of(value: '-12.75')->scale(); # 2
```

#### BigDecimal::unscaledValue

Returns the digits without the decimal point, as a [BigInteger](#biginteger).

```php
BigDecimal::of(value: '-12.75')->unscaledValue()->toString(); # -1275
```

#### BigDecimal::integralPart

Returns the part before the decimal point, as a [BigInteger](#biginteger).

```php
BigDecimal::of(value: '-12.75')->integralPart()->toString(); # -12
```

#### BigDecimal::fractionalPart

Returns the part after the decimal point, as a decimal that keeps the sign.

```php
BigDecimal::of(value: '-12.75')->fractionalPart()->toString(); # -0.75
```

#### BigDecimal::equals

Tells whether another decimal has the same digits and the same scale. To compare only the value, use
[Number::isEqualTo](#numberisequalto).

```php
BigDecimal::of(value: '5.00')->equals(other: BigDecimal::of(value: '5.0')); # false
```

#### BigDecimal::toBigInteger

Converts to a [BigInteger](#biginteger).

```php
BigDecimal::of(value: '5.00')->toBigInteger()->toString(); # 5
```

Raises `InexactConversion` when there is a fraction.

#### BigDecimal::toFloat

Converts to the nearest `float`, which may lose digits.

```php
BigDecimal::of(value: '19.99')->toFloat(); # 19.99
```

Raises `IntegerOverflow` when the number does not fit a `float`.

#### BigDecimal::toJson

Returns the number as JSON text, the same that `json_encode` writes.

```php
BigDecimal::of(value: '1.50')->toJson(); # "1.50"
```

### BigInteger

An integer of any size, for counters, identifiers, and modular arithmetic.

It is a [Number](#number), and has the methods of that interface too.

#### BigInteger::of

Creates an integer from a text or an `int`. A fraction of zeros is accepted.

```php
BigInteger::of(value: '9007199254740993')->toString(); # 9007199254740993
BigInteger::of(value: '5.00')->toString();             # 5
```

Raises `NumberNotWellFormed` when the text is not a number, and `InexactConversion` when it has a fraction, as in
`5.10`.

#### BigInteger::fromString

Creates an integer from a text only, by the rules of [BigInteger::of](#bigintegerof).

```php
BigInteger::fromString(value: '42')->toString(); # 42
```

#### BigInteger::fromBase

Creates an integer from a text in a base from 2 to 36. The letters can be upper or lower case.

```php
BigInteger::fromBase(base: 16, value: 'FF')->toString(); # 255
```

Raises `BaseOutOfRange` for another base, and `NumberNotWellFormed` when a character is not a digit of the base.

#### BigInteger::zero

Creates the integer `0`.

```php
BigInteger::zero()->toString(); # 0
```

#### BigInteger::one

Creates the integer `1`.

```php
BigInteger::one()->toString(); # 1
```

#### BigInteger::plus

Adds another integer.

```php
BigInteger::of(value: '9007199254740993')->plus(addend: BigInteger::one())->toString(); # 9007199254740994
```

#### BigInteger::minus

Subtracts another integer.

```php
BigInteger::of(value: 5)->minus(subtrahend: BigInteger::of(value: 8))->toString(); # -3
```

#### BigInteger::multipliedBy

Multiplies by another integer.

```php
$number = BigInteger::of(value: '9007199254740993');
$number->multipliedBy(multiplier: $number)->toString(); # 81129638414606699710187514626049
```

#### BigInteger::dividedBy

Divides by another integer. The result is an exact fraction, a [BigRational](#bigrational).

```php
BigInteger::of(value: -7)->dividedBy(divisor: BigInteger::of(value: 3))->toString(); # -7/3
```

Raises `DivisionByZero` when the divisor is zero.

#### BigInteger::quotient

Returns the integer result of a division, truncated toward zero.

```php
BigInteger::of(value: -7)->quotient(divisor: BigInteger::of(value: 3))->toString(); # -2
```

Raises `DivisionByZero` when the divisor is zero.

#### BigInteger::remainder

Returns what is left after [BigInteger::quotient](#bigintegerquotient). It has the sign of the dividend.

```php
BigInteger::of(value: -7)->remainder(divisor: BigInteger::of(value: 3))->toString(); # -1
```

Raises `DivisionByZero` when the divisor is zero.

#### BigInteger::modulo

Returns the remainder that is never negative. Use it for positions that go around, such as hours in a clock or slots in
a table.

```php
BigInteger::of(value: -7)->modulo(modulus: BigInteger::of(value: 3))->toString(); # 2
```

Raises `DivisionByZero` when the modulus is zero.

#### BigInteger::power

Multiplies the integer by itself.

```php
BigInteger::of(value: 2)->power(exponent: 100)->toString(); # 1267650600228229401496703205376
```

Raises `NegativeExponent` when the exponent is negative, and `ExponentOutOfRange` when it is beyond 2147483647.

#### BigInteger::squareRoot

Returns the square root without its fraction.

```php
BigInteger::of(value: 17)->squareRoot()->toString(); # 4
```

Raises `NegativeRoot` when the integer is negative.

#### BigInteger::greatestCommonDivisor

Returns the largest integer that divides both. It is never negative.

```php
BigInteger::of(value: -12)->greatestCommonDivisor(other: BigInteger::of(value: 18))->toString(); # 6
```

#### BigInteger::isEven

Tells whether the integer is divisible by two.

```php
BigInteger::of(value: 42)->isEven(); # true
```

#### BigInteger::isOdd

Tells whether the integer is not divisible by two.

```php
BigInteger::of(value: 42)->isOdd(); # false
```

#### BigInteger::equals

Tells whether another `BigInteger` has the same value.

```php
BigInteger::of(value: '5.00')->equals(other: BigInteger::of(value: 5)); # true
```

#### BigInteger::toBase

Writes the integer in a base from 2 to 36, with lower case letters.

```php
BigInteger::of(value: 255)->toBase(base: 2); # 11111111
```

Raises `BaseOutOfRange` for another base.

#### BigInteger::toInteger

Converts to a PHP `int`.

```php
BigInteger::of(value: '42')->toInteger(); # 42
```

Raises `IntegerOverflow` when the number does not fit an `int`.

#### BigInteger::toBigDecimal

Converts to a [BigDecimal](#bigdecimal) with scale 0.

```php
BigInteger::of(value: 42)->toBigDecimal()->scale(); # 0
```

#### BigInteger::toJson

Returns the number as JSON text, the same that `json_encode` writes.

```php
BigInteger::of(value: 42)->toJson(); # "42"
```

### BigRational

An exact fraction, such as the result of a division. It is always in lowest terms.

It is a [Number](#number), and has the methods of that interface too.

#### BigRational::of

Creates a fraction from a text or an `int`.

```php
BigRational::of(value: '6/8')->toString();  # 3/4
BigRational::of(value: '0.75')->toString(); # 3/4
```

Raises `NumberNotWellFormed` when the text is not a number or a fraction, `InexactConversion` when a term of the
fraction is not an integer, as in `1.5/2`, and `DivisionByZero` when the denominator is zero.

#### BigRational::fromString

Creates a fraction from a text only, by the rules of [BigRational::of](#bigrationalof).

```php
BigRational::fromString(value: '6/8')->toString(); # 3/4
```

#### BigRational::ofFraction

Creates a fraction from two integers.

```php
BigRational::ofFraction(numerator: BigInteger::of(value: 6), denominator: BigInteger::of(value: -8))->toString(); # -3/4
```

Raises `DivisionByZero` when the denominator is zero.

#### BigRational::zero

Creates the fraction `0`.

```php
BigRational::zero()->toString(); # 0
```

#### BigRational::one

Creates the fraction `1`.

```php
BigRational::one()->toString(); # 1
```

#### BigRational::plus

Adds another fraction.

```php
BigRational::of(value: '1/2')->plus(addend: BigRational::of(value: '1/3'))->toString(); # 5/6
```

#### BigRational::minus

Subtracts another fraction.

```php
BigRational::of(value: '1/2')->minus(subtrahend: BigRational::of(value: '1/3'))->toString(); # 1/6
```

#### BigRational::multipliedBy

Multiplies by another fraction.

```php
BigRational::of(value: '1/2')->multipliedBy(multiplier: BigRational::of(value: '2/3'))->toString(); # 1/3
```

#### BigRational::dividedBy

Divides by another fraction.

```php
BigRational::of(value: '1/2')->dividedBy(divisor: BigRational::of(value: '1/3'))->toString(); # 3/2
```

Raises `DivisionByZero` when the divisor is zero.

#### BigRational::power

Multiplies the fraction by itself. Unlike the other types, it accepts a negative exponent.

```php
BigRational::of(value: '3/4')->power(exponent: 2)->toString();  # 9/16
BigRational::of(value: '3/4')->power(exponent: -2)->toString(); # 16/9
```

Raises `DivisionByZero` when zero has a negative exponent, and `ExponentOutOfRange` when the exponent is beyond
2147483647, with any sign.

#### BigRational::reciprocal

Exchanges the numerator and the denominator.

```php
BigRational::of(value: '3/4')->reciprocal()->toString(); # 4/3
```

Raises `DivisionByZero` when the fraction is zero.

#### BigRational::numerator

Returns the term above the line, as a [BigInteger](#biginteger) with the sign.

```php
BigRational::of(value: '-6/8')->numerator()->toString(); # -3
```

#### BigRational::denominator

Returns the term below the line, as a [BigInteger](#biginteger) that is always positive.

```php
BigRational::of(value: '-6/8')->denominator()->toString(); # 4
```

#### BigRational::hasTerminatingDecimal

Tells whether the digits of the decimal end.

```php
BigRational::of(value: '1/3')->hasTerminatingDecimal(); # false
```

#### BigRational::equals

Tells whether another `BigRational` has the same value.

```php
BigRational::of(value: '6/8')->equals(other: BigRational::of(value: '3/4')); # true
```

#### BigRational::toDecimal

Converts to a [BigDecimal](#bigdecimal) rounded to a scale.

```php
BigRational::of(value: '2/3')->toDecimal(scale: 4, rounding: RoundingMode::HalfUp)->toString(); # 0.6667
```

#### BigRational::toDecimalExact

Converts to a [BigDecimal](#bigdecimal) without rounding, at the smallest scale that holds the value.

```php
BigRational::of(value: '3/4')->toDecimalExact()->toString(); # 0.75
```

Raises `NonTerminatingDecimal` when the digits repeat forever. No scale solves this, so use
[BigRational::toDecimal](#bigrationaltodecimal).

#### BigRational::toBigInteger

Converts to a [BigInteger](#biginteger).

```php
BigRational::of(value: '6/3')->toBigInteger()->toString(); # 2
```

Raises `InexactConversion` when the denominator is not one.

#### BigRational::toFloat

Converts to the nearest `float`, which may lose digits.

```php
BigRational::of(value: '3/4')->toFloat(); # 0.75
```

Raises `IntegerOverflow` when the number does not fit a `float`.

#### BigRational::toJson

Returns the fraction as JSON text, the same that `json_encode` writes.

```php
BigRational::of(value: '6/8')->toJson(); # "3\/4"
```

### Number

The interface of [BigDecimal](#bigdecimal), [BigInteger](#biginteger), and [BigRational](#bigrational). A function can
receive a `Number` and work with any of them, and they compare exactly with each other.

**Do not use `==`, `<`, `>`, `max()`, `min()`, or `sort()` on these objects.** PHP compares their inner fields, or reads
them as floats when the other side is a text, and gives wrong answers without a warning.

#### Number::negated

Returns the opposite number. The scale stays.

```php
BigDecimal::of(value: '-1.50')->negated()->toString(); # 1.50
```

#### Number::absolute

Returns the number without its sign. The scale stays.

```php
BigDecimal::of(value: '-1.50')->absolute()->toString(); # 1.50
```

#### Number::isZero

Tells whether the number is zero, at any scale.

```php
BigDecimal::of(value: '0.00')->isZero(); # true
```

#### Number::isNegative

Tells whether the number is below zero.

```php
BigInteger::of(value: -7)->isNegative(); # true
```

#### Number::isPositive

Tells whether the number is above zero.

```php
BigInteger::zero()->isPositive(); # false
```

#### Number::isEqualTo

Tells whether two numbers have the same value, whatever the scale and the type. Use it to compare prices.

```php
BigDecimal::of(value: '5.00')->isEqualTo(other: BigDecimal::of(value: '5.0')); # true
BigDecimal::of(value: '5.00')->isEqualTo(other: BigInteger::of(value: 5));     # true
```

#### Number::isLessThan

Tells whether the number is below another.

```php
BigDecimal::of(value: '0.5')->isLessThan(other: BigRational::of(value: '1/3')); # false
```

#### Number::isLessThanOrEqualTo

Tells whether the number is below another, or equal to it.

```php
BigDecimal::of(value: '0.5')->isLessThanOrEqualTo(other: BigRational::of(value: '1/2')); # true
```

#### Number::isGreaterThan

Tells whether the number is above another.

```php
BigDecimal::of(value: '0.5')->isGreaterThan(other: BigRational::of(value: '1/3')); # true
```

#### Number::isGreaterThanOrEqualTo

Tells whether the number is above another, or equal to it.

```php
BigDecimal::of(value: '0.5')->isGreaterThanOrEqualTo(other: BigInteger::one()); # false
```

#### Number::compareTo

Returns a negative number, zero, or a positive number, when this number is below, equal to, or above another. It is
ready for `usort`.

```php
$prices = [BigDecimal::of(value: '10'), BigDecimal::of(value: '9.5')];
usort($prices, static fn(BigDecimal $left, BigDecimal $right): int => $left->compareTo(other: $right));
$prices[0]->toString(); # 9.5
```

#### Number::hashCode

Returns a text that is the same when two objects are equal by `equals`, so it can be the key of an array.

```php
BigInteger::of(value: '5.00')->hashCode() === BigInteger::of(value: 5)->hashCode(); # true
```

#### Number::toBigRational

Converts to a [BigRational](#bigrational), exactly.

```php
BigDecimal::of(value: '0.75')->toBigRational()->toString(); # 3/4
```

#### Number::toString

Returns the number as text, with its trailing zeros and never in scientific notation. A cast to `string` gives the same.

```php
BigDecimal::of(value: '1.5e3')->toString(); # 1500
```

### Percentage

A rate per hundred, for discounts, taxes, and growth, so `'12.5'` means 12.5%. Rates below zero and above one hundred
are valid.

It is not a [Number](#number), since a rate is not added to an amount, and it compares only with another `Percentage`.

#### Percentage::of

Creates a percentage from a text or an `int`. The percent sign is optional.

```php
Percentage::of(value: '12.5')->toString();  # 12.5%
Percentage::of(value: '12.5%')->toString(); # 12.5%
```

Raises `NumberNotWellFormed` when the text is not a number.

#### Percentage::fromString

Creates a percentage from a text only, by the rules of [Percentage::of](#percentageof).

```php
Percentage::fromString(value: '12.5%')->toString(); # 12.5%
```

#### Percentage::fromRatio

Creates a percentage from a [Ratio](#ratio), rounded to a scale.

```php
$third = Ratio::of(antecedent: 1, consequent: 3);
Percentage::fromRatio(ratio: $third, scale: 2, rounding: RoundingMode::HalfEven)->toString(); # 33.33%
```

#### Percentage::zero

Creates the percentage `0%`.

```php
Percentage::zero()->toString(); # 0%
```

#### Percentage::applyTo

Returns the percentage of an amount. The result is exact, so round it at the end.

```php
Percentage::of(value: '12.5')->applyTo(amount: BigDecimal::of(value: '19.99'))->toString(); # 2.49875
```

#### Percentage::increase

Returns the amount plus the percentage.

```php
Percentage::of(value: '12.5')->increase(amount: BigDecimal::of(value: '19.99'))->toString(); # 22.48875
```

#### Percentage::decrease

Returns the amount minus the percentage.

```php
Percentage::of(value: '12.5')->decrease(amount: BigDecimal::of(value: '19.99'))->toString(); # 17.49125
```

#### Percentage::rate

Returns the factor that multiplies an amount, as a [BigDecimal](#bigdecimal).

```php
Percentage::of(value: '12.5')->rate()->toString(); # 0.125
```

#### Percentage::isZero

Tells whether the percentage is zero, at any scale.

```php
Percentage::of(value: '0.0')->isZero(); # true
```

#### Percentage::isNegative

Tells whether the percentage is below zero.

```php
Percentage::of(value: '-5')->isNegative(); # true
```

#### Percentage::isPositive

Tells whether the percentage is above zero.

```php
Percentage::of(value: '-5')->isPositive(); # false
```

#### Percentage::isEqualTo

Tells whether two percentages have the same value, whatever the scale.

```php
Percentage::of(value: '10')->isEqualTo(other: Percentage::of(value: '10.0')); # true
```

#### Percentage::isLessThan

Tells whether the percentage is below another.

```php
Percentage::of(value: '10')->isLessThan(other: Percentage::of(value: '12.5')); # true
```

#### Percentage::isLessThanOrEqualTo

Tells whether the percentage is below another, or equal to it.

```php
Percentage::of(value: '10')->isLessThanOrEqualTo(other: Percentage::of(value: '10.0')); # true
```

#### Percentage::isGreaterThan

Tells whether the percentage is above another.

```php
Percentage::of(value: '10')->isGreaterThan(other: Percentage::of(value: '12.5')); # false
```

#### Percentage::isGreaterThanOrEqualTo

Tells whether the percentage is above another, or equal to it.

```php
Percentage::of(value: '10')->isGreaterThanOrEqualTo(other: Percentage::of(value: '12.5')); # false
```

#### Percentage::compareTo

Returns a negative number, zero, or a positive number, when this percentage is below, equal to, or above another.

```php
Percentage::of(value: '10')->compareTo(other: Percentage::of(value: '10.0')); # 0
```

#### Percentage::equals

Tells whether another percentage has the same digits and the same scale. To compare only the value, use
[Percentage::isEqualTo](#percentageisequalto).

```php
Percentage::of(value: '10')->equals(other: Percentage::of(value: '10.0')); # false
```

#### Percentage::hashCode

Returns a text that is the same when two percentages are equal by [Percentage::equals](#percentageequals).

```php
Percentage::of(value: '10')->hashCode() === Percentage::of(value: '10%')->hashCode(); # true
```

#### Percentage::toRatio

Converts to the equivalent [Ratio](#ratio).

```php
Percentage::of(value: '12.5')->toRatio()->toString(); # 1:8
```

#### Percentage::toJson

Returns the percentage as JSON text, the same that `json_encode` writes.

```php
Percentage::of(value: '12.5')->toJson(); # "12.5%"
```

#### Percentage::toString

Returns the percentage as text, with the percent sign. A cast to `string` gives the same.

```php
Percentage::of(value: '12.50')->toString(); # 12.50%
```

### Ratio

An exact proportion between two quantities, such as `16:9`. It is always in lowest terms.

#### Ratio::of

Creates a ratio from two integers, each one an `int` or a text.

```php
Ratio::of(antecedent: 32, consequent: 18)->toString(); # 16:9
```

Raises `NumberNotWellFormed` when a term is not a number, `InexactConversion` when it is not an integer, and
`DivisionByZero` when the consequent is zero.

#### Ratio::from

Creates a ratio from one text with the two terms, with the same exceptions as [Ratio::of](#ratioof).

```php
Ratio::from(value: '32:18')->toString(); # 16:9
```

#### Ratio::between

Creates the ratio of two numbers of any type. Use it for decimals and fractions.

```php
Ratio::between(antecedent: BigDecimal::of(value: '1.5'), consequent: BigInteger::of(value: 2))->toString(); # 3:4
```

Raises `DivisionByZero` when the consequent is zero.

#### Ratio::applyTo

Multiplies a number of any type by the ratio. The result is a [BigRational](#bigrational).

```php
Ratio::of(antecedent: 16, consequent: 9)->applyTo(amount: BigDecimal::of(value: '4.5'))->toString(); # 8
```

#### Ratio::inverted

Exchanges the two terms.

```php
Ratio::of(antecedent: 16, consequent: 9)->inverted()->toString(); # 9:16
```

Raises `DivisionByZero` when the antecedent is zero.

#### Ratio::antecedent

Returns the first term, as a [BigInteger](#biginteger) with the sign.

```php
Ratio::of(antecedent: 16, consequent: 9)->antecedent()->toString(); # 16
```

#### Ratio::consequent

Returns the second term, as a [BigInteger](#biginteger) that is always positive.

```php
Ratio::of(antecedent: 16, consequent: 9)->consequent()->toString(); # 9
```

#### Ratio::compareTo

Returns a negative number, zero, or a positive number, when this ratio is below, equal to, or above another.

```php
Ratio::from(value: '4:2')->compareTo(other: Ratio::from(value: '2:1')); # 0
```

#### Ratio::equals

Tells whether another ratio has the same proportion.

```php
Ratio::from(value: '32:18')->equals(other: Ratio::from(value: '16:9')); # true
```

#### Ratio::hashCode

Returns a text that is the same when two ratios are equal by [Ratio::equals](#ratioequals).

```php
Ratio::from(value: '32:18')->hashCode() === Ratio::from(value: '16:9')->hashCode(); # true
```

#### Ratio::toPercentage

Converts to the equivalent [Percentage](#percentage), rounded to a scale.

```php
$ratio = Ratio::of(antecedent: 16, consequent: 9);
$ratio->toPercentage(scale: 2, rounding: RoundingMode::HalfEven)->toString(); # 177.78%
```

#### Ratio::toBigRational

Converts to a [BigRational](#bigrational), exactly.

```php
Ratio::of(antecedent: 16, consequent: 9)->toBigRational()->toString(); # 16/9
```

#### Ratio::toJson

Returns the ratio as JSON text, the same that `json_encode` writes.

```php
Ratio::of(antecedent: 16, consequent: 9)->toJson(); # "16:9"
```

#### Ratio::toString

Returns the ratio as text. A cast to `string` gives the same.

```php
Ratio::of(antecedent: 16, consequent: 9)->toString(); # 16:9
```

### BigDecimals

An immutable list of decimals, for the weights and the parts of [BigDecimal::allocate](#bigdecimalallocate). It works
with `foreach` and `count`.

#### BigDecimals::of

Creates the list from texts and `int` values, by the rules of [BigDecimal::of](#bigdecimalof).

```php
json_encode(BigDecimals::of('1.5', 2)); # ["1.5","2"]
```

#### BigDecimals::from

Creates the list from [BigDecimal](#bigdecimal) objects.

```php
json_encode(BigDecimals::from(BigDecimal::of(value: '1.5'), BigDecimal::of(value: 2))); # ["1.5","2"]
```

#### BigDecimals::sum

Returns the exact total, at the largest scale in the list. It is `0` when the list is empty.

```php
BigDecimals::of('1.5', '2.25')->sum()->toString(); # 3.75
```

#### BigDecimals::all

Returns the decimals as an array of [BigDecimal](#bigdecimal).

```php
BigDecimals::of('1.5', '2.25')->all()[1]->toString(); # 2.25
```

#### BigDecimals::count

Returns the number of decimals.

```php
BigDecimals::of('1.5', '2.25')->count(); # 2
```

#### BigDecimals::equals

Tells whether another list has the same decimals, with the same scales, in the same order.

```php
BigDecimals::of('1.5', '2')->equals(other: BigDecimals::of('2', '1.5')); # false
```

#### BigDecimals::hashCode

Returns a text that is the same when two lists are equal by [BigDecimals::equals](#bigdecimalsequals).

```php
BigDecimals::of('1.5')->hashCode() === BigDecimals::of('1.5')->hashCode(); # true
```

#### BigDecimals::toJson

Returns the list as JSON text, the same that `json_encode` writes.

```php
BigDecimals::of('1.5', '2.25')->toJson(); # ["1.5","2.25"]
```

### RoundingMode

An enum that decides what happens to the digits that are dropped. Every method that rounds requires one. The values can
be kept in a configuration file.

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

No case means "do not round". For that, use [BigDecimal::toScaleExact](#bigdecimaltoscaleexact) or
[BigRational::toDecimalExact](#bigrationaltodecimalexact).

#### RoundingMode::fromNativeRoundingMode

Creates the mode from the `RoundingMode` enum of PHP.

```php
RoundingMode::fromNativeRoundingMode(mode: \RoundingMode::HalfEven)->value; # half-even
```

#### RoundingMode::roundsAwayFromZero

Tells whether the last kept digit grows, for code that rounds its own digits. Ask it only when digits are dropped.

```php
RoundingMode::HalfEven->roundsAwayFromZero(isEven: true, comparison: 0, isNegative: false);  # false
RoundingMode::HalfEven->roundsAwayFromZero(isEven: false, comparison: 0, isNegative: false); # true
```

`isEven` is about the last kept digit. `comparison` is the dropped part against one half: negative when below, zero in a
tie, and positive when above.

#### RoundingMode::toNativeRoundingMode

Converts to the `RoundingMode` enum of PHP.

```php
RoundingMode::HalfUp->toNativeRoundingMode()->name; # HalfAwayFromZero
```

### Calculators

Controls the backend that calculates. The library uses native integers while the digits of a number fit one, about 18
digits. Beyond that, it uses `bcmath` when the extension is loaded, and pure PHP when it is not. The results are the
same in every case.

#### Calculators::active

Returns the [Calculator](#calculator) in use. It is chosen the first time a number does not fit an integer.

```php
Calculators::active()->add(left: '2', right: '3'); # 5
```

Raises `CalculatorNotAvailable` when neither `bcmath` nor 64-bit integers are present.

#### Calculators::register

Replaces the backend for the whole process. Call it once, when the application starts. In this example, `GmpCalculator`
is a class of your own that implements [Calculator](#calculator).

```php
Calculators::register(calculator: new GmpCalculator());
```

Raises `CalculatorNotAvailable` when [Calculator::isAvailable](#calculatorisavailable) of the backend is `false`.

#### Calculators::reset

Returns to the automatic choice.

```php
Calculators::reset();
```

### Calculator

The interface to implement for another engine. Every operand is an integer as text, such as `-1999`, without leading
zeros. The library handles the scale, so a backend changes the speed and never the result.

#### Calculator::add

Returns the sum.

```php
Calculators::active()->add(left: '7', right: '-3'); # 4
```

#### Calculator::subtract

Returns the difference.

```php
Calculators::active()->subtract(minuend: '7', subtrahend: '10'); # -3
```

#### Calculator::multiply

Returns the product.

```php
Calculators::active()->multiply(left: '7', right: '-3'); # -21
```

#### Calculator::quotient

Returns the result of the division, truncated toward zero.

```php
Calculators::active()->quotient(numerator: '-7', denominator: '3'); # -2
```

Raises `DivisionByZero` when the denominator is zero.

#### Calculator::remainder

Returns what is left after [Calculator::quotient](#calculatorquotient), with the sign of the numerator.

```php
Calculators::active()->remainder(numerator: '-7', denominator: '3'); # -1
```

Raises `DivisionByZero` when the denominator is zero.

#### Calculator::power

Returns the base multiplied by itself.

```php
Calculators::active()->power(base: '2', exponent: 10); # 1024
```

Raises `NegativeExponent` when the exponent is negative.

#### Calculator::squareRoot

Returns the square root, truncated toward zero.

```php
Calculators::active()->squareRoot(radicand: '17'); # 4
```

Raises `NegativeRoot` when the radicand is negative.

#### Calculator::compare

Returns exactly `-1`, `0`, or `1`, when the left number is below, equal to, or above the right one.

```php
Calculators::active()->compare(left: '7', right: '10'); # -1
```

#### Calculator::isAvailable

Tells whether the backend can run in this process.

```php
Calculators::active()->isAvailable(); # true
```

## FAQ

### 01. Why does division return a BigRational and not a BigDecimal?

Many divisions have no exact decimal, such as `1 / 3`. A fraction is always exact, so nothing is rounded without your
decision. Call [BigRational::toDecimal](#bigrationaltodecimal) when you need the decimal, or divide with
[BigDecimal::dividedToScale](#bigdecimaldividedtoscale) when the division is the last step.

### 02. When should I round?

Once, at the end, when you show or store the value. Each extra rounding adds an error. For money, the scale is the
number of fraction digits of the currency, which `Currency::fractionDigits()` of
[tiny-blocks/currency](https://github.com/tiny-blocks/currency) returns.

### 03. Why are 5.0 and 5.00 not always equal?

They have the same value, but the scale is part of a decimal, because `5.00` also says that cents are counted.
[Number::isEqualTo](#numberisequalto) compares only the value, and [BigDecimal::equals](#bigdecimalequals) compares the
whole object.

### 04. How is a number written in JSON and read back?

It is written as a text, because a JSON number would lose digits in readers that use floats, such as JavaScript.
[tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), a separate package, writes the same form and reads it back.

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

$invoice->installments->sum()->toString();     # 10.50
$mapper->toJson(source: $invoice) === $source; # true
```

A JSON number such as `10.5` may have lost digits already, so it raises `TinyBlocks\Mapper\Exceptions\UnmappableSource`.
A text that is not a number raises `NumberNotWellFormed`. Reading `BigDecimals` needs the mapper 3.4 or later.

An object of your own that holds only one of these values, such as a `Price` with one `BigDecimal`, is written as the
text alone when it is a property of another object.

## License

**Math** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
