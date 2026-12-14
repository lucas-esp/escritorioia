<?php

declare(strict_types=1);

namespace Escritorio\Support;

use RuntimeException;

/** Leitor mínimo de .env (sem dependência externa). */
final class Env
{
    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            $value = trim($value, "\"'");
            // Valor vazio é ignorado (uma ANTHROPIC_API_KEY vazia esconderia o login do `ant auth login`).
            // Variável já definida no sistema tem prioridade sobre o .env.
            if ($value !== '' && getenv($key) === false) {
                putenv("$key=$value");
                $_ENV[$key] = $value;
            }
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $v = getenv($key);
        return ($v === false || $v === '') ? $default : $v;
    }

    public static function require(string $key): string
    {
        return self::get($key) ?? throw new RuntimeException("Defina $key no arquivo .env");
    }
}
