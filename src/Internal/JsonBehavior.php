<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal;

trait JsonBehavior
{
    public function jsonSerialize(): string
    {
        return $this->toString();
    }
}
