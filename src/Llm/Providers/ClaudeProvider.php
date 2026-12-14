<?php

declare(strict_types=1);

namespace Escritorio\Llm\Providers;

use Anthropic\Client;
use Anthropic\Core\Exceptions\AuthenticationException;
use RuntimeException;
use Anthropic\Lib\Streaming\MessageAccumulator;
use Escritorio\Llm\LlmProvider;
use Escritorio\Llm\LlmResponse;
use Escritorio\Llm\Message;
use Escritorio\Llm\ToolCall;
use Escritorio\Llm\ToolDefinition;

/**
 * Adaptador do Claude (Anthropic) usando o SDK oficial de PHP.
 *
 * Credencial: ANTHROPIC_API_KEY no .env, ou um login feito com `ant auth login`.
 */
final class ClaudeProvider implements LlmProvider
{
    /** Modelos que aceitam o fallback automático do servidor quando há recusa. */
    private const MODELS_WITH_FALLBACK = [
        'claude-fable-5-2', 'claude-fable-5-1', 'claude-opus-5-5', 'claude-opus-5', 'claude-sonnet-5-5',
    ];

    public function __construct(
        private readonly Client $client,
        private readonly string $model,
    ) {}

    public function name(): string
    {
        return 'claude';
    }

    public function model(): string
    {
        return $this->model;
    }

    public function chat(
        string $system,
        array $messages,
        array $tools = [],
        string $effort = 'medium',
        int $maxTokens = 32000,
    ): LlmResponse {
        $fallback = in_array($this->model, self::MODELS_WITH_FALLBACK, true);

        // Streaming evita timeout HTTP em respostas longas (ex.: um arquivo grande dentro de uma ferramenta).
        $stream = $this->client->beta->messages->createStream(
            maxTokens: $maxTokens,
            messages: array_map($this->toClaudeMessage(...), $messages),
            model: $this->model,
            cacheControl: ['type' => 'ephemeral'], // cache automático do histórico: o loop do agente fica mais barato
            fallbacks: $fallback ? 'default' : null,
            outputConfig: ['effort' => $effort],
            system: $system,
            tools: $tools === [] ? null : array_map(static fn (ToolDefinition $t) => [
                'name' => $t->name,
                'description' => $t->description,
                'inputSchema' => $t->parameters,
            ], $tools),
            betas: $fallback ? ['server-side-fallback-2026-07-01'] : null,
        );

        $accumulator = MessageAccumulator::forBetaMessages();
        try {
            foreach ($stream as $event) {
                $accumulator->accumulate($event);
            }
        } catch (AuthenticationException $e) {
            throw new RuntimeException(
                'Claude recusou a credencial. Confira se o arquivo .env existe na pasta do projeto '
                . '(não .env.txt) e se ANTHROPIC_API_KEY tem a chave completa, sem aspas. Detalhe: ' . $e->getMessage(),
                previous: $e,
            );
        }
        $response = $accumulator->message();

        $text = '';
        $calls = [];
        foreach ($response->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            } elseif ($block->type === 'tool_use') {
                $calls[] = new ToolCall($block->id, $block->name, (array) $block->input);
            }
        }

        $stop = match ($response->stopReason) {
            'end_turn', 'stop_sequence' => 'end',
            'tool_use' => 'tool_use',
            'max_tokens' => 'max_tokens',
            'refusal' => 'refusal',
            default => 'other',
        };

        $refusal = null;
        if ($stop === 'refusal' && $response->stopDetails !== null) {
            $refusal = trim(($response->stopDetails->category ?? '') . ' ' . ($response->stopDetails->explanation ?? ''));
        }

        return new LlmResponse(
            // O conteúdo original volta intacto na próxima chamada (inclui os blocos de raciocínio).
            message: Message::assistant($text, $calls, 'claude', $response->content),
            stopReason: $stop,
            // Com cache ligado, inputTokens traz só a parte fora do cache: o total é a soma dos três.
            inputTokens: (int) $response->usage->inputTokens
                + (int) $response->usage->cacheReadInputTokens
                + (int) $response->usage->cacheCreationInputTokens,
            outputTokens: (int) $response->usage->outputTokens,
            refusalDetail: $refusal,
            cacheReadTokens: (int) $response->usage->cacheReadInputTokens,
            cacheWriteTokens: (int) $response->usage->cacheCreationInputTokens,
        );
    }

    /** @return array<string, mixed> */
    private function toClaudeMessage(Message $m): array
    {
        if ($m->role === 'assistant') {
            if ($m->rawProvider === 'claude') {
                return ['role' => 'assistant', 'content' => $m->raw];
            }
            // Mensagem vinda de outro provedor: reconstrói texto + chamadas.
            $content = [];
            if ($m->text !== '') {
                $content[] = ['type' => 'text', 'text' => $m->text];
            }
            foreach ($m->toolCalls as $c) {
                $content[] = ['type' => 'tool_use', 'id' => $c->id, 'name' => $c->name, 'input' => (object) $c->args];
            }
            return ['role' => 'assistant', 'content' => $content];
        }

        if ($m->toolResults !== []) {
            return ['role' => 'user', 'content' => array_map(static fn ($r) => [
                'type' => 'tool_result',
                'toolUseID' => $r->callId,
                'content' => $r->content,
                'isError' => $r->isError,
            ], $m->toolResults)];
        }

        return ['role' => 'user', 'content' => $m->text];
    }
}
