<?php

declare(strict_types=1);

namespace Escritorio\Office;

use Escritorio\Llm\LlmProvider;
use Escritorio\Llm\Message;
use Escritorio\Llm\ToolResult;
use Escritorio\Office\Tools\Tool;
use Throwable;

/**
 * Um membro do escritório trabalhando numa tarefa.
 * O loop: pergunta à IA -> se ela pediu ferramentas, executa e devolve o resultado -> repete até ela responder.
 */
final class Agent
{
    /** @var array<string, Tool> */
    private array $tools = [];

    /** @param list<Tool> $tools */
    public function __construct(
        public readonly AgentProfile $profile,
        private readonly LlmProvider $provider,
        private readonly JobContext $ctx,
        private readonly string $system,
        array $tools,
    ) {
        foreach ($tools as $t) {
            $this->tools[$t->definition()->name] = $t;
        }
    }

    public function run(string $tarefa): string
    {
        $id = $this->profile->id;
        $this->emit('status', ['status' => 'trabalhando', 'tarefa' => $tarefa]);

        $messages = [Message::user($tarefa)];
        $definitions = array_values(array_map(static fn (Tool $t) => $t->definition(), $this->tools));

        for ($i = 1; $i <= $this->profile->maxIteracoes; $i++) {
            $this->emit('status', ['status' => 'pensando']);
            try {
                $resp = $this->provider->chat($this->system, $messages, $definitions, $this->profile->esforco);
            } catch (Throwable $e) {
                $this->emit('erro', ['mensagem' => $e->getMessage()]);
                $this->emit('status', ['status' => 'ocioso']);
                return "ERRO de $id ao chamar a IA: " . $e->getMessage();
            }

            $this->emit('uso', [
                'provider' => $this->provider->name(),
                'modelo' => $this->provider->model(),
                'entrada' => $resp->inputTokens,
                'saida' => $resp->outputTokens,
                'cache_leitura' => $resp->cacheReadTokens,
                'cache_escrita' => $resp->cacheWriteTokens,
            ]);
            if (trim($resp->text()) !== '') {
                $this->emit('mensagem', ['texto' => $resp->text()]);
            }
            $messages[] = $resp->message;

            if ($resp->stopReason === 'refusal') {
                $this->emit('erro', ['mensagem' => 'A IA recusou a tarefa. ' . ($resp->refusalDetail ?? '')]);
                $this->emit('status', ['status' => 'ocioso']);
                return "$id recusou a tarefa: " . ($resp->refusalDetail ?? 'sem detalhe');
            }

            if ($resp->toolCalls() === []) {
                $final = trim($resp->text()) !== '' ? $resp->text() : '(sem resposta em texto)';
                $this->emit('concluiu', ['resumo' => $final]);
                $this->emit('status', ['status' => 'ocioso']);
                return $final;
            }

            // Resposta cortada pelo limite de tokens: os argumentos podem estar incompletos.
            $truncated = $resp->stopReason === 'max_tokens';
            $results = [];
            foreach ($resp->toolCalls() as $call) {
                if ($truncated) {
                    $results[] = new ToolResult($call->id, $call->name, 'Resposta cortada pelo limite de tamanho; a chamada não foi executada. Divida em partes menores.', true);
                    continue;
                }
                $this->emit('ferramenta', ['nome' => $call->name, 'args' => self::preview($call->args)]);
                try {
                    $tool = $this->tools[$call->name] ?? throw new \InvalidArgumentException("Ferramenta desconhecida: {$call->name}");
                    $results[] = new ToolResult($call->id, $call->name, $tool->execute($call->args));
                } catch (Throwable $e) {
                    $results[] = new ToolResult($call->id, $call->name, 'ERRO: ' . $e->getMessage(), true);
                }
                // Depois de uma delegação, o líder volta a ser o agente "ativo" na tela.
                $this->emit('status', ['status' => 'trabalhando']);
            }
            // Todos os resultados vão juntos numa única mensagem.
            $messages[] = Message::toolResults($results);
        }

        $this->emit('erro', ['mensagem' => "Limite de {$this->profile->maxIteracoes} rodadas atingido."]);
        $this->emit('status', ['status' => 'ocioso']);
        return "$id parou: limite de rodadas atingido antes de terminar.";
    }

    /** @param array<string, mixed> $dados */
    private function emit(string $tipo, array $dados): void
    {
        $this->ctx->events->emit($this->ctx->jobId, $this->profile->id, $tipo, $dados);
    }

    /**
     * Resumo dos argumentos para mostrar na tela (sem despejar arquivos inteiros).
     *
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    private static function preview(array $args): array
    {
        return array_map(static function ($v) {
            $s = is_string($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE);
            return mb_strlen((string) $s) > 160 ? mb_substr((string) $s, 0, 160) . '…' : $s;
        }, $args);
    }
}
