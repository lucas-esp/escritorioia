<?php

declare(strict_types=1);

namespace Escritorio\Office;

use PDO;

/**
 * Tudo o que acontece no escritório vira um evento no SQLite.
 * A interface visual só precisa ler esta tabela para animar os agentes.
 */
final class EventStore
{
    private PDO $db;

    public function __construct(string $path)
    {
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        $this->db = new PDO('sqlite:' . $path, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->db->exec('PRAGMA journal_mode = WAL'); // permite ler (web) enquanto o job escreve (CLI)
        $this->db->exec('PRAGMA busy_timeout = 5000');
        $this->db->exec(<<<SQL
            CREATE TABLE IF NOT EXISTS jobs (
                id TEXT PRIMARY KEY,
                escritorio TEXT NOT NULL,
                pedido TEXT NOT NULL,
                status TEXT NOT NULL,
                resultado TEXT,
                criado_em TEXT NOT NULL,
                concluido_em TEXT
            );
            CREATE TABLE IF NOT EXISTS eventos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                job_id TEXT NOT NULL,
                agente TEXT,
                tipo TEXT NOT NULL,
                dados TEXT NOT NULL,
                criado_em TEXT NOT NULL
            );
            CREATE INDEX IF NOT EXISTS idx_eventos_job ON eventos(job_id, id);
        SQL);

        // Migração: coluna de opções do job (ex.: provedor escolhido na tela).
        $cols = array_column($this->db->query('PRAGMA table_info(jobs)')->fetchAll(PDO::FETCH_ASSOC), 'name');
        if (!in_array('opcoes', $cols, true)) {
            $this->db->exec('ALTER TABLE jobs ADD COLUMN opcoes TEXT');
        }
    }

    /**
     * @param 'na_fila'|'executando' $status
     * @param array<string, mixed>   $opcoes
     */
    public function createJob(string $id, string $office, string $pedido, string $status = 'executando', array $opcoes = []): void
    {
        $this->db->prepare('INSERT INTO jobs (id, escritorio, pedido, status, criado_em, opcoes) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$id, $office, $pedido, $status, self::now(), json_encode($opcoes, JSON_UNESCAPED_UNICODE)]);
    }

    public function markRunning(string $id): void
    {
        $this->db->prepare("UPDATE jobs SET status = 'executando' WHERE id = ?")->execute([$id]);
    }

    public function finishJob(string $id, string $status, string $resultado): void
    {
        $this->db->prepare('UPDATE jobs SET status = ?, resultado = ?, concluido_em = ? WHERE id = ?')
            ->execute([$status, $resultado, self::now(), $id]);
    }

    /** @var list<callable(string, ?string, string, array<string, mixed>): void> */
    private array $listeners = [];

    /** Registra uma função chamada a cada evento (ex.: imprimir no terminal). */
    public function listen(callable $fn): void
    {
        $this->listeners[] = $fn;
    }

    /** @param array<string, mixed> $dados */
    public function emit(string $jobId, ?string $agente, string $tipo, array $dados = []): void
    {
        $this->db->prepare('INSERT INTO eventos (job_id, agente, tipo, dados, criado_em) VALUES (?, ?, ?, ?, ?)')
            ->execute([$jobId, $agente, $tipo, json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), self::now()]);
        foreach ($this->listeners as $fn) {
            $fn($jobId, $agente, $tipo, $dados);
        }
    }

    /** @return list<array<string, mixed>> */
    public function eventsAfter(string $jobId, int $afterId = 0): array
    {
        $st = $this->db->prepare('SELECT * FROM eventos WHERE job_id = ? AND id > ? ORDER BY id');
        $st->execute([$jobId, $afterId]);
        return array_map(static function (array $row) {
            $row['dados'] = json_decode($row['dados'], true);
            return $row;
        }, $st->fetchAll(PDO::FETCH_ASSOC));
    }

    /** @return list<array<string, mixed>> */
    public function latestJobs(int $limit = 20): array
    {
        $st = $this->db->prepare('SELECT * FROM jobs ORDER BY criado_em DESC LIMIT ?');
        $st->bindValue(1, $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function job(string $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM jobs WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private static function now(): string
    {
        return (new \DateTimeImmutable())->format('Y-m-d H:i:s.v');
    }
}
