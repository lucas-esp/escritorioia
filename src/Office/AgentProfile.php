<?php

declare(strict_types=1);

namespace Escritorio\Office;

use Escritorio\Support\Env;

/** Ficha de um membro do escritório, montada a partir de config/escritorios/*.php + .env. */
final class AgentProfile
{
    /** @param list<string> $ferramentas */
    public function __construct(
        public readonly string $id,
        public readonly string $nome,
        public readonly string $cargo,
        public readonly string $mesa,
        public readonly string $avatar,
        public readonly string $cor,
        public readonly string $prompt,
        public readonly array $ferramentas,
        public readonly string $provider,
        public readonly ?string $modelo,
        public readonly string $esforco,
        public readonly int $maxIteracoes,
    ) {}

    /**
     * Ordem de prioridade do provedor/modelo:
     * AGENTE_<ID>_PROVIDER no .env  >  'provider' no arquivo do escritório  >  PROVIDER_PADRAO no .env  >  claude
     *
     * @param array<string, mixed> $c
     */
    public static function fromConfig(string $id, array $c): self
    {
        $envKey = 'AGENTE_' . strtoupper($id);
        // PROVIDER_FORCADO (usado pelo --provider do terminal) passa por cima de tudo.
        $forced = Env::get('PROVIDER_FORCADO');
        if ($forced !== null) {
            $c['provider'] = $forced;
            $c['modelo'] = null;
            putenv("{$envKey}_PROVIDER");
            putenv("{$envKey}_MODELO");
        }
        return new self(
            id: $id,
            nome: $c['nome'],
            cargo: $c['cargo'],
            mesa: $c['mesa'] ?? $c['cargo'],
            avatar: $c['avatar'] ?? '🙂',
            cor: $c['cor'] ?? '#888888',
            prompt: $c['prompt'],
            ferramentas: $c['ferramentas'] ?? [],
            provider: Env::get("{$envKey}_PROVIDER") ?? $c['provider'] ?? Env::get('PROVIDER_PADRAO', 'claude'),
            modelo: Env::get("{$envKey}_MODELO") ?? $c['modelo'] ?? null,
            esforco: $c['esforco'] ?? 'medium',
            maxIteracoes: (int) ($c['max_iteracoes'] ?? 15),
        );
    }
}
