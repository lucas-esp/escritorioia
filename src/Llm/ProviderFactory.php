<?php

declare(strict_types=1);

namespace Escritorio\Llm;

use Anthropic\Client;
use Escritorio\Llm\Providers\ClaudeProvider;
use Escritorio\Llm\Providers\FakeProvider;
use Escritorio\Llm\Providers\GeminiProvider;
use Escritorio\Support\Env;
use InvalidArgumentException;

/**
 * Cria o provedor certo a partir do nome. Para adicionar um novo (ex.: OpenAI, Ollama):
 * 1. crie a classe em src/Llm/Providers implementando LlmProvider;
 * 2. adicione um "case" aqui;
 * 3. configure as variáveis no .env.
 */
final class ProviderFactory
{
    private ?Client $claudeClient = null;

    public function make(string $provider, ?string $model = null): LlmProvider
    {
        return match ($provider) {
            'claude' => new ClaudeProvider(
                $this->claudeClient ??= new Client(), // lê ANTHROPIC_API_KEY ou o login do `ant auth login`
                $model ?: Env::get('CLAUDE_MODEL', 'claude-opus-5-5'),
            ),
            'gemini' => new GeminiProvider(
                Env::require('GEMINI_API_KEY'),
                $model ?: Env::require('GEMINI_MODEL'),
            ),
            'fake' => new FakeProvider((int) Env::get('FAKE_DELAY_MS', '600')),
            default => throw new InvalidArgumentException("Provedor desconhecido: '$provider'. Use claude, gemini ou fake."),
        };
    }
}
