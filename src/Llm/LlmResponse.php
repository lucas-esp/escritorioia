<?php

declare(strict_types=1);

namespace Escritorio\Llm;

final class LlmResponse
{
    /**
     * @param 'end'|'tool_use'|'max_tokens'|'refusal'|'other' $stopReason
     * @param int $inputTokens      total de entrada, INCLUINDO o que veio do cache
     * @param int $cacheReadTokens  parte da entrada lida do cache (mais barata)
     * @param int $cacheWriteTokens parte da entrada gravada no cache (um pouco mais cara)
     */
    public function __construct(
        public readonly Message $message,
        public readonly string $stopReason,
        public readonly int $inputTokens = 0,
        public readonly int $outputTokens = 0,
        public readonly ?string $refusalDetail = null,
        public readonly int $cacheReadTokens = 0,
        public readonly int $cacheWriteTokens = 0,
    ) {}

    public function text(): string
    {
        return $this->message->text;
    }

    /** @return list<ToolCall> */
    public function toolCalls(): array
    {
        return $this->message->toolCalls;
    }
}
