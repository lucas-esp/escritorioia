<?php

declare(strict_types=1);

/**
 * API da tela do escritório.
 *
 *   GET  api.php?acao=escritorio                     equipe (nome, função, cor)
 *   GET  api.php?acao=jobs                           últimos jobs
 *   GET  api.php?acao=eventos&job=ID&depois=N        eventos novos de um job
 *   GET  api.php?acao=arquivos&job=ID                arquivos gerados
 *   GET  api.php?acao=arquivo&job=ID&caminho=X       conteúdo de um arquivo
 *   POST api.php?acao=pedido  {pedido, provider}     cria um job e roda em segundo plano
 *
 * Por padrão só responde para o próprio computador: um pedido custa dinheiro de API.
 */

use Escritorio\Office\Office;
use Escritorio\Office\Workspace;
use Escritorio\Support\App;
use Escritorio\Support\Env;

require dirname(__DIR__) . '/vendor/autoload.php';
App::boot();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function responder(mixed $dados, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function erro(string $mensagem, int $status = 400): never
{
    responder(['erro' => $mensagem], $status);
}

function jobIdValido(mixed $id): string
{
    if (!is_string($id) || !preg_match(App::JOB_ID_REGEX, $id) || App::events()->job($id) === null) {
        erro('Job não encontrado.', 404);
    }
    return $id;
}

// ---- Proteções ----
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true) && Env::get('PERMITIR_ACESSO_REMOTO') !== '1') {
    erro('Acesso permitido só a partir deste computador.', 403);
}

$acao = $_GET['acao'] ?? '';
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($metodo === 'GET') {
        switch ($acao) {
            case 'escritorio':
                $office = App::office();
                responder([
                    'id' => $office->config['id'],
                    'nome' => $office->config['nome'],
                    'lider' => $office->config['lider'],
                    'equipe' => array_values($office->teamSummary()),
                ]);

            case 'jobs':
                responder(array_map(static fn ($j) => [
                    'id' => $j['id'],
                    'pedido' => $j['pedido'],
                    'status' => $j['status'],
                    'criado_em' => $j['criado_em'],
                ], App::events()->latestJobs(30)));

            case 'eventos':
                $job = jobIdValido($_GET['job'] ?? null);
                $depois = max(0, (int) ($_GET['depois'] ?? 0));
                $info = App::events()->job($job);
                responder([
                    'job' => ['id' => $info['id'], 'pedido' => $info['pedido'], 'status' => $info['status'], 'resultado' => $info['resultado']],
                    'eventos' => App::events()->eventsAfter($job, $depois),
                ]);

            case 'arquivos':
                $job = jobIdValido($_GET['job'] ?? null);
                $dir = App::root() . '/workspace/' . $job;
                responder(is_dir($dir) ? (new Workspace($dir))->list() : []);

            case 'arquivo':
                $job = jobIdValido($_GET['job'] ?? null);
                $dir = App::root() . '/workspace/' . $job;
                if (!is_dir($dir)) {
                    erro('Arquivo não encontrado.', 404);
                }
                $conteudo = (new Workspace($dir))->read((string) ($_GET['caminho'] ?? ''));
                responder(['conteudo' => mb_strlen($conteudo) > 200_000 ? mb_substr($conteudo, 0, 200_000) . "\n… (cortado)" : $conteudo]);
        }
        erro('Ação desconhecida.', 404);
    }

    if ($metodo === 'POST' && $acao === 'pedido') {
        // Contra CSRF: só aceita JSON (formulário de outro site não consegue enviar) e da mesma origem.
        if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
            erro('Envie JSON.', 415);
        }
        $origin = $_SERVER['HTTP_ORIGIN'] ?? null;
        if ($origin !== null) {
            $port = parse_url($origin, PHP_URL_PORT);
            $originHost = parse_url($origin, PHP_URL_HOST) . ($port ? ":$port" : '');
            if ($originHost !== ($_SERVER['HTTP_HOST'] ?? '')) {
                erro('Origem não permitida.', 403);
            }
        }

        $body = json_decode((string) file_get_contents('php://input'), true);
        $pedido = trim((string) ($body['pedido'] ?? ''));
        $provider = (string) ($body['provider'] ?? '');
        if ($pedido === '' || mb_strlen($pedido) > 4000) {
            erro('O pedido deve ter entre 1 e 4000 caracteres.');
        }
        if (!in_array($provider, ['', 'claude', 'gemini', 'fake'], true)) {
            erro('Provedor inválido.');
        }

        $jobId = Office::newJobId();
        App::events()->createJob($jobId, 'dev', $pedido, 'na_fila', ['provider' => $provider]);
        iniciarWorker($jobId);
        responder(['job' => $jobId], 201);
    }

    erro('Método não permitido.', 405);
} catch (InvalidArgumentException $e) {
    erro($e->getMessage());
} catch (Throwable $e) {
    error_log((string) $e);
    erro('Erro interno.', 500);
}

/** Dispara bin/worker.php sem esperar ele terminar. $jobId já foi validado pela regex. */
function iniciarWorker(string $jobId): void
{
    $php = Env::get('PHP_CLI', PHP_BINARY);
    $script = App::root() . '/bin/worker.php';
    $logDir = App::root() . '/storage/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0775, true);
    }
    $log = "$logDir/$jobId.log";

    if (PHP_OS_FAMILY === 'Windows') {
        $cmd = 'start "" /B ' . escapeshellarg($php) . ' ' . escapeshellarg($script) . ' ' . $jobId . ' > ' . escapeshellarg($log) . ' 2>&1';
        pclose(popen($cmd, 'r'));
    } else {
        exec(escapeshellarg($php) . ' ' . escapeshellarg($script) . ' ' . $jobId . ' > ' . escapeshellarg($log) . ' 2>&1 &');
    }
}
