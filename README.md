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

## Escritório visual

```bash
php -S 127.0.0.1:8000 -t public
```

Abra **http://127.0.0.1:8000**. Cada agente é um robô em pixel art com a sua cor; a plaquinha da mesa mostra a função
e o post-it mostra a tarefa que ele recebeu. Dá para acompanhar ao vivo a Tech Lead mandando os envelopes de tarefa,
os balões de fala e os arquivos sendo salvos, além de rever qualquer job com o botão **Replay**.

<img width="1879" height="753" alt="Tela do Escritório IA: robôs laranja em pixel art nas mesas de Tech Lead, Dev Back-end, Dev Front-end, Security e QA" src="https://github.com/user-attachments/assets/fa4636e3-db9c-4a08-bb01-92dde77718b8" />

Quando a equipe cria uma página (HTML/CSS/JS), o botão **▶ Ver página** abre o resultado numa janela isolada
(*sandbox*): o código gerado pela IA não acessa o escritório, não chama a API e não envia dados para fora.
Arquivos PHP não são executados na pré-visualização.

> A tela só aceita acesso do próprio computador, porque cada pedido gasta créditos de API.
> Para liberar em outra máquina, defina `PERMITIR_ACESSO_REMOTO=1` no `.env`, e só faça isso atrás de uma autenticação.

## Trava contra segredos

O `composer install` liga um *pre-commit hook* (`.githooks/pre-commit`) que recusa commits com chaves de API,
tokens, chaves privadas, arquivos `.env`, banco de dados ou `.env.example` preenchido. Ele mostra só o arquivo e a linha,
nunca o valor. Para ligar manualmente: `git config core.hooksPath .githooks`.

## Documentação

- [Arquitetura](docs/arquitetura.md)
- [Decisões](docs/decisoes.md)
- [Roadmap](docs/roadmap.md)
