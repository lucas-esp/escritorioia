<?php

declare(strict_types=1);

// CSP restrita: só scripts/estilos deste próprio site, nada de código inline de terceiros.
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Escritório IA</title>
    <link rel="stylesheet" href="assets/escritorio.css">
    <script src="assets/escritorio.js" defer></script>
</head>
<body>
<header class="topo">
    <div class="marca">
        <span class="logo" aria-hidden="true"></span>
        <div>
            <h1>Escritório IA</h1>
            <p id="nome-escritorio">carregando…</p>
        </div>
    </div>
    <div class="placar" aria-live="polite">
        <button type="button" id="btn-ver-pagina" hidden>▶ Ver página</button>
        <span id="status-job" class="pilula">sem job</span>
        <span class="pilula" title="Tokens usados neste job"><b id="tokens">0</b> tokens</span>
    </div>
</header>

<main class="layout">
    <section class="sala" aria-label="Escritório">
        <div class="quadro" id="quadro">
            <span class="quadro-titulo">Pedido do cliente</span>
            <p id="quadro-texto">Envie um pedido para a equipe começar.</p>
        </div>
        <div class="fileira lider" id="fileira-lider"></div>
        <div class="fileira equipe" id="fileira-equipe"></div>
        <div class="camada-voo" id="camada-voo" aria-hidden="true"></div>
    </section>

    <aside class="painel">
        <form id="form-pedido" class="cartao">
            <h2>Novo pedido</h2>
            <label for="pedido">O que a equipe deve fazer?</label>
            <textarea id="pedido" maxlength="4000" rows="4" required placeholder="Ex.: Crie uma API de tarefas com tela de cadastro"></textarea>
            <div class="linha">
                <label for="provider">IA</label>
                <select id="provider">
                    <option value="">Padrão do .env</option>
                    <option value="fake">Simulação (grátis)</option>
                    <option value="claude">Claude</option>
                    <option value="gemini">Gemini</option>
                </select>
                <button type="submit" id="btn-enviar">Enviar</button>
            </div>
            <p class="erro" id="erro-form" role="alert"></p>
        </form>

        <div class="cartao">
            <div class="cartao-topo">
                <h2>Jobs</h2>
                <button type="button" id="btn-replay" class="secundario" disabled title="Rever a animação do job selecionado">▶ Replay</button>
            </div>
            <ul id="lista-jobs" class="lista-jobs"></ul>
        </div>

        <div class="cartao abas">
            <div class="abas-botoes" role="tablist">
                <button type="button" role="tab" aria-selected="true" data-aba="feed">Atividade</button>
                <button type="button" role="tab" aria-selected="false" data-aba="arquivos">Arquivos</button>
                <button type="button" role="tab" aria-selected="false" data-aba="relatorio">Relatório</button>
            </div>
            <ol id="aba-feed" class="feed" role="tabpanel"></ol>
            <div id="aba-arquivos" class="arquivos" role="tabpanel" hidden>
                <ul id="lista-arquivos"></ul>
                <pre id="visualizador" class="visualizador" hidden></pre>
            </div>
            <pre id="aba-relatorio" class="relatorio" role="tabpanel" hidden>O relatório final aparece aqui quando o job terminar.</pre>
        </div>
    </aside>
</main>

<dialog id="dlg-preview" class="dlg-preview" aria-labelledby="preview-titulo">
    <div class="preview-topo">
        <strong id="preview-titulo">Pré-visualização</strong>
        <span class="preview-aviso">Página isolada: sem acesso ao escritório nem à internet. PHP não é executado.</span>
        <a id="preview-nova-aba" href="#" target="_blank" rel="noopener noreferrer">Abrir em nova aba ↗</a>
        <button type="button" id="preview-fechar" class="secundario" aria-label="Fechar">✕</button>
    </div>
    <iframe id="preview-frame" title="Página gerada pela equipe" sandbox="allow-scripts allow-modals"></iframe>
</dialog>

<template id="tpl-mesa">
    <article class="posto" data-estado="ocioso">
        <div class="balao" hidden></div>
        <div class="pensando" aria-hidden="true"><i></i><i></i><i></i></div>
        <div class="robo" aria-hidden="true">
            <svg viewBox="0 0 16 16" shape-rendering="crispEdges">
                <rect class="antena-ponta" x="7" y="0" width="2" height="1"/>
                <rect class="laranja-escuro" x="7" y="1" width="2" height="1"/>
                <rect class="laranja" x="3" y="2" width="10" height="6"/>
                <rect class="laranja-claro" x="3" y="2" width="10" height="1"/>
                <rect class="visor" x="4" y="3" width="8" height="4"/>
                <g class="olhos">
                    <rect class="olho" x="5" y="4" width="2" height="2"/>
                    <rect class="olho" x="9" y="4" width="2" height="2"/>
                </g>
                <rect class="laranja-escuro" x="6" y="8" width="4" height="1"/>
                <rect class="laranja" x="4" y="9" width="8" height="4"/>
                <rect class="gravata" x="7" y="9" width="2" height="3"/>
                <g class="braco-e"><rect class="laranja" x="2" y="9" width="2" height="3"/></g>
                <g class="braco-d"><rect class="laranja" x="12" y="9" width="2" height="3"/></g>
                <rect class="laranja-escuro" x="5" y="13" width="2" height="2"/>
                <rect class="laranja-escuro" x="9" y="13" width="2" height="2"/>
            </svg>
        </div>
        <div class="mesa">
            <div class="monitor"><span class="tela">—</span></div>
            <div class="tampo">
                <span class="placa"></span>
                <span class="postit" hidden></span>
            </div>
        </div>
        <p class="nome"></p>
    </article>
</template>
</body>
</html>
