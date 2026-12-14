<?php

declare(strict_types=1);

namespace Escritorio\Llm\Providers;

use Escritorio\Llm\LlmProvider;
use Escritorio\Llm\LlmResponse;
use Escritorio\Llm\Message;
use Escritorio\Llm\ToolCall;
use Escritorio\Llm\ToolDefinition;

/**
 * Provedor de mentira: não chama API nenhuma e não gasta nada.
 * Serve para testar o fluxo do escritório e a interface visual.
 *
 * - Agente com a ferramenta "delegar_tarefa" (o líder): delega uma tarefa para cada papel e depois resume.
 * - Agente com "salvar_arquivo": salva um arquivo de rascunho e depois responde.
 */
final class FakeProvider implements LlmProvider
{
    public function __construct(private readonly int $delayMs = 600) {}

    public function name(): string
    {
        return 'fake';
    }

    public function model(): string
    {
        return 'fake-1';
    }

    public function chat(string $system, array $messages, array $tools = [], string $effort = 'medium', int $maxTokens = 32000): LlmResponse
    {
        usleep($this->delayMs * 1000);

        $toolNames = array_map(static fn (ToolDefinition $t) => $t->name, $tools);
        $resultsSoFar = 0;
        foreach ($messages as $m) {
            $resultsSoFar += count($m->toolResults);
        }
        $pedido = $messages[0]->text ?? '';

        if (in_array('delegar_tarefa', $toolNames, true)) {
            $delegate = $tools[array_search('delegar_tarefa', $toolNames, true)];
            $roles = $delegate->parameters['properties']['papel']['enum'] ?? [];
            if ($resultsSoFar < count($roles)) {
                $role = $roles[$resultsSoFar];
                return $this->reply(
                    "Vou passar uma parte para $role.",
                    [new ToolCall('fake-' . bin2hex(random_bytes(4)), 'delegar_tarefa', [
                        'papel' => $role,
                        'tarefa' => "[simulação] Sua parte no pedido: " . mb_substr($pedido, 0, 200),
                    ])],
                );
            }
            return $this->reply("[simulação] Equipe concluiu o pedido. Cada papel entregou sua parte na pasta do job.");
        }

        if (in_array('salvar_arquivo', $toolNames, true) && $resultsSoFar === 0) {
            $file = 'rascunho-' . substr(md5($system), 0, 6) . '.md';
            return $this->reply('Vou registrar minha parte em um arquivo.', [
                new ToolCall('fake-' . bin2hex(random_bytes(4)), 'salvar_arquivo', [
                    'caminho' => $file,
                    'conteudo' => "# Rascunho (simulação)\n\nTarefa recebida:\n\n> " . mb_substr($pedido, 0, 500) . "\n",
                ]),
            ]);
        }

        return $this->reply('[simulação] Minha parte está pronta.');
    }

    /** @param list<ToolCall> $calls */
    private function reply(string $text, array $calls = []): LlmResponse
    {
        return new LlmResponse(
            Message::assistant($text, $calls, 'fake', null),
            $calls === [] ? 'end' : 'tool_use',
            inputTokens: 0,
            outputTokens: 0,
        );
    }
}
