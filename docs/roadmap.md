# Roadmap

Veja também: [[arquitetura]] · [[decisoes]]

## ✅ Parte 1: Núcleo (concluída em 14/12/2026)
- Camada de IA trocável (Claude, Gemini, Fake)
- Escritório `dev` com 5 agentes: Tech Lead, Back-end, Front-end, Segurança, QA
- Delegação, ferramentas de arquivo, `php -l`, pasta isolada por job
- Registro de eventos em SQLite
- Comando de terminal com acompanhamento ao vivo

## ✅ Parte 2: Escritório visual (concluída em 14/12/2026)
- Robôs em pixel art (laranja, com uma cor de destaque por agente), sentados em mesas com plaquinha da função
- Post-it com a tarefa delegada, monitor mostrando a ferramenta em uso, balões de fala
- Envelope voando da Tech Lead até a mesa de quem recebe a tarefa
- Formulário de pedido (com escolha da IA, inclusive a simulação grátis), lista de jobs e replay
- Abas de atividade, arquivos gerados (com visualizador) e relatório final
- Pré-visualização das páginas geradas, isolada em sandbox
- Trava de commit contra segredos (`.githooks/pre-commit`)

## Parte 3: Robustez
- Testar o adaptador do Gemini com chave real
- Custo por job (tokens × preço) na tela
- Retomar job interrompido; cancelar job
- Testes automatizados (PHPUnit) do próprio sistema

## Parte 4: Escritório de cortes/edição de vídeo
- Nova config `config/escritorios/cortes.php` (roteirista, editor, legendador, revisor...)
- Ferramentas novas (transcrição, FFmpeg para cortes)

## Ideias
- Migrar SQLite → MySQL na hora de hospedar
- Mais provedores (OpenAI, Ollama local)
