<?php

declare(strict_types=1);

namespace Escritorio\Office;

use Escritorio\Llm\ProviderFactory;
use Escritorio\Office\Tools\DelegarTarefa;
use Escritorio\Office\Tools\LerArquivo;
use Escritorio\Office\Tools\ListarArquivos;
use Escritorio\Office\Tools\SalvarArquivo;
use Escritorio\Office\Tools\Tool;
use Escritorio\Office\Tools\VerificarSintaxePhp;
use Escritorio\Support\Env;
use InvalidArgumentException;
use Throwable;

/**
 * Um escritório = uma equipe definida num arquivo de config (config/escritorios/<id>.php).
 * O de programação é o "dev"; um de cortes de vídeo seria outro arquivo, com outros papéis e ferramentas.
 */
final class Office
{
    /** @var array<string, AgentProfile> */
    public readonly array $agentes;

    /** @param array<string, mixed> $config */
    public function __construct(
        public readonly array $config,
        private readonly ProviderFactory $providers,
        private readonly EventStore $events,
        private readonly string $workspaceBase,
    ) {
        $agentes = [];
        foreach ($config['agentes'] as $id => $c) {
            $agentes[$id] = AgentProfile::fromConfig($id, $c);
        }
        $this->agentes = $agentes;
        if (!isset($this->agentes[$config['lider']])) {
            throw new InvalidArgumentException("Líder '{$config['lider']}' não está na lista de agentes.");
        }
    }

    public static function load(string $configDir, string $id, ProviderFactory $providers, EventStore $events, string $workspaceBase): self
    {
        if (!preg_match('/^[a-z0-9_-]+$/', $id) || !is_file("$configDir/$id.php")) {
            throw new InvalidArgumentException("Escritório '$id' não encontrado em $configDir.");
        }
        return new self(require "$configDir/$id.php", $providers, $events, $workspaceBase);
    }

    public static function newJobId(): string
    {
        return date('Ymd-His') . '-' . bin2hex(random_bytes(3));
    }

    /** Roda um pedido do começo ao fim. Devolve o relatório final do líder. */
    public function run(string $pedido, ?string $jobId = null): string
    {
        $jobId ??= self::newJobId();
        $ctx = new JobContext($jobId, new Workspace($this->workspaceBase . '/' . $jobId), $this->events);

        // Job criado pela tela já existe (na fila); pelo terminal, é criado aqui.
        if ($this->events->job($jobId) === null) {
            $this->events->createJob($jobId, $this->config['id'], $pedido);
        } else {
            $this->events->markRunning($jobId);
        }
        $this->events->emit($jobId, null, 'job_iniciado', [
            'pedido' => $pedido,
            'escritorio' => $this->config['id'],
            'equipe' => $this->teamSummary(),
        ]);

        $liderId = $this->config['lider'];
        try {
            $resultado = $this->buildAgent($this->agentes[$liderId], $ctx)->run($pedido);
            $this->events->finishJob($jobId, 'concluido', $resultado);
        } catch (Throwable $e) {
            $resultado = 'Falha no job: ' . $e->getMessage();
            $this->events->emit($jobId, null, 'erro', ['mensagem' => $e->getMessage()]);
            $this->events->finishJob($jobId, 'falhou', $resultado);
        }
        $this->events->emit($jobId, null, 'job_concluido', ['resultado' => $resultado]);
        return $resultado;
    }

    /**
     * Dados públicos da equipe (para a tela). Não inclui prompts nem chaves.
     *
     * @return array<string, array<string, mixed>>
     */
    public function teamSummary(): array
    {
        return array_map(fn (AgentProfile $a) => [
            'id' => $a->id,
            'nome' => $a->nome,
            'cargo' => $a->cargo,
            'mesa' => $a->mesa,
            'cor' => $a->cor,
            'lider' => $a->id === $this->config['lider'],
            'provider' => $a->provider,
            'modelo' => $a->modelo ?? match ($a->provider) {
                'claude' => Env::get('CLAUDE_MODEL', 'claude-opus-5-5'),
                'gemini' => Env::get('GEMINI_MODEL'),
                default => null,
            },
        ], $this->agentes);
    }

    private function buildAgent(AgentProfile $p, JobContext $ctx): Agent
    {
        $provider = $this->providers->make($p->provider, $p->modelo);
        return new Agent($p, $provider, $ctx, $this->systemPrompt($p), $this->toolsFor($p, $ctx));
    }

    /** @return list<Tool> */
    private function toolsFor(AgentProfile $p, JobContext $ctx): array
    {
        $tools = [];
        foreach ($p->ferramentas as $nome) {
            $tools[] = match ($nome) {
                'delegar_tarefa' => new DelegarTarefa(
                    $ctx,
                    $p->id,
                    array_map(static fn (AgentProfile $a) => "{$a->nome}, {$a->cargo}", array_filter($this->agentes, static fn ($a) => $a->id !== $p->id)),
                    fn (string $papel, string $tarefa) => $this->buildAgent($this->agentes[$papel], $ctx)->run($tarefa),
                ),
                'salvar_arquivo' => new SalvarArquivo($ctx, $p->id),
                'ler_arquivo' => new LerArquivo($ctx),
                'listar_arquivos' => new ListarArquivos($ctx),
                'verificar_sintaxe_php' => new VerificarSintaxePhp($ctx),
                default => throw new InvalidArgumentException("Ferramenta desconhecida na config: $nome"),
            };
        }
        return $tools;
    }

    private function systemPrompt(AgentProfile $p): string
    {
        $equipe = implode("\n", array_map(
            static fn (AgentProfile $a) => "- {$a->nome} ({$a->id}): {$a->cargo}",
            $this->agentes,
        ));
        return <<<TXT
            Você é {$p->nome}, {$p->cargo} no "{$this->config['nome']}".

            {$p->prompt}

            Equipe do escritório:
            $equipe

            Regras gerais:
            - Responda sempre em português do Brasil.
            - Os arquivos do projeto ficam numa pasta compartilhada pela equipe; use as ferramentas para ler e escrever.
            - Ao terminar, responda com um relatório curto: o que foi feito, arquivos criados/alterados e pendências.
            {$this->config['regras_extras']}
            TXT;
    }
}
