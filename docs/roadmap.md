# Roadmap

Veja também: [[arquitetura]] · [[decisoes]]

## ✅ Parte 1: Núcleo (concluída em 14/12/2026)
- Camada de IA trocável (Claude, Gemini, Fake)
- Escritório `dev` com 5 agentes: Tech Lead, Back-end, Front-end, Segurança, QA
- Delegação, ferramentas de arquivo, `php -l`, pasta isolada por job
- Registro de eventos em SQLite
- Comando de terminal com acompanhamento ao vivo

## ⏳ Parte 2: Escritório visual
- Página web com o escritório desenhado: mesas, avatares, balões de fala
- Animação a partir dos eventos (quem está pensando, delegando, salvando arquivo)
- Formulário para enviar pedidos e histórico de jobs
- Visualizador dos arquivos gerados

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
