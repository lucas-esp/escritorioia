# Decisões

Veja também: [[roadmap]] · [[arquitetura]]

## PHP puro, sem framework (14/12/2026)
Mostra domínio da linguagem no portfólio e mantém o projeto pequeno. Dá para portar para Laravel depois.

## Camada de IA própria, em vez de usar o SDK direto nos agentes (14/12/2026)
Requisito: trocar Claude ↔ Gemini sem mexer nos agentes. O SDK oficial da Anthropic fica isolado no `ClaudeProvider`.

## Loop de ferramentas próprio, em vez do tool runner do SDK (14/12/2026)
O tool runner do SDK só serve para o Claude. Um loop próprio funciona igual para qualquer provedor e permite emitir eventos a cada passo.

## SQLite para eventos (14/12/2026)
Funciona sem servidor e sem configuração. O acesso é via PDO, então migrar para MySQL ao hospedar é simples.

## Agentes não executam código gerado (14/12/2026)
Por segurança, a única "execução" é `php -l` (checagem de sintaxe). Toda escrita fica presa em `workspace/<job>/`.

## Cada delegação começa sem memória (14/12/2026)
O membro da equipe recebe só a tarefa descrita pelo líder e lê os arquivos que precisar. Isso é mais barato e obriga o líder a dar contexto completo.

## Provedor Fake (14/12/2026)
Permite desenvolver e demonstrar a interface sem gastar API.

## Robô próprio em vez do mascote oficial do Claude (14/12/2026)
O mascote laranja do Claude é marca da Anthropic e o repositório é público. Criei um robô original em pixel art
na paleta laranja, com uma cor de destaque por agente (antena, olhos, gravata, mesa).

## Polling em vez de WebSocket/SSE (14/12/2026)
O servidor embutido do PHP atende uma requisição por vez; uma conexão SSE aberta travaria a API.
Polling a cada 1 s em `api.php?acao=eventos&depois=N` é simples e suficiente.

## Job da tela roda em processo separado (14/12/2026)
A API cria o job como "na_fila" e dispara `bin/worker.php` em segundo plano, então a página nunca fica presa esperando a IA.

## Pré-visualização em sandbox (14/12/2026)
O HTML/JS gerado pela IA é não confiável: se rodasse na mesma origem do escritório, poderia chamar a API e criar jobs pagos.
`preview.php` serve só arquivos estáticos com CSP `sandbox` (origem isolada), `connect-src 'none'` e `form-action 'none'`.
O iframe também tem `sandbox`, numa segunda camada. PHP gerado nunca é executado.

## Trava de commit versionada (14/12/2026)
Uma chave de API quase foi commitada dentro do `.env.example`. O hook fica em `.githooks/` (versionado) e o `composer install`
o liga para qualquer pessoa que clonar. Ele mostra arquivo e linha, nunca o valor do segredo.

## Tela só para o próprio computador (14/12/2026)
Cada pedido gasta créditos de API. A API recusa IPs que não sejam 127.0.0.1/::1, exige JSON e a mesma origem no POST
(proteção contra CSRF) e a página usa CSP sem script inline.
