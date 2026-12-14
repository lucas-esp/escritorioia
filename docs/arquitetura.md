# Arquitetura

Veja também: [[roadmap]] · [[decisoes]]

```
Pedido do cliente
      │
      ▼
 ┌───────────┐  delegar_tarefa   ┌────────────┐
 │ Tech Lead │ ────────────────▶ │ Back-end   │──┐
 │ (Marina)  │ ◀──── relatório ─ ├────────────┤  │ salvar/ler arquivos
 └───────────┘                   │ Front-end  │  ▼
      │                          ├────────────┤ workspace/<job>/
      │                          │ Segurança  │
      ▼                          ├────────────┤
 Relatório final                 │ QA         │
                                 └────────────┘
 Tudo que acontece ──▶ EventStore (SQLite) ──▶ tela visual / terminal
```

## Camadas

| Camada | Pasta | Responsabilidade |
|---|---|---|
| IA | `src/Llm` | Falar com Claude/Gemini/Fake num formato neutro |
| Escritório | `src/Office` | Equipe, loop dos agentes, eventos, pasta de trabalho |
| Ferramentas | `src/Office/Tools` | O que os agentes podem fazer |
| Configuração | `config/escritorios` | Quem trabalha em cada escritório e como |

## Como a troca de IA funciona

Os agentes só conhecem a interface `LlmProvider`. Cada provedor converte a `Message` neutra para o formato dele e de volta.
A resposta original de cada provedor é guardada e devolvida intacta na próxima chamada ao **mesmo** provedor,
porque Claude e Gemini exigem isso para o raciocínio interno. Como cada agente tem o próprio histórico,
dá para misturar: o líder no Claude e o QA no Gemini, por exemplo.

## O loop de um agente

1. Manda system prompt + histórico + ferramentas para a IA
2. Se a IA pediu ferramentas, executa todas e devolve os resultados juntos
3. Repete até a IA responder sem pedir ferramentas (ou atingir `max_iteracoes`)
