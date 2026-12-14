<?php

declare(strict_types=1);

/**
 * Roda em segundo plano um job criado pela tela.
 * Uso (feito automaticamente pela API): php bin/worker.php <jobId>
 */

use Escritorio\Support\App;

require dirname(__DIR__) . '/vendor/autoload.php';
App::boot();

$jobId = $argv[1] ?? '';
if (!preg_match(App::JOB_ID_REGEX, $jobId)) {
    fwrite(STDERR, "jobId inválido\n");
    exit(1);
}

$job = App::events()->job($jobId);
if ($job === null || $job['status'] !== 'na_fila') {
    fwrite(STDERR, "Job $jobId não existe ou já foi executado\n");
    exit(1);
}

$opcoes = json_decode((string) $job['opcoes'], true) ?: [];
if (!empty($opcoes['provider'])) {
    putenv('PROVIDER_FORCADO=' . $opcoes['provider']);
}

App::office($job['escritorio'])->run($job['pedido'], $jobId);
