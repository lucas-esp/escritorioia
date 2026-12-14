<?php

declare(strict_types=1);

namespace Escritorio\Office\Tools;

use Escritorio\Llm\ToolDefinition;

/** Uma ferramenta que um agente pode usar. Lançar exceção = erro devolvido à IA. */
interface Tool
{
    public function definition(): ToolDefinition;

    /** @param array<string, mixed> $args */
    public function execute(array $args): string;
}
