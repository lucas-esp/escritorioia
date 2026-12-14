<?php

declare(strict_types=1);

namespace Escritorio\Office\Tools;

use Escritorio\Llm\ToolDefinition;
use Escritorio\Office\JobContext;
use InvalidArgumentException;

final class LerArquivo implements Tool
{
    public function __construct(private readonly JobContext $ctx) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition('ler_arquivo', 'Lê um arquivo da pasta do projeto.', [
            'type' => 'object',
            'properties' => ['caminho' => ['type' => 'string', 'description' => 'Caminho relativo do arquivo.']],
            'required' => ['caminho'],
        ]);
    }

    public function execute(array $args): string
    {
        return $this->ctx->workspace->read((string) ($args['caminho'] ?? ''));
    }
}
