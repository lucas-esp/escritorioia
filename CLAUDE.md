# Escritório de IA

Projeto de portfólio: escritório virtual de agentes de IA em PHP. Um líder recebe o pedido e delega para a equipe.
Escritório atual: `dev` (Tech Lead, Back-end, Front-end, Segurança, QA). Planejado: escritório de cortes/edição de vídeo.

## Comandos

- Rodar um job: `php bin/escritorio.php "pedido"` (opções: `--escritorio=dev`, `--provider=claude|gemini|fake`)
- Testar sem gastar API: `--provider=fake`
- Tela visual: `php -S 127.0.0.1:8000 -t public` → http://127.0.0.1:8000 (a API em `public/api.php` dispara `bin/worker.php <jobId>` em segundo plano)
- Composer fica em `tools/composer.phar`: `php tools/composer.phar <comando>`
- Verificar sintaxe: `php -l arquivo.php`
- Trava de segredos: `.githooks/pre-commit` (ligada por `git config core.hooksPath .githooks`). Nunca usar `--no-verify`.

## Arquitetura

- `src/Llm/`: camada neutra de IA. `LlmProvider` é o contrato; `Providers/` tem Claude (SDK oficial `anthropic-ai/sdk`), Gemini (REST via curl, ainda não testado com chave real) e Fake. Agentes e escritório **nunca** importam nada de um provedor específico.
- `src/Office/`: `Office` monta a equipe a partir de `config/escritorios/<id>.php`; `Agent` roda o loop IA → ferramentas → IA; `EventStore` (SQLite em `storage/`) registra tudo o que acontece, e é a fonte da interface visual; `Workspace` é a pasta de cada job em `workspace/<jobId>/`, com validação de caminho.
- `src/Office/Tools/`: ferramentas dos agentes (uma classe por arquivo, PSR-4).
- `public/`: tela (HTML/CSS/JS puros, sem bibliotecas). O JS faz polling de `api.php?acao=eventos` e converte cada evento em animação. Texto da IA entra sempre via `textContent`. A CSP em `index.php` proíbe script inline. `preview.php/<job>/<caminho>` serve só arquivos estáticos do job com CSP `sandbox` + `connect-src 'none'`: o conteúdo gerado pela IA é não confiável e nunca roda na origem do escritório.
- `.env`: provedor padrão, chaves, override por agente (`AGENTE_<ID>_PROVIDER` / `AGENTE_<ID>_MODELO`).

## Convenções

- Código, comentários, prompts e mensagens em português do Brasil. Nomes de classes em PascalCase.
- Novo provedor: classe em `src/Llm/Providers/` + `case` no `ProviderFactory`.
- Nova ferramenta: classe em `src/Office/Tools/` + `case` em `Office::toolsFor()` + nome na config do escritório.
- Novo escritório: novo arquivo em `config/escritorios/`, sem mudar código, a menos que precise de ferramentas novas.
- Todo caminho vindo da IA passa pelo `Workspace`. Nenhuma ferramenta executa código gerado (só `php -l`).
- Decisões e roadmap ficam em `docs/` (a pasta pode ser aberta como vault do Obsidian).
