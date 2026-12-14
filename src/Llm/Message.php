<?php

declare(strict_types=1);

namespace Escritorio\Llm;

/**
 * Mensagem neutra: não pertence a nenhum provedor.
 * Cada provedor (Claude, Gemini...) converte de/para o seu formato.
 *
 * $raw guarda a resposta original do provedor que gerou a mensagem.
 * Ela é devolvida sem alterações na próxima chamada ao MESMO provedor
 * (o Claude exige isso para os blocos de raciocínio; o Gemini, para as thoughtSignatures).
 */
final class Message
{
    /**
     * @param 'user'|'assistant' $role
     * @param list<ToolCall>   $toolCalls   chamadas de ferramenta feitas pelo assistente
     * @param list<ToolResult> $toolResults resultados devolvidos pelo usuário (nós)
     */
    private function __construct(
        public readonly string $role,
        public readonly string $text = '',
        public readonly array $toolCalls = [],
        public readonly array $toolResults = [],
        public readonly ?string $rawProvider = null,
        public readonly mixed $raw = null,
    ) {}

    public static function user(string $text): self
    {
        return new self('user', $text);
    }

    /** @param list<ToolResult> $results */
    public static function toolResults(array $results): self
    {
        return new self('user', toolResults: $results);
    }

    /** @param list<ToolCall> $toolCalls */
    public static function assistant(string $text, array $toolCalls, string $rawProvider, mixed $raw): self
    {
        return new self('assistant', $text, $toolCalls, [], $rawProvider, $raw);
    }
}
