<?php

declare(strict_types=1);

namespace JMac\Testing\Tests\Support;

/**
 * PHP's == coerces this to a string, which argument matching must never do.
 */
class StringableTitle
{
    public function __construct(private string $title) {}

    public function __toString(): string
    {
        return $this->title;
    }
}
