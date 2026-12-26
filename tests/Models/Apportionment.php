<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Math\Models;

use TinyBlocks\Math\BigDecimals;

final readonly class Apportionment
{
    public function __construct(public string $name, public BigDecimals $weights)
    {
    }
}
