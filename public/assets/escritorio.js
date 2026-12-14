/**
 * Escritório IA: tela.
 * Lê os eventos do job pela API e transforma cada um numa animação na sala.
 * Todo texto vindo da IA entra com textContent (nunca innerHTML), para não abrir brecha de XSS.
 */
'use strict';

const API = 'api.php';
const POLL_MS = 1000;
const PASSO_MS = 450;          // intervalo entre eventos animados (ao vivo)
const PASSO_REPLAY_MS = 750;   // intervalo no replay
const BALAO_MS = 7000;

const $ = (sel) => document.querySelector(sel);

const estado = {
    escritorio: null,
    postos: new Map(),   // id do agente -> { el, dados, timerBalao }
    job: null,           // id do job selecionado
    status: null,
    ultimoId: 0,
    fila: [],
    processando: false,
    animar: true,
    passo: PASSO_MS,
    tokens: 0,
    arquivos: new Set(),
    timerPoll: null,
    geracao: 0,          // invalida o que estava em andamento ao trocar de job
};

// ---------- API ----------
async function api(params, opcoes = {}) {
    const url = `${API}?${new URLSearchParams(params)}`;
    const resp = await fetch(url, { headers: { Accept: 'application/json' }, ...opcoes });
    const dados = await resp.json().catch(() => ({ erro: 'Resposta inválida do servidor.' }));
    if (!resp.ok) throw new Error(dados.erro || `HTTP ${resp.status}`);
    return dados;
}

// ---------- Montagem da sala ----------
function montarSala(escritorio) {
    $('#nome-escritorio').textContent = escritorio.nome;
    const tpl = $('#tpl-mesa');
    for (const ag of escritorio.equipe) {
        const el = tpl.content.firstElementChild.cloneNode(true);
        el.style.setProperty('--cor', ag.cor);
        el.dataset.agente = ag.id;
        el.querySelector('.placa').textContent = ag.mesa;
        mostrarModelo(el, ag.nome, ag.provider, ag.modelo);
        el.setAttribute('aria-label', `${ag.nome}, ${ag.mesa}`);
        (ag.lider ? $('#fileira-lider') : $('#fileira-equipe')).append(el);
        estado.postos.set(ag.id, { el, dados: ag, timerBalao: null });
    }
}

function mostrarModelo(el, nome, provider, modelo) {
    const linha = el.querySelector('.nome');
    const b = document.createElement('b');
    b.textContent = nome;
    const rotulo = provider === 'fake' ? 'simulação' : (modelo || provider);
    linha.replaceChildren(b, document.createElement('br'), rotulo);
}

function limparSala() {
    for (const p of estado.postos.values()) {
        p.el.dataset.estado = 'ocioso';
        p.el.classList.remove('feito', 'com-erro', 'recebeu');
        p.el.querySelector('.balao').hidden = true;
        p.el.querySelector('.postit').hidden = true;
        p.el.querySelector('.tela').textContent = '—';
        clearTimeout(p.timerBalao);
    }
    $('#camada-voo').replaceChildren();
    $('#quadro-texto').textContent = 'Envie um pedido para a equipe começar.';
    $('#aba-feed').replaceChildren();
    $('#lista-arquivos').replaceChildren();
    $('#visualizador').hidden = true;
    $('#aba-relatorio').textContent = 'O relatório final aparece aqui quando o job terminar.';
    estado.tokens = 0;
    estado.arquivos.clear();
    $('#tokens').textContent = '0';
    $('#btn-ver-pagina').hidden = true;
    if ($('#dlg-preview').open) $('#dlg-preview').close();
}

async function carregarArquivos() {
    const job = estado.job;
    const arquivos = await api({ acao: 'arquivos', job }).catch(() => []);
    if (job !== estado.job) return; // trocou de job enquanto carregava
    arquivos.forEach((a) => adicionarArquivo(a.caminho));
    if (!estado.arquivos.size && !$('#lista-arquivos .vazio')) {
        $('#lista-arquivos').replaceChildren(Object.assign(document.createElement('li'), { className: 'vazio', textContent: 'Nenhum arquivo ainda.' }));
    }
}

// ---------- Ações visuais ----------
const posto = (id) => estado.postos.get(id);
const nomeDe = (id) => posto(id)?.dados.nome ?? 'Escritório';
const corDe = (id) => posto(id)?.dados.cor ?? '#b5aaa2';
const curto = (txt, n) => (txt.length > n ? txt.slice(0, n - 1) + '…' : txt);

function falar(id, texto, erro = false) {
    const p = posto(id);
    if (!p) return;
    const balao = p.el.querySelector('.balao');
    balao.textContent = curto(texto.replace(/\s+/g, ' ').trim(), 150);
    balao.classList.toggle('erro', erro);
    balao.hidden = false;
    // Reinicia a animação de entrada
    balao.style.animation = 'none';
    void balao.offsetWidth;
    balao.style.animation = '';
    clearTimeout(p.timerBalao);
    p.timerBalao = setTimeout(() => { balao.hidden = true; }, BALAO_MS);
}

function mudarEstado(id, novo) {
    const p = posto(id);
    if (p) p.el.dataset.estado = novo;
}

function telaMonitor(id, texto) {
    const p = posto(id);
    if (p) p.el.querySelector('.tela').textContent = texto;
}

function postit(id, texto) {
    const p = posto(id);
    if (!p) return;
    const nota = p.el.querySelector('.postit');
    nota.textContent = curto(texto, 90);
    nota.title = texto;
    nota.hidden = false;
}

function pulsar(id, classe, ms = 1200) {
    const p = posto(id);
    if (!p || !estado.animar) return;
    p.el.classList.remove(classe);
    void p.el.offsetWidth;
    p.el.classList.add(classe);
    setTimeout(() => p.el.classList.remove(classe), ms);
}

function centro(el) {
    const sala = $('.sala').getBoundingClientRect();
    const r = el.getBoundingClientRect();
    return { x: r.left - sala.left + r.width / 2, y: r.top - sala.top + r.height / 2 };
}

function voarEnvelope(de, para) {
    const a = posto(de), b = posto(para);
    if (!a || !b || !estado.animar) return;
    const env = document.createElement('div');
    env.className = 'envelope';
    env.style.setProperty('--cor', b.dados.cor);
    $('#camada-voo').append(env);
    const p1 = centro(a.el.querySelector('.robo'));
    const p2 = centro(b.el.querySelector('.tampo'));
    const meio = { x: (p1.x + p2.x) / 2, y: Math.min(p1.y, p2.y) - 60 };
    env.animate([
        { transform: `translate(${p1.x - 13}px, ${p1.y - 9}px) rotate(-10deg) scale(0.6)` },
        { transform: `translate(${meio.x - 13}px, ${meio.y - 9}px) rotate(8deg) scale(1.15)`, offset: 0.5 },
        { transform: `translate(${p2.x - 13}px, ${p2.y - 9}px) rotate(0deg) scale(0.8)` },
    ], { duration: 900, easing: 'ease-in-out', fill: 'forwards' }).finished.then(() => {
        env.remove();
        pulsar(para, 'recebeu', 800);
    });
}

function arquivoVoando(id, caminho) {
    const p = posto(id);
    if (!p || !estado.animar) return;
    const tag = document.createElement('div');
    tag.className = 'arquivo-voando';
    tag.textContent = '📄 ' + caminho.split('/').pop();
    $('#camada-voo').append(tag);
    const c = centro(p.el.querySelector('.robo'));
    tag.animate([
        { transform: `translate(${c.x - 30}px, ${c.y}px)`, opacity: 0 },
        { transform: `translate(${c.x - 30}px, ${c.y - 30}px)`, opacity: 1, offset: 0.25 },
        { transform: `translate(${c.x - 30}px, ${c.y - 70}px)`, opacity: 0 },
    ], { duration: 1600, easing: 'ease-out' }).finished.then(() => tag.remove());
}

// ---------- Feed, arquivos, relatório ----------
function noFeed(agente, texto, erro = false) {
    const li = document.createElement('li');
    li.style.setProperty('--cor', corDe(agente));
    if (erro) li.classList.add('erro-ev');
    const b = document.createElement('b');
    b.textContent = agente ? nomeDe(agente) : '🏢';
    li.append(b, ' ' + texto);
    const feed = $('#aba-feed');
    const noFim = feed.scrollTop + feed.clientHeight >= feed.scrollHeight - 30;
    feed.append(li);
    if (noFim) feed.scrollTop = feed.scrollHeight;
}

const ehPagina = (caminho) => /\.html?$/i.test(caminho);

function adicionarArquivo(caminho) {
    if (estado.arquivos.has(caminho)) return;
    estado.arquivos.add(caminho);
    $('#lista-arquivos .vazio')?.remove();
    const li = document.createElement('li');
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.textContent = caminho;
    btn.addEventListener('click', () => abrirArquivo(caminho));
    li.append(btn);
    if (ehPagina(caminho)) {
        const ver = document.createElement('button');
        ver.type = 'button';
        ver.className = 'ver';
        ver.textContent = '▶ Ver';
        ver.title = 'Abrir a página numa janela isolada';
        ver.addEventListener('click', () => verPagina(caminho));
        li.append(ver);
    }
    $('#lista-arquivos').append(li);
    atualizarBotaoPagina();
}

/** Página principal do job: public/index.html > index.html > primeiro .html. */
function paginaPrincipal() {
    const paginas = [...estado.arquivos].filter(ehPagina);
    return paginas.find((p) => p === 'public/index.html')
        ?? paginas.find((p) => p === 'index.html')
        ?? paginas.find((p) => p.endsWith('/index.html'))
        ?? paginas[0]
        ?? null;
}

function atualizarBotaoPagina() {
    $('#btn-ver-pagina').hidden = paginaPrincipal() === null;
}

function urlPreview(caminho) {
    const partes = caminho.split('/').map(encodeURIComponent).join('/');
    return `preview.php/${encodeURIComponent(estado.job)}/${partes}`;
}

function verPagina(caminho) {
    const url = urlPreview(caminho);
    $('#preview-titulo').textContent = caminho;
    $('#preview-nova-aba').href = url;
    $('#preview-frame').src = url;
    $('#dlg-preview').showModal();
}

$('#btn-ver-pagina').addEventListener('click', () => {
    const p = paginaPrincipal();
    if (p) verPagina(p);
});
$('#preview-fechar').addEventListener('click', () => $('#dlg-preview').close());
$('#dlg-preview').addEventListener('close', () => { $('#preview-frame').src = 'about:blank'; });

async function abrirArquivo(caminho) {
    const vis = $('#visualizador');
    vis.hidden = false;
    vis.textContent = 'Carregando…';
    try {
        const r = await api({ acao: 'arquivo', job: estado.job, caminho });
        vis.textContent = r.conteudo;
    } catch (e) {
        vis.textContent = 'Erro: ' + e.message;
    }
}

function atualizarStatus(status) {
    estado.status = status;
    const pilula = $('#status-job');
    const nomes = { na_fila: 'na fila', executando: 'trabalhando…', concluido: 'concluído', falhou: 'falhou' };
    pilula.textContent = nomes[status] ?? status ?? 'sem job';
    pilula.className = 'pilula ' + (status ?? '');
}

// ---------- Eventos -> animação ----------
function aplicar(ev) {
    const { agente, tipo } = ev;
    const d = ev.dados || {};
    const lider = estado.escritorio.lider;

    switch (tipo) {
        case 'job_iniciado':
            $('#quadro-texto').textContent = d.pedido;
            noFeed(null, 'Pedido recebido: ' + curto(d.pedido, 200));
            break;

        case 'status':
            mudarEstado(agente, d.status);
            if (d.status === 'trabalhando' && d.tarefa) {
                postit(agente, agente === lider ? 'Pedido do cliente' : d.tarefa);
                telaMonitor(agente, 'Nova tarefa');
            } else if (d.status === 'pensando') {
                telaMonitor(agente, 'pensando…');
            }
            break;

        case 'mensagem':
            falar(agente, d.texto);
            noFeed(agente, d.texto);
            break;

        case 'delegacao': {
            const alvo = posto(d.para);
            const mesa = alvo ? alvo.dados.mesa : d.para;
            falar(agente, `📨 ${mesa}: ${d.tarefa}`);
            voarEnvelope(agente, d.para);
            postit(d.para, d.tarefa);
            noFeed(agente, `delegou para ${alvo ? alvo.dados.nome : d.para} (${mesa}): ${curto(d.tarefa, 300)}`);
            break;
        }

        case 'ferramenta': {
            const alvo = d.args?.caminho ? ' ' + d.args.caminho : '';
            if (d.nome !== 'delegar_tarefa') {
                telaMonitor(agente, `> ${d.nome}${alvo}`);
                noFeed(agente, `usou ${d.nome}${alvo}`);
            }
            break;
        }

        case 'arquivo':
            adicionarArquivo(d.caminho);
            arquivoVoando(agente, d.caminho);
            noFeed(agente, `salvou ${d.caminho} (${d.bytes} bytes)`);
            break;

        case 'erro':
            if (agente) {
                falar(agente, '⚠ ' + d.mensagem, true);
                pulsar(agente, 'com-erro', 900);
            }
            noFeed(agente, 'ERRO: ' + d.mensagem, true);
            break;

        case 'uso':
            // Mostra a IA que realmente atendeu este job (pode ser diferente da configuração padrão).
            if (posto(agente)) mostrarModelo(posto(agente).el, nomeDe(agente), d.provider, d.modelo);
            estado.tokens += (d.entrada || 0) + (d.saida || 0);
            $('#tokens').textContent = estado.tokens.toLocaleString('pt-BR');
            break;

        case 'concluiu':
            telaMonitor(agente, '✓ entregue');
            pulsar(agente, 'feito', 1100);
            break;

        case 'job_concluido':
            $('#aba-relatorio').textContent = d.resultado;
            noFeed(null, 'Job finalizado. O relatório está na aba "Relatório".');
            for (const id of estado.postos.keys()) mudarEstado(id, 'ocioso');
            break;
    }
}

// Tipos que não precisam de pausa visual
const INSTANTANEOS = new Set(['uso', 'status']);

async function processarFila() {
    if (estado.processando) return;
    estado.processando = true;
    const geracao = estado.geracao;
    while (estado.fila.length && geracao === estado.geracao) {
        const ev = estado.fila.shift();
        aplicar(ev);
        if (estado.animar && !INSTANTANEOS.has(ev.tipo)) {
            await new Promise((r) => setTimeout(r, ev.tipo === 'delegacao' ? estado.passo + 600 : estado.passo));
        }
    }
    estado.processando = false;
}

// ---------- Seleção de job, polling e replay ----------
async function selecionarJob(id, { replay = false } = {}) {
    estado.geracao++;
    clearTimeout(estado.timerPoll);
    estado.job = id;
    estado.ultimoId = 0;
    estado.fila = [];
    estado.processando = false;
    limparSala();
    marcarJobAtivo(id);
    $('#btn-replay').disabled = false;

    const r = await api({ acao: 'eventos', job: id, depois: 0 });
    atualizarStatus(r.job.status);
    const terminado = ['concluido', 'falhou'].includes(r.job.status);

    // Job antigo: mostra o estado final direto. Replay ou job em andamento: anima.
    estado.animar = replay || !terminado;
    estado.passo = replay ? PASSO_REPLAY_MS : PASSO_MS;
    receber(r);
    if (terminado && !replay) carregarArquivos();
    if (!terminado) agendarPoll();
}

function receber(r) {
    if (r.eventos.length) {
        estado.ultimoId = r.eventos[r.eventos.length - 1].id;
        estado.fila.push(...r.eventos);
        processarFila();
    }
}

function agendarPoll() {
    const geracao = estado.geracao;
    estado.timerPoll = setTimeout(async () => {
        if (geracao !== estado.geracao) return;
        try {
            const r = await api({ acao: 'eventos', job: estado.job, depois: estado.ultimoId });
            if (geracao !== estado.geracao) return;
            const mudou = r.job.status !== estado.status;
            atualizarStatus(r.job.status);
            receber(r);
            if (mudou) carregarJobs();
            if (['concluido', 'falhou'].includes(r.job.status)) return;
        } catch (e) {
            console.warn(e);
        }
        agendarPoll();
    }, POLL_MS);
}

function marcarJobAtivo(id) {
    for (const btn of document.querySelectorAll('#lista-jobs button')) {
        btn.setAttribute('aria-current', btn.dataset.job === id ? 'true' : 'false');
    }
}

async function carregarJobs() {
    const jobs = await api({ acao: 'jobs' });
    const lista = $('#lista-jobs');
    lista.replaceChildren();
    if (!jobs.length) {
        const li = document.createElement('li');
        li.className = 'vazio';
        li.textContent = 'Nenhum job ainda.';
        lista.append(li);
    }
    for (const j of jobs) {
        const li = document.createElement('li');
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.dataset.job = j.id;
        btn.title = j.pedido;
        const ponto = document.createElement('span');
        ponto.className = 'ponto ' + j.status;
        const texto = document.createElement('span');
        texto.className = 'texto';
        texto.textContent = j.pedido;
        btn.append(ponto, texto);
        btn.addEventListener('click', () => selecionarJob(j.id));
        li.append(btn);
        lista.append(li);
    }
    if (estado.job) marcarJobAtivo(estado.job);
    return jobs;
}

// ---------- Formulário e abas ----------
$('#form-pedido').addEventListener('submit', async (e) => {
    e.preventDefault();
    const erro = $('#erro-form');
    const btn = $('#btn-enviar');
    erro.textContent = '';
    btn.disabled = true;
    try {
        const r = await api({ acao: 'pedido' }, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ pedido: $('#pedido').value, provider: $('#provider').value }),
        });
        $('#pedido').value = '';
        await carregarJobs();
        await selecionarJob(r.job);
    } catch (err) {
        erro.textContent = err.message;
    } finally {
        btn.disabled = false;
    }
});

$('#btn-replay').addEventListener('click', () => {
    if (estado.job) selecionarJob(estado.job, { replay: true });
});

for (const aba of document.querySelectorAll('.abas-botoes button')) {
    aba.addEventListener('click', async () => {
        for (const outra of document.querySelectorAll('.abas-botoes button')) {
            outra.setAttribute('aria-selected', String(outra === aba));
            $('#aba-' + outra.dataset.aba).hidden = outra !== aba;
        }
        // Garante a lista completa (inclui arquivos de antes de abrir a tela)
        if (aba.dataset.aba === 'arquivos' && estado.job) await carregarArquivos();
    });
}

// ---------- Início ----------
(async function iniciar() {
    try {
        estado.escritorio = await api({ acao: 'escritorio' });
        montarSala(estado.escritorio);
        const jobs = await carregarJobs();
        if (jobs.length) await selecionarJob(jobs[0].id);
    } catch (e) {
        $('#nome-escritorio').textContent = 'Erro ao carregar: ' + e.message;
    }
})();
