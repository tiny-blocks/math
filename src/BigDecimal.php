<?php

declare(strict_types=1);

namespace TinyBlocks\Math;

use Stringable;
use TinyBlocks\Mapper\ScalarCodec;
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
use TinyBlocks\Math\Internal\Allocations\Share;
use TinyBlocks\Math\Internal\Allocations\Weights;
use TinyBlocks\Math\Internal\Arithmetic;
use TinyBlocks\Math\Internal\Decimals\Digits;
use TinyBlocks\Math\Internal\Decimals\Scale;
use TinyBlocks\Math\Internal\Decimals\SquareRoot;
use TinyBlocks\Math\Internal\JsonBehavior;
use TinyBlocks\Math\Internal\NumberComparison;
use TinyBlocks\Math\Internal\StructuralHash;

/**
 * Arbitrary-precision decimal, held as an unscaled integer and a non-negative scale.
 *
 * <p>Addition, subtraction and multiplication are exact and never round.
 * <code>{@see BigDecimal::dividedBy()}</code> returns a {@see BigRational}, so it is exact for every
 * pair of operands and raises only on a zero divisor. Rounding happens where the caller asks for it,
 * by naming both a scale and a {@see RoundingMode}.</p>
 *
 * <p>Scale propagates the way Java's <code>BigDecimal</code> specifies it: the maximum of the two
 * operands for addition and subtraction, their sum for multiplication, and the scale times the
 * exponent for a power.</p>
 */
#[ScalarCodec(decode: 'fromString', encode: 'toString')]
final readonly class BigDecimal implements Number, Stringable
{
    use JsonBehavior;
    use NumberComparison;

    private const int ONE = 1;
    private const int ZERO = 0;

    private function __construct(private Digits $digits)
    {
    }

    /**
     * Creates a BigDecimal from a literal.
     *
     * <p>Accepts positional notation such as <code>'19.99'</code> and scientific notation such as
     * <code>'1.5e-3'</code>. The scale of the result is the number of digits the literal carries
     * after the decimal point, so <code>'1.50'</code> keeps its trailing zero.</p>
     *
     * <p>Without strict types PHP cuts a float to an integer before the library sees it, so
     * <code>19.99</code> becomes <code>19</code>.</p>
     *
     * @param string|int $value The literal to read.
     * @return BigDecimal The created instance.
     * @throws NumberNotWellFormed If the literal is not a number, or its exponent exceeds 10000 in magnitude.
     * @throws ScaleOutOfRange If the literal implies a scale beyond the supported range.
     */
    public static function of(string|int $value): BigDecimal
    {
        return new BigDecimal(digits: Digits::from(value: $value));
    }

    /**
     * Creates a BigDecimal holding one, at scale zero.
     *
     * @return BigDecimal The created instance.
     */
    public static function one(): BigDecimal
    {
        return BigDecimal::of(value: self::ONE);
    }

    /**
     * Creates a BigDecimal holding zero, at scale zero.
     *
     * @return BigDecimal The created instance.
     */
    public static function zero(): BigDecimal
    {
        return BigDecimal::of(value: self::ZERO);
    }

    /**
     * Creates a BigDecimal from a native float.
     *
     * <p>The only entry point that reads a float, and named so. The float is read as the
     * shortest decimal that round-trips to the same float, so <code>0.1</code> becomes
     * <code>'0.1'</code> rather than its exact binary expansion. Prefer a string literal whenever
     * one is available.</p>
     *
     * <p>PHP itself gives the shortest form, the one with the fewest digits that reads back as the
     * same float. Nothing here reads an ini directive, so the result is the same in every
     * process.</p>
     *
     * @param float $value The float to read.
     * @return BigDecimal The created instance.
     * @throws NumberNotWellFormed If the float is NAN or infinite, since neither is a number.
     */
    public static function fromFloat(float $value): BigDecimal
    {
        return new BigDecimal(digits: Digits::fromFloat(value: $value));
    }

    /**
     * Creates a BigDecimal from its string form.
     *
     * <p>Reads back what <code>{@see BigDecimal::toString()}</code> writes. Accepts the same strings as
     * <code>{@see BigDecimal::of()}</code>, which also reads a native integer.</p>
     *
     * @param string $value The literal to read.
     * @return BigDecimal The created instance.
     * @throws NumberNotWellFormed If the literal is not a number, or its exponent exceeds 10000 in magnitude.
     * @throws ScaleOutOfRange If the literal implies a scale beyond the supported range.
     */
    public static function fromString(string $value): BigDecimal
    {
        return BigDecimal::of(value: $value);
    }

    /**
     * Creates a BigDecimal from an unscaled integer and a scale.
     *
     * @param int $scale The number of digits after the decimal point.
     * @param BigInteger $unscaled The digits, with the decimal point removed.
     * @return BigDecimal The created instance.
     * @throws ScaleOutOfRange If the scale is negative or beyond the supported range.
     */
    public static function ofUnscaledValue(int $scale, BigInteger $unscaled): BigDecimal
    {
        return new BigDecimal(
            digits: Digits::of(
                scale: Scale::bounded(value: $scale),
                unscaled: Arithmetic::compact(text: $unscaled->toString())
            )
        );
    }

    /**
     * Adds another decimal to this one, exactly.
     *
     * @param BigDecimal $addend The decimal to add.
     * @return BigDecimal A new instance whose scale is the larger of the two.
     */
    public function plus(BigDecimal $addend): BigDecimal
    {
        return new BigDecimal(digits: $this->digits->plus(other: $addend->digits));
    }

    /**
     * Subtracts another decimal from this one, exactly.
     *
     * @param BigDecimal $subtrahend The decimal to subtract.
     * @return BigDecimal A new instance whose scale is the larger of the two.
     */
    public function minus(BigDecimal $subtrahend): BigDecimal
    {
        return new BigDecimal(digits: $this->digits->minus(other: $subtrahend->digits));
    }

    /**
     * Raises this decimal to a non-negative power, exactly.
     *
     * @param int $exponent The exponent, never negative.
     * @return BigDecimal A new instance whose scale is this scale times the exponent.
     * @throws NegativeExponent If the exponent is negative.
     * @throws ExponentOutOfRange If the exponent is beyond the supported magnitude.
     * @throws ScaleOutOfRange If the resulting scale is beyond the supported range.
     */
    public function power(int $exponent): BigDecimal
    {
        if ($exponent < 0) {
            throw NegativeExponent::becauseExponentIsNegative(exponent: $exponent);
        }

        return new BigDecimal(digits: $this->digits->power(exponent: $exponent));
    }

    /**
     * Returns the number of digits after the decimal point.
     *
     * @return int The scale.
     */
    public function scale(): int
    {
        return $this->digits->scale;
    }

    /**
     * Splits this decimal into equal parts that sum back to it exactly.
     *
     * <p>The parts are the ones that <code>{@see BigDecimal::allocate()}</code> gives for equal
     * weights. They differ by one unit of the scale at most, and the larger ones come first.</p>
     *
     * <p>To undo a split, negate its parts, because splitting the negative amount can put the cents
     * in other parts.</p>
     *
     * @param int $parts The number of parts, at least one.
     * @param int $scale The number of digits after the decimal point in every part.
     * @return BigDecimals The parts, the larger ones first.
     * @throws PartsOutOfRange If the number of parts is less than one.
     * @throws InexactConversion If this decimal cannot be represented at the given scale.
     * @throws ScaleOutOfRange If the scale is negative or beyond the supported range.
     */
    public function split(int $parts, int $scale): BigDecimals
    {
        if ($parts < 1) {
            throw PartsOutOfRange::becausePartsAreBelowOne(parts: $parts);
        }

        $amount = $this->toScaleExact(scale: $scale)->digits;
        $share = Share::of(total: $parts, numerator: $amount->unscaled);
        $larger = new BigDecimal(digits: Digits::of(scale: $amount->scale, unscaled: $share->raised()));
        $smaller = new BigDecimal(digits: Digits::of(scale: $amount->scale, unscaled: $share->floor));

        return BigDecimals::from(
            ...array_pad(array_pad([], intval($share->remainder), $larger), $parts, $smaller)
        );
    }

    /**
     * Tells whether this decimal holds the same digits and scale as another decimal.
     *
     * <p>Structural equality, so <code>1.0</code> does not equal <code>1.00</code>. For arithmetic
     * equality, and for comparing against a number of another type, use
     * <code>{@see Number::isEqualTo()}</code>.</p>
     *
     * @param BigDecimal $other The decimal to compare against.
     * @return bool True when both hold the same digits at the same scale.
     */
    public function equals(BigDecimal $other): bool
    {
        return $other->digits->unscaled === $this->digits->unscaled
            && $other->digits->scale === $this->digits->scale;
    }

    /**
     * Tells whether this decimal is zero.
     *
     * @return bool True when the value is zero, at any scale.
     */
    public function isZero(): bool
    {
        return $this->digits->isZero();
    }

    /**
     * Returns this decimal as JSON, the form <code>json_encode</code> writes.
     *
     * @return string The canonical string form, quotes included.
     */
    public function toJson(): string
    {
        $template = '"%s"';

        return sprintf($template, $this->toString());
    }

    /**
     * Returns this decimal with the opposite sign.
     *
     * @return BigDecimal A new instance with the sign flipped, at the same scale.
     */
    public function negated(): BigDecimal
    {
        return new BigDecimal(digits: $this->digits->negated());
    }

    /**
     * Returns this decimal as a native float.
     *
     * @return float The nearest float, which may lose precision.
     * @throws IntegerOverflow If the value is outside the native float range.
     */
    public function toFloat(): float
    {
        $float = (float)$this->digits->value();

        if (is_infinite($float)) {
            throw IntegerOverflow::becauseValueExceedsFloatRange(value: $this->toString());
        }

        return $float;
    }

    /**
     * Returns this decimal at another scale, rounding as instructed.
     *
     * @param int $scale The target number of digits after the decimal point.
     * @param RoundingMode $rounding The policy applied to the discarded digits.
     * @return BigDecimal The decimal at the requested scale, this same instance when it already has it.
     * @throws ScaleOutOfRange If the scale is negative or beyond the supported range.
     */
    public function toScale(int $scale, RoundingMode $rounding): BigDecimal
    {
        if ($scale === $this->digits->scale) {
            return $this;
        }

        return new BigDecimal(
            digits: $this->digits->withScale(scale: Scale::bounded(value: $scale), roundingMode: $rounding)
        );
    }

    /**
     * Returns the magnitude of this decimal.
     *
     * @return BigDecimal A new instance with the sign removed, at the same scale.
     */
    public function absolute(): BigDecimal
    {
        return new BigDecimal(digits: $this->digits->absolute());
    }

    /**
     * Splits this decimal among weights so that the parts sum back to it exactly.
     *
     * <p>Each part is the exact share truncated toward negative infinity at the given scale, and
     * the units left over are handed out one at a time in descending order of the discarded
     * remainder, ties broken by position. Plain rounding cannot preserve the total, which is why
     * this exists.</p>
     *
     * <p>To undo a split, negate its parts, because splitting the negative amount can put the cents
     * in other parts.</p>
     *
     * @param int $scale The number of digits after the decimal point in every part.
     * @param BigDecimals $weights The weights, in order, each of them non-negative.
     * @return BigDecimals The parts, in the order of the weights.
     * @throws InexactConversion If this decimal cannot be represented at the given scale.
     * @throws NegativeWeight If any weight is negative.
     * @throws DivisionByZero If the weights sum to zero.
     * @throws ScaleOutOfRange If the scale is negative or beyond the supported range.
     */
    public function allocate(int $scale, BigDecimals $weights): BigDecimals
    {
        $amount = $this->toScaleExact(scale: $scale)->digits;
        $weighed = array_map(static fn(BigDecimal $weight): Digits => $weight->digits, $weights->all());
        $settled = Weights::of(weights: $weighed)->sharesOf(amount: $amount->unscaled)->settled();

        return BigDecimals::from(...array_map(
            static fn(int|string $unscaled): BigDecimal => new BigDecimal(
                digits: Digits::of(scale: $amount->scale, unscaled: $unscaled)
            ),
            $settled
        ));
    }

    /**
     * Returns a deterministic hash of this decimal.
     *
     * @return string The structural hash.
     */
    public function hashCode(): string
    {
        return new StructuralHash()->of(type: BigDecimal::class, representation: $this->toString());
    }

    /**
     * Returns this decimal as a string.
     *
     * <p>Always positional notation, never scientific, and trailing zeros are preserved because
     * they are the scale.</p>
     *
     * @return string The canonical string form.
     */
    public function toString(): string
    {
        return $this->digits->value();
    }

    /**
     * Compares this decimal with another number.
     *
     * @param Number $other The number to compare against.
     * @return int A negative number, zero, or a positive number.
     */
    public function compareTo(Number $other): int
    {
        return match (true) {
            $other instanceof BigDecimal => $this->digits->compareTo(other: $other->digits),
            $other instanceof BigInteger => $this->digits->compareTo(other: $other->toBigDecimal()->digits),
            default                      => $this->toBigRational()->compareTo(other: $other)
        };
    }

    /**
     * Divides this decimal by another, exactly.
     *
     * @param BigDecimal $divisor The decimal to divide by, never zero.
     * @return BigRational The exact quotient.
     * @throws DivisionByZero If the divisor is zero.
     */
    public function dividedBy(BigDecimal $divisor): BigRational
    {
        if ($divisor->isZero()) {
            throw DivisionByZero::becauseDivisorIsZero(dividend: $this->toString());
        }

        $scale = max($this->digits->scale, $divisor->digits->scale);

        return BigRational::ofFraction(
            numerator: BigInteger::of(value: $this->digits->alignedTo(scale: $scale)),
            denominator: BigInteger::of(value: $divisor->digits->alignedTo(scale: $scale))
        );
    }

    /**
     * Tells whether this decimal is strictly less than zero.
     *
     * @return bool True when the value is negative.
     */
    public function isNegative(): bool
    {
        return $this->digits->isNegative();
    }

    /**
     * Returns the square root of this decimal at the given scale.
     *
     * @param int $scale The number of digits after the decimal point in the result.
     * @param RoundingMode $rounding The policy applied to the discarded digits.
     * @return BigDecimal A new instance holding the root.
     * @throws NegativeRoot If this decimal is negative.
     * @throws ScaleOutOfRange If the scale is negative or beyond the supported range.
     */
    public function squareRoot(int $scale, RoundingMode $rounding): BigDecimal
    {
        if ($this->isNegative()) {
            throw NegativeRoot::becauseRadicandIsNegative(radicand: $this->toString());
        }

        return new BigDecimal(
            digits: SquareRoot::of(
                scale: Scale::bounded(value: $scale),
                radicand: $this->digits,
                roundingMode: $rounding
            )
        );
    }

    /**
     * Returns the integer part of this decimal, truncated toward zero.
     *
     * @return BigInteger The digits before the decimal point.
     */
    public function integralPart(): BigInteger
    {
        return BigInteger::of(value: $this->digits->integralPart());
    }

    /**
     * Multiplies this decimal by another, exactly.
     *
     * @param BigDecimal $multiplier The decimal to multiply by.
     * @return BigDecimal A new instance whose scale is the sum of the two.
     * @throws ScaleOutOfRange If the scale of the result is beyond the supported range.
     */
    public function multipliedBy(BigDecimal $multiplier): BigDecimal
    {
        return new BigDecimal(digits: $this->digits->multipliedBy(other: $multiplier->digits));
    }

    /**
     * Returns this decimal as an integer.
     *
     * @return BigInteger The integer value.
     * @throws InexactConversion If the fractional part is not zero.
     */
    public function toBigInteger(): BigInteger
    {
        if (!$this->digits->fits(scale: 0)) {
            throw InexactConversion::becauseFractionalPartWouldBeLost(value: $this->toString());
        }

        $whole = $this->digits->withScale(scale: 0, roundingMode: RoundingMode::Down);

        return BigInteger::of(value: $whole->unscaled);
    }

    /**
     * Returns this decimal at another scale, without rounding.
     *
     * @param int $scale The target number of digits after the decimal point.
     * @return BigDecimal The decimal at the requested scale, this same instance when it already has it.
     * @throws InexactConversion If digits would be discarded.
     * @throws ScaleOutOfRange If the scale is negative or beyond the supported range.
     */
    public function toScaleExact(int $scale): BigDecimal
    {
        if (!$this->digits->fits(scale: Scale::bounded(value: $scale))) {
            throw InexactConversion::becauseScaleIsTooSmall(scale: $scale, value: $this->toString());
        }

        return $this->toScale(scale: $scale, rounding: RoundingMode::Down);
    }

    /**
     * Returns this decimal as an exact fraction.
     *
     * @return BigRational The exact rational representation.
     */
    public function toBigRational(): BigRational
    {
        return BigRational::ofFraction(
            numerator: BigInteger::of(value: $this->digits->unscaled),
            denominator: BigInteger::of(value: $this->digits->scaleFactor())
        );
    }

    /**
     * Returns the unscaled digits of this decimal.
     *
     * @return BigInteger The value with the decimal point removed.
     */
    public function unscaledValue(): BigInteger
    {
        return BigInteger::of(value: $this->digits->unscaled);
    }

    /**
     * Divides this decimal by another and rounds the quotient to the given scale.
     *
     * <p>Rounds once, from the exact quotient. For a division in the middle of a calculation use
     * <code>{@see BigDecimal::dividedBy()}</code>, which keeps the result exact.</p>
     *
     * @param int $scale The number of digits after the decimal point in the result.
     * @param BigDecimal $divisor The decimal to divide by, never zero.
     * @param RoundingMode $rounding The policy applied to the discarded digits.
     * @return BigDecimal A new instance holding the rounded quotient.
     * @throws DivisionByZero If the divisor is zero.
     * @throws ScaleOutOfRange If the scale is negative or beyond the supported range.
     */
    public function dividedToScale(int $scale, BigDecimal $divisor, RoundingMode $rounding): BigDecimal
    {
        if ($divisor->isZero()) {
            throw DivisionByZero::becauseDivisorIsZero(dividend: $this->toString());
        }

        return new BigDecimal(
            digits: $this->digits->dividedBy(
                scale: Scale::bounded(value: $scale),
                divisor: $divisor->digits,
                roundingMode: $rounding
            )
        );
    }

    /**
     * Returns the fractional part of this decimal.
     *
     * @return BigDecimal A new instance at the same scale, carrying the sign of this decimal.
     */
    public function fractionalPart(): BigDecimal
    {
        return $this->minus(subtrahend: $this->integralPart()->toBigDecimal());
    }

    /**
     * Returns this decimal at the smallest scale that represents the same value.
     *
     * @return BigDecimal A new instance without trailing zeros.
     */
    public function withoutTrailingZeros(): BigDecimal
    {
        return new BigDecimal(digits: $this->digits->withoutTrailingZeros());
    }

    /**
     * Returns this decimal as a string, when it is cast to one.
     *
     * @return string The text of <code>toString</code>.
     */
    public function __toString(): string
    {
        return $this->toString();
    }
}
