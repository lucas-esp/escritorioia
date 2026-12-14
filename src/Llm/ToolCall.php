<?php

declare(strict_types=1);

namespace Escritorio\Llm;

final class ToolCall
{
    /** @param array<string, mixed> $args */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly array $args,
    ) {}
}
