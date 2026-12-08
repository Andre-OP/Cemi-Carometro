# CEMI Carômetro

Portal do CEMI Cruzeiro (DF) que mostra aos **responsáveis** os horários de **entrada e saída** dos alunos e a **frequência do mês**, e dá à secretaria um **painel do dia** com quem está na escola, quem chegou atrasado e quem ainda não entrou.

Os eventos da portaria vêm do **InControl Web** (controle de acesso) e são importados automaticamente a cada 5 minutos.

## O que cada perfil faz

| Perfil | Como entra | O que vê e faz |
| --- | --- | --- |
| **Administrador** (secretaria) | matrícula + senha | **Painel de hoje** (na escola, já saíram, atrasados, sem entrada), movimentações de todos, **frequência** de qualquer aluno, lista e **ficha do aluno** (editar dados, código de vínculo, responsáveis), cadastro individual ou por CSV, leitor de QR Code |
| **Responsável** | **e-mail** + senha | Entradas e saídas dos filhos, resumo de hoje, **frequência mensal**, "Meus alunos" (adicionar outro filho, avisos por e-mail) |
| **Aluno** | matrícula + senha | Somente as próprias movimentações e frequência |

### Como a família cria o acesso

1. A secretaria cadastra o aluno em **Cadastrar Estudante** (ou importa o CSV). Cada aluno nasce com um **código de vínculo** (ex.: `K7QM-4XNB`), mostrado no cadastro, no CSV de credenciais e na **ficha do aluno**.
2. A secretaria entrega à família a **matrícula** e o **código**.
3. O responsável abre `/register`, informa nome, e-mail, senha, matrícula do aluno e código. Pronto: a conta é criada e já acompanha o aluno.
4. Para acompanhar outro filho, usa **Meus alunos** com a matrícula e o código dele.

Sem o código não dá para ver um aluno só sabendo a matrícula. Se um código vazar, a secretaria clica em **Gerar novo código** na ficha do aluno (o antigo deixa de valer; quem já está vinculado continua vinculado). Contas antigas continuam funcionando.

## Como instalar e rodar (Sail)

Requisitos: **Docker Desktop** com integração WSL2 ligada, e o projeto dentro do sistema de arquivos do WSL (ex.: `~/cemi-carometro`, não em `/mnt/c`).

### 1. Variáveis do WSL (uma vez)

Em `~/.bashrc` (depois abra um terminal novo):

```bash
export WWWUSER=$(id -u)
export WWWGROUP=$(id -g)
export WSL_HOST_IP=$(ip route show default | awk '{print $3}')
```

`WSL_HOST_IP` é como o container alcança o InControl, que roda no Windows.

### 2. Primeira instalação

```bash
cp .env.example .env              # já vem configurado para o MySQL do Sail

# dependências PHP (precisa existir vendor/ para o Sail construir a imagem)
composer install
# sem PHP/Composer no WSL? use o Docker:
# docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/app" -w /app composer:2 install --ignore-platform-reqs --no-scripts

./vendor/bin/sail up -d --build   # sobe app, MySQL, agendador e fila
./vendor/bin/sail composer install
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

Abra **http://localhost**. O administrador inicial tem matrícula **211020992** e senha **senha123**: entre e troque a senha em *Trocar senha*.

Edite no `.env` o `INCONTROL_URL`, `INCONTROL_USERNAME` e `INCONTROL_PASSWORD` com os dados reais do InControl (veja a seção abaixo).

> Se a porta 80 estiver ocupada, defina `APP_PORT=8080` no `.env` e use http://localhost:8080.

### 3. Dia a dia

```bash
./vendor/bin/sail up -d        # ligar
./vendor/bin/sail down         # desligar
./vendor/bin/sail logs -f agendador   # acompanhar a sincronização
./vendor/bin/sail artisan incontrol:sync   # forçar uma sincronização agora
```

O `compose.yaml` tem dois serviços além do app e do MySQL, que sobem junto com `sail up -d`:

- **agendador** — roda `schedule:work`: a sincronização com o InControl a cada 5 minutos.
- **fila** — envia os e-mails de aviso em segundo plano.

Para desenvolver com recarga automática, use `./vendor/bin/sail npm run dev` no lugar de `npm run build`.

### Atualizando uma instalação que já existe

```bash
./vendor/bin/sail down
./vendor/bin/sail up -d --build      # recria os containers (cria agendador e fila)
./vendor/bin/sail composer install
./vendor/bin/sail artisan migrate    # códigos de vínculo dos alunos atuais são gerados aqui
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

Compare o seu `.env` com o `.env.example` e acrescente as variáveis novas (`APP_LOCALE=pt_BR` e o bloco `ESCOLA_*`). Depois de mudar o `.env`, rode `./vendor/bin/sail restart` para o agendador e a fila lerem os valores novos.

## Configuração da escola (`.env`)

| Variável | Padrão | Para que serve |
| --- | --- | --- |
| `ESCOLA_NOME` | CEMI Cruzeiro | Nome mostrado no menu e nos e-mails |
| `ESCOLA_HORA_INICIO` | `07:30` | Início das aulas |
| `ESCOLA_TOLERANCIA_MINUTOS` | `10` | Quem entra depois de início + tolerância (07:40) é **atrasado** |
| `ESCOLA_FRACAO_DIA_LETIVO` | `0.10` | Um dia só conta como letivo quando essa fração dos alunos ativos passou pela portaria (assim fins de semana e feriados não viram "falta") |
| `ESCOLA_NOTIFICAR_EMAIL` | `false` | Liga o e-mail aos responsáveis a cada entrada/saída |
| `ESCOLA_NOTIFICAR_ATE_MINUTOS` | `30` | Só avisa passagens recentes (evita e-mails de eventos antigos) |

**Horário de início**: o padrão (07:30 + 10 min) é uma suposição; ajuste para o horário real da escola. Há um único horário para todas as turmas.

### E-mails de aviso

1. Configure o envio no `.env` (exemplo com SMTP):

   ```
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.seudominio.com.br
   MAIL_PORT=587
   MAIL_USERNAME=usuario
   MAIL_PASSWORD=senha
   MAIL_FROM_ADDRESS="nao-responda@cemicruzeiro.edu.br"
   ```
2. Troque `ESCOLA_NOTIFICAR_EMAIL=true` e rode `./vendor/bin/sail restart`.
3. Cada responsável liga ou desliga o aviso em **Meus alunos**. A conta do próprio aluno e a do administrador nunca recebem.

Com `MAIL_MAILER=log` (padrão), os e-mails só aparecem em `storage/logs/laravel.log`.

## Sincronização com o InControl

Configuração no `.env`:

| Variável | Para que serve |
| --- | --- |
| `INCONTROL_URL` | Endereço do InControl (padrão `https://localhost:4441`) |
| `INCONTROL_USERNAME` / `INCONTROL_PASSWORD` | Login na API do InControl (**troque a senha padrão**) |
| `INCONTROL_LIMIT` | Eventos buscados por sincronização (padrão 50) |
| `INCONTROL_VERIFY_SSL` | Verificar o certificado HTTPS (padrão `false`, pois é autoassinado) |
| `WSL_HOST_IP` | Sail/WSL2: IP do Windows visto pelo container (vem do `~/.bashrc`) |

Como funciona:

- Cada evento vira uma linha em `acesso_logs` (rodar de novo não duplica).
- **Só acessos liberados contam como entrada/saída**, alternando por aluno a cada dia. Acesso negado ou alarme fica no histórico da secretaria, mas não muda a situação do aluno nem entra na frequência.
- Se a portaria registrar mais eventos que `INCONTROL_LIMIT` em 5 minutos, os excedentes não são importados e o comando avisa; aumente o limite.
- Os horários são gravados em horário de Brasília (`APP_TIMEZONE=America/Sao_Paulo`).

## Relatórios

- **Painel de hoje** (admin): contadores e listas *Na escola*, *Já saíram*, *Atrasados* e *Sem entrada*, com busca por nome. Atualiza sozinho a cada minuto; dá para consultar dias anteriores (aí "sem entrada" vira "faltas").
- **Frequência** (todos, cada um com o seu escopo): mês a mês, dia a dia (presente, atrasado, falta, entrada, saída, permanência), com % de frequência e chegada média.
- **Baixar CSV**: movimentações (com os filtros da tela) e frequência do mês, prontos para o Excel (UTF-8, separador `;`).

## Testes

```bash
./vendor/bin/sail artisan test
```

Os testes usam o banco `testing` do MySQL do Sail (criado na primeira vez que o MySQL sobe). Se ele não existir:

```bash
./vendor/bin/sail exec -T mysql mysql -uroot -ppassword -e "CREATE DATABASE IF NOT EXISTS testing; GRANT ALL ON testing.* TO 'sail'@'%';"
```

(`password` é o `DB_PASSWORD` do `.env`.) Eles nunca tocam no banco de verdade.

## Dados de demonstração (opcional)

Para conhecer o sistema com alunos, responsáveis e duas semanas de movimentações (com atrasos e faltas):

```bash
./vendor/bin/sail artisan migrate:fresh --seed
./vendor/bin/sail artisan db:seed --class=DemoSeeder
```

Só roda em `APP_ENV=local` e com o banco de alunos vazio. Logins de exemplo: `mae.ana@demo.test` e `pai.beto@demo.test` (senha `demo12345`); o comando também mostra um código de vínculo para testar o `/register`.

## Em uso real na escola

- No `.env`: `APP_ENV=production`, `APP_DEBUG=false`, senhas fortes (`DB_PASSWORD`, `INCONTROL_PASSWORD`) e `APP_URL` com o endereço verdadeiro. Rode `./vendor/bin/sail npm run build` e **não** deixe o `npm run dev` ligado.
- **Backup do banco** (agende no servidor):

  ```bash
  ./vendor/bin/sail exec -T mysql mysqldump -uroot -ppassword cemi_carometro > backup-$(date +%F).sql
  ```
- Para o servidor religar sozinho após reiniciar, os serviços já usam `restart: unless-stopped` (agendador e fila); o app sobe com `sail up -d`.

## Problemas comuns

| Sintoma | O que fazer |
| --- | --- |
| "Variável WSL_HOST_IP não definida" | Confira o `~/.bashrc`, abra um terminal novo e recrie: `sail down && sail up -d` |
| Relatório não atualiza | `sail logs agendador` e `sail artisan incontrol:sync` mostram o erro (URL, usuário e senha do InControl) |
| Página em branco após atualizar | `sail npm run build` |
| Responsável diz que o código "não vale" | Confira a matrícula e gere um novo código na ficha do aluno; o código não distingue maiúsculas/minúsculas nem o hífen |
| Muitas tentativas | O cadastro, o login e o vínculo limitam tentativas (10 por minuto); aguarde um minuto |

## Mapa do código

| Onde | O quê |
| --- | --- |
| `routes/web.php` | Todas as rotas |
| `app/Http/Controllers/MovimentacaoController.php` | Relatório de movimentações, resumo do dia e exportação CSV |
| `app/Http/Controllers/PainelController.php` | Painel do dia (admin) |
| `app/Http/Controllers/FrequenciaController.php` | Frequência mensal e exportação |
| `app/Http/Controllers/EstudanteController.php` | Lista, ficha, edição, código e responsáveis (admin) |
| `app/Http/Controllers/VinculoController.php` | "Meus alunos" (responsável) |
| `app/Http/Controllers/AuthController.php` | Login, cadastro do responsável com código, troca de senha |
| `app/Http/Controllers/AlunoController.php` | Cadastro de estudantes (individual e CSV) |
| `app/Console/Commands/SyncAcessosInControl.php` | Importação dos eventos do InControl e avisos |
| `app/Support/Presenca.php` | Regras de presença, atraso, falta e dias letivos (sem dependência do framework, com testes unitários) |
| `app/Models/AcessoLog.php` | `scopeVisivelPara($user)`: regra de quem vê o quê |
| `config/escola.php` | Horário de início, tolerância e avisos |
| `resources/js/Pages/` | Telas React |

## Limitações conhecidas

- Um único horário de início para todas as turmas (sem distinção manhã/tarde).
- Os dias letivos são deduzidos do movimento da portaria; não há calendário escolar cadastrado. Um dia de aula em que menos de 10% dos alunos entrarem (ajustável) não conta.
- Qualquer pessoa que passe pela portaria com matrícula desconhecida vira um "aluno" ativo no banco (comportamento do sync). Se forem funcionários ou visitantes, abra a ficha e desmarque **Aluno ativo**: eles saem do painel e da frequência.
- O **Leitor de QR Code** (`/verificador`, só admin) ainda é um protótipo: lê o código, mas não consulta o aluno.
