<?php

declare(strict_types=1);

namespace Escritorio\Office;

use InvalidArgumentException;

/**
 * Pasta de trabalho de um job. Os agentes só conseguem ler/escrever aqui dentro:
 * todo caminho vindo da IA é validado (sem "..", sem caminho absoluto, sem sair da pasta).
 */
final class Workspace
{
    private const MAX_BYTES = 300_000;

    public readonly string $root;

    public function __construct(string $root)
    {
        if (!is_dir($root)) {
            mkdir($root, 0775, true);
        }
        $this->root = rtrim(str_replace('\\', '/', (string) realpath($root)), '/');
    }

    public function write(string $relative, string $content): int
    {
        if (strlen($content) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Arquivo grande demais (limite ' . self::MAX_BYTES . ' bytes). Divida em arquivos menores.');
        }
        $path = $this->resolve($relative);
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $this->assertInside((string) realpath($dir));
        file_put_contents($path, $content);
        return strlen($content);
    }

    public function read(string $relative): string
    {
        $path = $this->resolve($relative);
        if (!is_file($path)) {
            throw new InvalidArgumentException("Arquivo não existe: $relative");
        }
        $this->assertInside((string) realpath($path));
        return (string) file_get_contents($path);
    }

    /** Caminho absoluto já validado (para ferramentas como o lint de PHP). */
    public function absolute(string $relative): string
    {
        $path = $this->resolve($relative);
        if (!is_file($path)) {
            throw new InvalidArgumentException("Arquivo não existe: $relative");
        }
        $this->assertInside((string) realpath($path));
        return $path;
    }

    /** @return list<array{caminho: string, bytes: int}> */
    public function list(): array
    {
        $out = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->isFile()) {
                $rel = substr(str_replace('\\', '/', $file->getPathname()), strlen($this->root) + 1);
                $out[] = ['caminho' => $rel, 'bytes' => $file->getSize()];
            }
        }
        usort($out, static fn ($a, $b) => strcmp($a['caminho'], $b['caminho']));
        return $out;
    }

    private function resolve(string $relative): string
    {
        $relative = str_replace('\\', '/', trim($relative));
        if ($relative === '' || str_starts_with($relative, '/') || preg_match('#^[a-zA-Z]:#', $relative) || str_contains($relative, "\0")) {
            throw new InvalidArgumentException("Caminho inválido: use um caminho relativo, como 'src/index.php'.");
        }
        foreach (explode('/', $relative) as $segment) {
            if ($segment === '..') {
                throw new InvalidArgumentException('Caminho inválido: ".." não é permitido.');
            }
        }
        return $this->root . '/' . preg_replace('#^(\./)+#', '', $relative);
    }

    private function assertInside(string $real): void
    {
        $real = str_replace('\\', '/', $real);
        if ($real === '' || ($real !== $this->root && !str_starts_with($real . '/', $this->root . '/'))) {
            throw new InvalidArgumentException('Caminho fora da pasta de trabalho.');
        }
    }
}
