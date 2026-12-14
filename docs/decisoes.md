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
