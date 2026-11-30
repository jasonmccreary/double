<?php

declare(strict_types=1);

namespace JMac\Testing\Tests\Support;

class Parcel
{
    public function __construct(
        public int $id,
        protected mixed $contents = null,
        private array $tags = [],
    ) {}

    public function setContents(mixed $contents): void
    {
        $this->contents = $contents;
    }
}
