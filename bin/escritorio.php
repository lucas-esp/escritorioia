<?php

declare(strict_types=1);

/**
 * Uso:
 *   php bin/escritorio.php "crie uma API de tarefas com tela de cadastro"
 *   php bin/escritorio.php --escritorio=dev --provider=fake "pedido de teste"
 *
 * --provider força todos os agentes a usar um provedor (claude, gemini, fake).
 */

use Escritorio\Llm\ProviderFactory;
use Escritorio\Office\EventStore;
use Escritorio\Office\Office;
use Escritorio\Support\Env;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
Env::load($root . '/.env');

$opts = getopt('', ['escritorio:', 'provider:'], $rest);
$pedido = trim(implode(' ', array_slice($argv, $rest)));
if ($pedido === '') {
    fwrite(STDERR, "Uso: php bin/escritorio.php [--escritorio=dev] [--provider=claude|gemini|fake] \"seu pedido\"\n");
    exit(1);
}
if (isset($opts['provider'])) {
    putenv('PROVIDER_FORCADO=' . $opts['provider']);
}

$events = new EventStore($root . '/storage/escritorio.sqlite');
$office = Office::load($root . '/config/escritorios', $opts['escritorio'] ?? 'dev', new ProviderFactory(), $events, $root . '/workspace');

$jobId = Office::newJobId();
echo "Job $jobId | {$office->config['nome']}\n";
foreach ($office->agentes as $a) {
    echo "  {$a->avatar} {$a->nome} ({$a->cargo}) -> {$a->provider}" . ($a->modelo ? " / {$a->modelo}" : '') . "\n";
}
echo "Arquivos em: workspace/$jobId\n\n";

// Mostra no terminal cada evento (é o mesmo fluxo que a tela visual vai ler do banco).
$events->listen(static function (string $job, ?string $agente, string $tipo, array $d) use ($office): void {
    $who = ($agente !== null && isset($office->agentes[$agente]))
        ? $office->agentes[$agente]->avatar . ' ' . $office->agentes[$agente]->nome
        : '🏢';
    $line = match ($tipo) {
        'delegacao' => "delegou para {$d['para']}: " . mb_substr(str_replace("\n", ' ', $d['tarefa']), 0, 140),
        'mensagem' => mb_substr(str_replace("\n", ' ', $d['texto']), 0, 200),
        'ferramenta' => "usou {$d['nome']}" . (isset($d['args']['caminho']) ? " ({$d['args']['caminho']})" : ''),
        'arquivo' => "salvou {$d['caminho']} ({$d['bytes']} bytes)",
        'erro' => "ERRO: {$d['mensagem']}",
        'uso' => ($d['entrada'] + $d['saida']) > 0 ? "tokens: {$d['entrada']} entrada / {$d['saida']} saída ({$d['modelo']})" : null,
        default => null,
    };
    if ($line !== null) {
        echo "[$who] $line\n";
    }
});

$resultado = $office->run($pedido, $jobId);
echo "\n===== Relatório final =====\n$resultado\n";
