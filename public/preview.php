<?php

declare(strict_types=1);

/**
 * Pré-visualização das páginas que a equipe criou.
 *
 *   preview.php/<jobId>/<caminho>     ex.: preview.php/20261214-181357-201531/public/index.html
 *
 * O caminho vem no PATH_INFO para que links relativos da página (css/style.css) funcionem.
 *
 * Segurança (o conteúdo foi escrito por IA, então é tratado como não confiável):
 * - Só arquivos estáticos: PHP e outros tipos NUNCA são executados nem servidos.
 * - CSP "sandbox": a página roda numa origem isolada, sem acesso aos cookies/armazenamento do escritório.
 * - connect-src 'none' e form-action 'none': a página não consegue chamar a API nem enviar dados para fora.
 * - Caminhos validados pelo Workspace (nada fora da pasta do job).
 */

use Escritorio\Office\Workspace;
use Escritorio\Support\App;
use Escritorio\Support\Env;

require dirname(__DIR__) . '/vendor/autoload.php';
App::boot();

const TIPOS = [
    'html' => 'text/html; charset=utf-8',
    'htm' => 'text/html; charset=utf-8',
    'css' => 'text/css; charset=utf-8',
    'js' => 'text/javascript; charset=utf-8',
    'mjs' => 'text/javascript; charset=utf-8',
    'json' => 'application/json; charset=utf-8',
    'txt' => 'text/plain; charset=utf-8',
    'md' => 'text/plain; charset=utf-8',
    'svg' => 'image/svg+xml',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'ico' => 'image/x-icon',
    'woff' => 'font/woff',
    'woff2' => 'font/woff2',
];

// Vale para toda resposta desta rota, inclusive as de erro.
header("Content-Security-Policy: sandbox allow-scripts allow-modals; default-src 'self' 'unsafe-inline' data: blob:; connect-src 'none'; form-action 'none'; frame-ancestors 'self'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

function falhar(int $status, string $mensagem): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo $mensagem;
    exit;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true) && Env::get('PERMITIR_ACESSO_REMOTO') !== '1') {
    falhar(403, 'Acesso permitido só a partir deste computador.');
}

$partes = explode('/', ltrim((string) ($_SERVER['PATH_INFO'] ?? ''), '/'), 2);
$jobId = $partes[0] ?? '';
$caminho = rawurldecode($partes[1] ?? '');

if (!preg_match(App::JOB_ID_REGEX, $jobId) || App::events()->job($jobId) === null) {
    falhar(404, 'Job não encontrado.');
}
$dir = App::root() . '/workspace/' . $jobId;
if (!is_dir($dir)) {
    falhar(404, 'Este job não gerou arquivos.');
}
if ($caminho === '' || str_ends_with($caminho, '/')) {
    $caminho .= 'index.html';
}

$ext = strtolower(pathinfo($caminho, PATHINFO_EXTENSION));
if ($ext === 'php') {
    falhar(415, 'Arquivos PHP não são executados na pré-visualização (só HTML, CSS, JS e imagens).');
}
if (!isset(TIPOS[$ext])) {
    falhar(415, 'Tipo de arquivo não suportado na pré-visualização.');
}

try {
    $arquivo = (new Workspace($dir))->absolute($caminho);
} catch (InvalidArgumentException $e) {
    falhar(404, $e->getMessage());
}

header('Content-Type: ' . TIPOS[$ext]);
header('Content-Length: ' . filesize($arquivo));
readfile($arquivo);
