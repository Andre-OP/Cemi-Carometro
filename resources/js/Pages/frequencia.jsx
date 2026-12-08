import React from 'react';
import { router } from '@inertiajs/react';
import {
    Alert, Autocomplete, Box, Button, Container, IconButton, Paper, TextField, Typography,
    Table, TableBody, TableCell, TableContainer, TableHead, TableRow,
} from '@mui/material';
import EventAvailableIcon from '@mui/icons-material/EventAvailable';
import ChevronLeftIcon from '@mui/icons-material/ChevronLeft';
import ChevronRightIcon from '@mui/icons-material/ChevronRight';
import DownloadIcon from '@mui/icons-material/Download';
import Layout from './layout';
import {
    AZUL, Indicador, STATUS_DIA, StatusChip, TituloPagina, diaDaSemana, formatarData,
    formatarPermanencia, horaCurta, nomeDoMes,
} from '../components/comum';

function CartaoDia({ dia }) {
    return (
        <Paper elevation={1} sx={{ p: 2, borderRadius: 2 }}>
            <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 1 }}>
                <Typography sx={{ fontWeight: 700, color: AZUL }}>
                    {formatarData(dia.dia)}{' '}
                    <Typography component="span" variant="caption" sx={{ color: 'text.secondary' }}>
                        {diaDaSemana(dia.dia)}
                    </Typography>
                </Typography>
                <StatusChip mapa={STATUS_DIA} chave={dia.status} />
            </Box>
            <Box sx={{ display: 'flex', gap: 4 }}>
                <Box>
                    <Typography variant="caption" sx={{ color: 'text.secondary' }}>Entrada</Typography>
                    <Typography sx={{ fontWeight: 600 }}>{horaCurta(dia.entrada)}</Typography>
                </Box>
                <Box>
                    <Typography variant="caption" sx={{ color: 'text.secondary' }}>Saída</Typography>
                    <Typography sx={{ fontWeight: 600 }}>{horaCurta(dia.saida)}</Typography>
                </Box>
                <Box>
                    <Typography variant="caption" sx={{ color: 'text.secondary' }}>Permanência</Typography>
                    <Typography sx={{ fontWeight: 600 }}>{formatarPermanencia(dia.permanencia_minutos)}</Typography>
                </Box>
            </Box>
        </Paper>
    );
}

export default function Frequencia({ alunos, aluno, mes, mesAnterior, proximoMes, horaLimite, dias, totais, errors }) {
    const abrir = (parametros) => {
        router.get('/frequencia', parametros, { preserveScroll: true });
    };

    const escolherAluno = (novo) => {
        if (novo) abrir({ estudante: novo.id, mes });
    };

    const irParaMes = (novoMes) => {
        if (novoMes) abrir({ estudante: aluno?.id, mes: novoMes });
    };

    const linkCsv = aluno
        ? `/frequencia/exportar?estudante=${aluno.id}&mes=${mes}`
        : null;

    return (
        <Layout title="Frequência">
            <Container maxWidth="lg" sx={{ py: 4 }}>
                <TituloPagina
                    icone={<EventAvailableIcon />}
                    titulo="Frequência mensal"
                    subtitulo={`Presenças, atrasos (entrada depois das ${horaLimite}) e faltas, dia a dia.`}
                />

                {errors?.mes && <Alert severity="error" sx={{ mb: 2 }}>{errors.mes}</Alert>}

                {/* Escolha do aluno: só aparece quando há o que escolher */}
                {(alunos.length > 1 || !aluno) && (
                    <Paper elevation={2} sx={{ p: 2.5, borderRadius: 2, mb: 3 }}>
                        <Autocomplete
                            options={alunos}
                            value={alunos.find((item) => item.id === aluno?.id) ?? null}
                            getOptionLabel={(opcao) => (opcao.turma ? `${opcao.nome} — ${opcao.turma}` : opcao.nome)}
                            isOptionEqualToValue={(opcao, valor) => opcao.id === valor.id}
                            onChange={(_evento, novo) => escolherAluno(novo)}
                            noOptionsText="Nenhum aluno encontrado"
                            renderInput={(parametros) => (
                                <TextField {...parametros} label="Aluno" size="small" placeholder="Digite o nome do aluno" />
                            )}
                        />
                    </Paper>
                )}

                {!aluno && alunos.length === 0 && (
                    <Alert severity="info" sx={{ borderRadius: 2 }}>
                        Nenhum aluno vinculado à sua conta ainda. Em “Meus alunos”, informe a matrícula e o
                        código de vínculo entregue pela secretaria.
                    </Alert>
                )}

                {!aluno && alunos.length > 0 && (
                    <Alert severity="info" sx={{ borderRadius: 2 }}>
                        Escolha um aluno acima para ver a frequência.
                    </Alert>
                )}

                {aluno && (
                    <>
                        <Box
                            sx={{
                                display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                                flexWrap: 'wrap', gap: 2, mb: 3,
                            }}
                        >
                            <Box>
                                <Typography variant="h6" sx={{ fontWeight: 700 }}>{aluno.nome}</Typography>
                                <Typography variant="body2" sx={{ color: 'text.secondary' }}>
                                    {[aluno.turma, `Matrícula ${aluno.matricula}`].filter(Boolean).join(' · ')}
                                </Typography>
                            </Box>

                            <Box sx={{ display: 'flex', alignItems: 'center', gap: 1 }}>
                                <IconButton aria-label="Mês anterior" onClick={() => irParaMes(mesAnterior)}>
                                    <ChevronLeftIcon />
                                </IconButton>
                                <Typography sx={{ fontWeight: 700, minWidth: 150, textAlign: 'center', textTransform: 'capitalize' }}>
                                    {nomeDoMes(mes)}
                                </Typography>
                                <IconButton
                                    aria-label="Próximo mês"
                                    onClick={() => irParaMes(proximoMes)}
                                    disabled={!proximoMes}
                                >
                                    <ChevronRightIcon />
                                </IconButton>
                            </Box>

                            <Button
                                component="a" nativeButton={false}
                                href={linkCsv}
                                startIcon={<DownloadIcon />}
                                variant="outlined"
                                sx={{ textTransform: 'none', fontWeight: 600, color: AZUL, borderColor: AZUL }}
                            >
                                Baixar CSV
                            </Button>
                        </Box>

                        {totais && (
                            <Box
                                sx={{
                                    display: 'grid', gap: 2, mb: 3,
                                    gridTemplateColumns: { xs: 'repeat(2, 1fr)', md: 'repeat(5, 1fr)' },
                                }}
                            >
                                <Indicador
                                    titulo="Frequência"
                                    valor={totais.percentual_presenca === null ? '—' : `${totais.percentual_presenca}%`}
                                    detalhe={`${totais.dias_letivos} dia(s) letivo(s)`}
                                />
                                <Indicador titulo="Presenças" valor={totais.presencas} cor="#2e7d32" />
                                <Indicador titulo="Atrasos" valor={totais.atrasos} cor="#ed6c02" detalhe="entre as presenças" />
                                <Indicador titulo="Faltas" valor={totais.faltas} cor="#c62828" />
                                <Indicador titulo="Chegada média" valor={totais.media_chegada ?? '—'} />
                            </Box>
                        )}

                        {dias.length === 0 ? (
                            <Alert severity="info" sx={{ borderRadius: 2 }}>
                                Não há dias letivos registrados neste mês.
                            </Alert>
                        ) : (
                            <>
                                {/* Celular: um cartão por dia */}
                                <Box sx={{ display: { xs: 'grid', md: 'none' }, gap: 1.5 }}>
                                    {[...dias].reverse().map((dia) => <CartaoDia key={dia.dia} dia={dia} />)}
                                </Box>

                                {/* Computador: tabela */}
                                <TableContainer
                                    component={Paper}
                                    elevation={2}
                                    sx={{ borderRadius: 2, display: { xs: 'none', md: 'block' } }}
                                >
                                    <Table>
                                        <TableHead>
                                            <TableRow sx={{ bgcolor: AZUL }}>
                                                {['Data', 'Situação', 'Entrada', 'Saída', 'Permanência'].map((titulo) => (
                                                    <TableCell key={titulo} sx={{ color: '#fff', fontWeight: 700 }}>{titulo}</TableCell>
                                                ))}
                                            </TableRow>
                                        </TableHead>
                                        <TableBody>
                                            {dias.map((dia) => (
                                                <TableRow key={dia.dia} hover>
                                                    <TableCell sx={{ whiteSpace: 'nowrap' }}>
                                                        {formatarData(dia.dia)}{' '}
                                                        <Typography component="span" variant="caption" sx={{ color: 'text.secondary' }}>
                                                            {diaDaSemana(dia.dia)}
                                                        </Typography>
                                                    </TableCell>
                                                    <TableCell><StatusChip mapa={STATUS_DIA} chave={dia.status} /></TableCell>
                                                    <TableCell sx={{ fontWeight: 600 }}>{horaCurta(dia.entrada)}</TableCell>
                                                    <TableCell sx={{ fontWeight: 600 }}>{horaCurta(dia.saida)}</TableCell>
                                                    <TableCell>{formatarPermanencia(dia.permanencia_minutos)}</TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </TableContainer>
                            </>
                        )}

                        <Typography variant="caption" sx={{ color: 'text.secondary', display: 'block', mt: 1.5 }}>
                            Os dias letivos são identificados pelo movimento da portaria (dias em que a maior
                            parte dos alunos entrou), então fins de semana e feriados não contam como falta.
                        </Typography>
                    </>
                )}
            </Container>
        </Layout>
    );
}
