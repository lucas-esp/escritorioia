<?php

declare(strict_types=1);

namespace Escritorio\Llm\Providers;

use Escritorio\Llm\LlmProvider;
use Escritorio\Llm\LlmResponse;
use Escritorio\Llm\Message;
use Escritorio\Llm\ToolCall;
use Escritorio\Llm\ToolDefinition;
use RuntimeException;

/**
 * Adaptador do Google Gemini via REST (o Google não tem SDK oficial de PHP).
 *
 * Credencial: GEMINI_API_KEY no .env. Modelo: GEMINI_MODEL.
 * Ainda NÃO testado contra a API real: validar quando houver uma chave.
 */
final class GeminiProvider implements LlmProvider
{
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
    ) {}

    public function name(): string
    {
        return 'gemini';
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
        // $effort não é enviado: o controle de raciocínio muda entre as gerações do Gemini.
        $body = [
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => array_map($this->toGeminiContent(...), $messages),
            'generationConfig' => ['maxOutputTokens' => $maxTokens],
        ];
        if ($tools !== []) {
            $body['tools'] = [[
                'functionDeclarations' => array_map(fn (ToolDefinition $t) => [
                    'name' => $t->name,
                    'description' => $t->description,
                    'parameters' => $this->cleanSchema($t->parameters),
                ], $tools),
            ]];
        }

        $data = $this->post(sprintf(self::ENDPOINT, rawurlencode($this->model)), $body);

        $candidate = $data['candidates'][0] ?? null;
        if ($candidate === null) {
            $reason = $data['promptFeedback']['blockReason'] ?? 'sem resposta';
            return new LlmResponse(Message::assistant('', [], 'gemini', []), 'refusal', refusalDetail: (string) $reason);
        }

        $parts = $candidate['content']['parts'] ?? [];
        $text = '';
        $calls = [];
        foreach ($parts as $i => $part) {
            if (isset($part['text']) && empty($part['thought'])) {
                $text .= $part['text'];
            }
            if (isset($part['functionCall'])) {
                $fc = $part['functionCall'];
                $calls[] = new ToolCall($fc['id'] ?? ('gemini-' . $i . '-' . bin2hex(random_bytes(4))), $fc['name'], (array) ($fc['args'] ?? []));
            }
        }

        $finish = $candidate['finishReason'] ?? 'STOP';
        $stop = match (true) {
            $calls !== [] => 'tool_use',
            $finish === 'STOP' => 'end',
            $finish === 'MAX_TOKENS' => 'max_tokens',
            in_array($finish, ['SAFETY', 'RECITATION', 'BLOCKLIST', 'PROHIBITED_CONTENT', 'SPII'], true) => 'refusal',
            default => 'other',
        };

        return new LlmResponse(
            // As partes originais (com thoughtSignature) voltam intactas na próxima chamada.
            message: Message::assistant($text, $calls, 'gemini', $parts),
            stopReason: $stop,
            inputTokens: (int) ($data['usageMetadata']['promptTokenCount'] ?? 0),
            outputTokens: (int) ($data['usageMetadata']['candidatesTokenCount'] ?? 0),
            refusalDetail: $stop === 'refusal' ? $finish : null,
        );
    }

    /** @return array<string, mixed> */
    private function toGeminiContent(Message $m): array
    {
        if ($m->role === 'assistant') {
            if ($m->rawProvider === 'gemini' && $m->raw !== []) {
                return ['role' => 'model', 'parts' => $m->raw];
            }
            $parts = [];
            if ($m->text !== '') {
                $parts[] = ['text' => $m->text];
            }
            foreach ($m->toolCalls as $c) {
                $parts[] = ['functionCall' => ['name' => $c->name, 'args' => (object) $c->args]];
            }
            return ['role' => 'model', 'parts' => $parts ?: [['text' => '']]];
        }

        if ($m->toolResults !== []) {
            return ['role' => 'user', 'parts' => array_map(static fn ($r) => [
                'functionResponse' => [
                    'name' => $r->name,
                    'response' => $r->isError ? ['error' => $r->content] : ['result' => $r->content],
                ],
            ], $m->toolResults)];
        }

        return ['role' => 'user', 'parts' => [['text' => $m->text]]];
    }

    /**
     * O Gemini aceita só um subconjunto do JSON Schema: remove o que ele recusa.
     *
     * @param array<string, mixed> $schema
     * @return array<string, mixed>
     */
    private function cleanSchema(array $schema): array
    {
        unset($schema['additionalProperties'], $schema['$schema']);
        if (isset($schema['properties']) && is_array($schema['properties'])) {
            foreach ($schema['properties'] as $k => $prop) {
                $schema['properties'][$k] = is_array($prop) ? $this->cleanSchema($prop) : $prop;
            }
        }
        if (isset($schema['items']) && is_array($schema['items'])) {
            $schema['items'] = $this->cleanSchema($schema['items']);
        }
        return $schema;
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function post(string $url, array $body): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 600,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $this->apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException("Gemini: falha de conexão: $err");
        }
        $data = json_decode((string) $raw, true);
        if ($status >= 400 || !is_array($data)) {
            $msg = is_array($data) ? ($data['error']['message'] ?? $raw) : $raw;
            throw new RuntimeException("Gemini: HTTP $status: $msg");
        }
        return $data;
    }
}
