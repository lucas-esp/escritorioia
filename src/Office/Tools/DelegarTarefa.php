<?php

declare(strict_types=1);

namespace Escritorio\Office\Tools;

use Closure;
use Escritorio\Llm\ToolDefinition;
use Escritorio\Office\JobContext;
use InvalidArgumentException;

/** Ferramenta do líder: passa uma tarefa para outro membro da equipe e recebe o relatório dele. */
final class DelegarTarefa implements Tool
{
    /**
     * @param array<string, string>                $equipe id do papel => descrição do cargo
     * @param Closure(string, string): string       $executar roda o agente do papel com a tarefa
     */
    public function __construct(
        private readonly JobContext $ctx,
        private readonly string $lider,
        private readonly array $equipe,
        private readonly Closure $executar,
    ) {}

    public function definition(): ToolDefinition
    {
        $lista = implode('; ', array_map(static fn ($id, $cargo) => "$id = $cargo", array_keys($this->equipe), $this->equipe));
        return new ToolDefinition(
            'delegar_tarefa',
            "Passa uma tarefa para um membro da equipe e espera o relatório dele. Equipe: $lista. "
            . 'Cada membro começa sem memória das conversas anteriores: descreva a tarefa com todo o contexto necessário '
            . '(objetivo, arquivos envolvidos, decisões já tomadas, critério de pronto).',
            [
                'type' => 'object',
                'properties' => [
                    'papel' => ['type' => 'string', 'enum' => array_keys($this->equipe), 'description' => 'Quem vai fazer.'],
                    'tarefa' => ['type' => 'string', 'description' => 'Descrição completa da tarefa.'],
                ],
                'required' => ['papel', 'tarefa'],
            ],
        );
    }

    public function execute(array $args): string
    {
        $papel = (string) ($args['papel'] ?? '');
        $tarefa = trim((string) ($args['tarefa'] ?? ''));
        if (!isset($this->equipe[$papel])) {
            throw new InvalidArgumentException("Papel desconhecido: '$papel'. Opções: " . implode(', ', array_keys($this->equipe)));
        }
        if ($tarefa === '') {
            throw new InvalidArgumentException('Descreva a tarefa.');
        }
        $this->ctx->events->emit($this->ctx->jobId, $this->lider, 'delegacao', ['para' => $papel, 'tarefa' => $tarefa]);
        return ($this->executar)($papel, $tarefa);
    }
}
