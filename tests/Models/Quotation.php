<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Math\Models;

use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\BigInteger;
use TinyBlocks\Math\BigRational;
use TinyBlocks\Math\Percentage;
use TinyBlocks\Math\Ratio;

final readonly class Quotation
{
    public function __construct(
        public BigDecimal $price,
        public BigRational $share,
        public Percentage $discount,
        public BigInteger $quantity,
        public Ratio $proportion
    ) {
    }
}
