<?php

declare(strict_types=1);

namespace Escritorio\Llm;

final class ToolResult
{
    public function __construct(
        public readonly string $callId,
        public readonly string $name,
        public readonly string $content,
        public readonly bool $isError = false,
    ) {}
}
