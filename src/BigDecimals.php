<?php

declare(strict_types=1);

namespace TinyBlocks\Math;

use Countable;
use IteratorAggregate;
use JsonSerializable;
use TinyBlocks\Mapper\Factory;
use TinyBlocks\Math\Exceptions\NumberNotWellFormed;
use TinyBlocks\Math\Exceptions\ScaleOutOfRange;
use TinyBlocks\Math\Internal\StructuralHash;
use Traversable;

/**
 * Immutable, ordered collection of decimals.
 *
 * <p>Carries the weights handed to <code>{@see BigDecimal::allocate()}</code> and the parts it
 * produces. Order is significant in both directions: the part at a position belongs to the weight
 * at the same position, and ties in the allocation remainder are broken by position.</p>
 *
 * @implements IteratorAggregate<int, BigDecimal>
 */
#[Factory(method: 'from')]
final readonly class BigDecimals implements Countable, IteratorAggregate, JsonSerializable
{
    private const string SEPARATOR = ',';

    /** @var list<BigDecimal> */
    private array $values;

    private function __construct(BigDecimal ...$values)
    {
        $this->values = array_values($values);
    }

    /**
     * Creates a BigDecimals from decimal literals.
     *
     * <p>Without strict types PHP cuts a float to an integer before the library sees it, so
     * <code>19.99</code> becomes <code>19</code>.</p>
     *
     * @param string|int ...$values The literals to read, in order.
     * @return BigDecimals The created collection.
     * @throws NumberNotWellFormed If any literal is not a number, or its exponent exceeds 10000 in magnitude.
     * @throws ScaleOutOfRange If any literal implies a scale beyond the supported range.
     */
    public static function of(string|int ...$values): BigDecimals
    {
        return new BigDecimals(...array_map(
            static fn(string|int $value): BigDecimal => BigDecimal::of(value: $value),
            $values
        ));
    }

    /**
     * Creates a BigDecimals from decimals.
     *
     * @param BigDecimal ...$values The decimals, in order.
     * @return BigDecimals The created collection.
     */
    public static function from(BigDecimal ...$values): BigDecimals
    {
        return new BigDecimals(...$values);
    }

    /**
     * Returns every decimal in this collection, in order.
     *
     * @return list<BigDecimal> The decimals.
     */
    public function all(): array
    {
        return $this->values;
    }

    /**
     * Returns the exact sum of every decimal in this collection.
     *
     * <p>No rounding happens. The scale of the result is the largest scale among the elements,
     * and an empty collection sums to zero.</p>
     *
     * @return BigDecimal The exact total.
     */
    public function sum(): BigDecimal
    {
        return array_reduce(
            $this->values,
            static fn(BigDecimal $total, BigDecimal $value): BigDecimal => $total->plus(addend: $value),
            BigDecimal::zero()
        );
    }

    /**
     * Returns the number of decimals in this collection.
     *
     * @return int The element count.
     */
    public function count(): int
    {
        return count($this->values);
    }

    /**
     * Tells whether this collection holds the same decimals as another collection, in the same order.
     *
     * <p>Structural equality, decimal by decimal, as in <code>{@see BigDecimal::equals()}</code>. The
     * scale counts, so <code>1.0</code> does not equal <code>1.00</code>.</p>
     *
     * @param BigDecimals $other The collection to compare against.
     * @return bool True when both hold equal decimals at every position.
     */
    public function equals(BigDecimals $other): bool
    {
        return count($other->values) === count($this->values) && array_all(
            $this->values,
            static fn(BigDecimal $value, int $position): bool => $value->equals(other: $other->values[$position])
        );
    }

    /**
     * Returns this collection as JSON, the form <code>json_encode</code> writes.
     *
     * @return string The canonical string form of every decimal, in order, as an array of strings.
     */
    public function toJson(): string
    {
        return json_encode($this->jsonSerialize(), JSON_THROW_ON_ERROR);
    }

    /**
     * Returns a deterministic hash of this collection.
     *
     * <p>Agrees with <code>{@see BigDecimals::equals()}</code>, so two equal collections share a hash.</p>
     *
     * @return string The structural hash.
     */
    public function hashCode(): string
    {
        return new StructuralHash()->of(
            type: BigDecimals::class,
            representation: implode(self::SEPARATOR, $this->jsonSerialize())
        );
    }

    /**
     * Returns an iterator over the decimals, in order.
     *
     * @return Traversable<int, BigDecimal> The iterator.
     */
    public function getIterator(): Traversable
    {
        yield from $this->values;
    }

    /**
     * Returns this collection as a JSON array of strings.
     *
     * <p>Strings rather than JSON numbers, for the reason {@see Number::jsonSerialize()} gives. The
     * array reads back through <code>{@see BigDecimals::of()}</code>.</p>
     *
     * @return list<string> The canonical string form of every decimal, in order.
     */
    public function jsonSerialize(): array
    {
        return array_map(static fn(BigDecimal $value): string => $value->toString(), $this->values);
    }
}
