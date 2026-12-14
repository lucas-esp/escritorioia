# 🏢 Escritório IA

> Escritório de bots que delegam tarefas.

Um escritório virtual de agentes de IA, em PHP. Você faz um pedido, a **Tech Lead** planeja e delega,
e a equipe (**Back-end, Front-end, Segurança e QA**) entrega o projeto numa pasta isolada.

- **IA trocável:** Claude, Gemini, ou uma simulação grátis, escolhidos no `.env`. Também dá para usar uma IA diferente por agente.
- **Escritórios configuráveis:** cada equipe é um arquivo em `config/escritorios/`.
- **Tudo vira evento:** cada passo dos agentes é registrado e alimenta a interface visual (em construção).
- **Seguro por padrão:** os agentes só escrevem dentro da pasta do job, e o código gerado nunca é executado.

## Requisitos

- PHP 8.3+ com as extensões `curl`, `openssl`, `pdo_sqlite` e `mbstring`
- Composer

## Como rodar

```bash
composer install
cp .env.example .env        # preencha a chave do provedor que for usar

# simulação, sem custo e sem chave
php bin/escritorio.php --provider=fake "Crie um CRUD de tarefas com login"

# com IA de verdade
php bin/escritorio.php "Crie um CRUD de tarefas com login"
```

Os arquivos gerados ficam em `workspace/<id-do-job>/`.

## Documentação

- [Arquitetura](docs/arquitetura.md)
- [Decisões](docs/decisoes.md)
- [Roadmap](docs/roadmap.md)
