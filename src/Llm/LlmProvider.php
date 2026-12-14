<?php

declare(strict_types=1);

namespace Escritorio\Llm;

/**
 * O contrato que todo provedor de IA cumpre.
 * O resto do sistema (agentes, escritório) só conhece esta interface,
 * por isso trocar Claude por Gemini é mudar uma linha no .env.
 */
interface LlmProvider
{
    /** Nome curto do provedor: 'claude', 'gemini', 'fake'... */
    public function name(): string;

    public function model(): string;

    /**
     * @param list<Message>        $messages
     * @param list<ToolDefinition> $tools
     * @param 'low'|'medium'|'high' $effort quanto o modelo deve "pensar" (cada provedor interpreta)
     */
    public function chat(
        string $system,
        array $messages,
        array $tools = [],
        string $effort = 'medium',
        int $maxTokens = 32000,
    ): LlmResponse;
}
