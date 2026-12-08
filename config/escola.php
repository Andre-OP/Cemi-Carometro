<?php

/*
|--------------------------------------------------------------------------
| Configurações da escola
|--------------------------------------------------------------------------
|
| Valores usados nos relatórios de presença e nos avisos aos responsáveis.
| Todos podem ser ajustados no .env.
|
*/

return [

    'nome' => env('ESCOLA_NOME', 'CEMI Cruzeiro'),

    // Horário de início das aulas e tolerância: o aluno que entra depois de
    // (hora_inicio + tolerancia_minutos) é marcado como "atrasado".
    'hora_inicio' => env('ESCOLA_HORA_INICIO', '07:30'),
    'tolerancia_minutos' => (int) env('ESCOLA_TOLERANCIA_MINUTOS', 10),

    // Um dia só conta como "dia letivo" nos relatórios de frequência quando pelo
    // menos esta fração dos alunos ativos passou pela portaria (evita contar
    // feriados em que apenas funcionários entraram).
    'fracao_minima_dia_letivo' => (float) env('ESCOLA_FRACAO_DIA_LETIVO', 0.10),

    // Aviso por e-mail aos responsáveis a cada entrada/saída. Desligado por padrão:
    // configure o MAIL_* no .env, mantenha "php artisan queue:work" rodando e
    // então defina ESCOLA_NOTIFICAR_EMAIL=true.
    'notificar_email' => (bool) env('ESCOLA_NOTIFICAR_EMAIL', false),

    // Só avisa sobre movimentações recentes (evita enviar avisos antigos quando o
    // sync importa um histórico atrasado).
    'notificar_ate_minutos' => (int) env('ESCOLA_NOTIFICAR_ATE_MINUTOS', 30),
];
