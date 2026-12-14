<?php

declare(strict_types=1);

namespace Escritorio\Llm;

/**
 * Definição neutra de ferramenta. $parameters é um JSON Schema simples
 * (type/properties/required/enum/description), que todos os provedores entendem.
 */
final class ToolDefinition
{
    /** @param array<string, mixed> $parameters */
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly array $parameters,
    ) {}
}
