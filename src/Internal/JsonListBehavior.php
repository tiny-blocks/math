<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal;

use TinyBlocks\Math\BigDecimal;

trait JsonListBehavior
{
    /** @return list<string> */
    public function jsonSerialize(): array
    {
        return array_map(static fn(BigDecimal $value): string => $value->toString(), $this->values);
    }
}
