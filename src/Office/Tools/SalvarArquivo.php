<?php

declare(strict_types=1);

namespace Escritorio\Office\Tools;

use Escritorio\Llm\ToolDefinition;
use Escritorio\Office\JobContext;
use InvalidArgumentException;

final class SalvarArquivo implements Tool
{
    public function __construct(private readonly JobContext $ctx, private readonly string $agente) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition('salvar_arquivo', 'Cria ou sobrescreve um arquivo na pasta do projeto. Use caminhos relativos, como "public/index.php".', [
            'type' => 'object',
            'properties' => [
                'caminho' => ['type' => 'string', 'description' => 'Caminho relativo do arquivo.'],
                'conteudo' => ['type' => 'string', 'description' => 'Conteúdo completo do arquivo.'],
            ],
            'required' => ['caminho', 'conteudo'],
        ]);
    }

    public function execute(array $args): string
    {
        $path = (string) ($args['caminho'] ?? '');
        if (!isset($args['conteudo']) || !is_string($args['conteudo'])) {
            throw new InvalidArgumentException('Parâmetro "conteudo" ausente. Se o arquivo for grande, divida em arquivos menores.');
        }
        $bytes = $this->ctx->workspace->write($path, $args['conteudo']);
        $this->ctx->events->emit($this->ctx->jobId, $this->agente, 'arquivo', ['caminho' => $path, 'bytes' => $bytes]);
        return "Arquivo salvo: $path ($bytes bytes).";
    }
}
