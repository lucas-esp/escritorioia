<?php

declare(strict_types=1);

namespace Escritorio\Office\Tools;

use Escritorio\Llm\ToolDefinition;
use Escritorio\Office\JobContext;
use InvalidArgumentException;

/** Roda `php -l` (só verifica a sintaxe, NÃO executa o código). */
final class VerificarSintaxePhp implements Tool
{
    public function __construct(private readonly JobContext $ctx) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition('verificar_sintaxe_php', 'Verifica se um arquivo PHP tem erro de sintaxe (php -l). Não executa o código.', [
            'type' => 'object',
            'properties' => ['caminho' => ['type' => 'string', 'description' => 'Caminho relativo do arquivo .php.']],
            'required' => ['caminho'],
        ]);
    }

    public function execute(array $args): string
    {
        $path = (string) ($args['caminho'] ?? '');
        if (!str_ends_with(strtolower($path), '.php')) {
            throw new InvalidArgumentException('Só arquivos .php.');
        }
        $abs = $this->ctx->workspace->absolute($path);
        $cmd = escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($abs) . ' 2>&1';
        exec($cmd, $out, $code);
        $msg = str_replace($this->ctx->workspace->root . '/', '', str_replace('\\', '/', implode("\n", $out)));
        return ($code === 0 ? 'OK: ' : 'ERRO: ') . $msg;
    }
}
