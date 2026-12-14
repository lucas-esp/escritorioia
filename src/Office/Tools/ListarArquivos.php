<?php

declare(strict_types=1);

namespace Escritorio\Office\Tools;

use Escritorio\Llm\ToolDefinition;
use Escritorio\Office\JobContext;
use InvalidArgumentException;

final class ListarArquivos implements Tool
{
    public function __construct(private readonly JobContext $ctx) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition('listar_arquivos', 'Lista todos os arquivos que a equipe já criou na pasta do projeto.', [
            'type' => 'object',
            'properties' => ['filtro' => ['type' => 'string', 'description' => 'Opcional: só arquivos cujo caminho contém este texto.']],
        ]);
    }

    public function execute(array $args): string
    {
        $filter = (string) ($args['filtro'] ?? '');
        $files = array_filter($this->ctx->workspace->list(), static fn ($f) => $filter === '' || str_contains($f['caminho'], $filter));
        if ($files === []) {
            return 'Nenhum arquivo ainda.';
        }
        return implode("\n", array_map(static fn ($f) => "{$f['caminho']} ({$f['bytes']} bytes)", $files));
    }
}
