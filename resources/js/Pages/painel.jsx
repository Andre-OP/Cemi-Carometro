import React, { useEffect, useMemo, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import {
    Alert, Box, Button, Container, Paper, Tab, Tabs, TextField, Typography,
    Table, TableBody, TableCell, TableContainer, TableHead, TableRow,
} from '@mui/material';
import DashboardIcon from '@mui/icons-material/Dashboard';
import RefreshIcon from '@mui/icons-material/Refresh';
import Layout from './layout';
import {
    AZUL, Indicador, TituloPagina, diaDaSemana, formatarData, formatarPermanencia,
} from '../components/comum';

const ABAS = [
    { chave: 'na_escola', rotulo: 'Na escola' },
    { chave: 'saiu', rotulo: 'Já saíram' },
    { chave: 'atrasados', rotulo: 'Atrasados' },
    { chave: 'sem_entrada', rotulo: 'Sem entrada' },
];

const ATUALIZAR_A_CADA_MS = 60 * 1000;

export default function Painel({ data, ehHoje, semAula, horaLimite, atualizadoEm, contagens, listas, errors }) {
    const [aba, setAba] = useState('na_escola');
    const [busca, setBusca] = useState('');
    const [dataEscolhida, setDataEscolhida] = useState(data);

    // Hoje: atualiza sozinho a cada minuto (só os dados, sem perder a aba nem a busca).
    useEffect(() => {
        if (!ehHoje) return undefined;
        const intervalo = setInterval(() => {
            router.reload({ only: ['contagens', 'listas', 'atualizadoEm'], preserveScroll: true });
        }, ATUALIZAR_A_CADA_MS);
        return () => clearInterval(intervalo);
    }, [ehHoje]);

    const linhas = useMemo(() => {
        const termo = busca.trim().toLowerCase();
        const lista = listas[aba] ?? [];
        return termo ? lista.filter((aluno) => aluno.nome.toLowerCase().includes(termo)) : lista;
    }, [listas, aba, busca]);

    const irParaData = (novaData) => {
        router.get('/painel', novaData && novaData !== data ? { data: novaData } : {}, { preserveScroll: true });
    };

    const rotuloSemEntrada = ehHoje ? 'Ainda sem entrada' : 'Faltas';
    const percentual = contagens.ativos > 0 ? Math.round((contagens.presentes / contagens.ativos) * 100) : 0;

    return (
        <Layout title="Painel de hoje">
            <Container maxWidth="lg" sx={{ py: 4 }}>
                <TituloPagina
                    icone={<DashboardIcon />}
                    titulo={ehHoje ? 'Painel de hoje' : `Painel de ${formatarData(data)}`}
                    subtitulo={`${diaDaSemana(data)}, ${formatarData(data)}${ehHoje ? ` · atualizado às ${atualizadoEm}` : ''} · atraso após as ${horaLimite}`}
                >
                    <Box sx={{ display: 'flex', gap: 1.5, alignItems: 'center', flexWrap: 'wrap' }}>
                        <TextField
                            type="date"
                            size="small"
                            label="Data"
                            value={dataEscolhida}
                            onChange={(event) => {
                                setDataEscolhida(event.target.value);
                                if (event.target.value) irParaData(event.target.value);
                            }}
                            error={Boolean(errors?.data)}
                            helperText={errors?.data}
                            slotProps={{ inputLabel: { shrink: true } }}
                        />
                        {!ehHoje && (
                            <Button component={Link} nativeButton={false} href="/painel" sx={{ textTransform: 'none', color: AZUL }}>
                                Voltar para hoje
                            </Button>
                        )}
                        {ehHoje && (
                            <Button
                                startIcon={<RefreshIcon />}
                                onClick={() => router.reload({ preserveScroll: true })}
                                sx={{ textTransform: 'none', color: AZUL }}
                            >
                                Atualizar
                            </Button>
                        )}
                    </Box>
                </TituloPagina>

                {semAula && (
                    <Alert severity="info" sx={{ mb: 3, borderRadius: 2 }}>
                        Quase nenhum aluno passou pela portaria neste dia. Provavelmente não houve aula
                        (fim de semana ou feriado), por isso não há faltas a mostrar.
                    </Alert>
                )}

                <Box
                    sx={{
                        display: 'grid',
                        gap: 2,
                        mb: 3,
                        gridTemplateColumns: { xs: 'repeat(2, 1fr)', md: 'repeat(5, 1fr)' },
                    }}
                >
                    <Indicador titulo="Alunos ativos" valor={contagens.ativos} />
                    <Indicador
                        titulo={ehHoje ? 'Já chegaram' : 'Presentes'}
                        valor={contagens.presentes}
                        cor="#2e7d32"
                        detalhe={`${percentual}% dos alunos`}
                    />
                    <Indicador titulo="Na escola agora" valor={contagens.na_escola} cor="#2e7d32" />
                    <Indicador titulo="Chegaram atrasados" valor={contagens.atrasados} cor="#ed6c02" />
                    <Indicador
                        titulo={rotuloSemEntrada}
                        valor={semAula ? '—' : contagens.sem_entrada}
                        cor="#c62828"
                    />
                </Box>

                <Paper elevation={2} sx={{ borderRadius: 2, overflow: 'hidden' }}>
                    <Tabs
                        value={aba}
                        onChange={(_evento, nova) => setAba(nova)}
                        variant="scrollable"
                        scrollButtons="auto"
                        sx={{ borderBottom: '1px solid #e0e0e0', px: 1 }}
                    >
                        {ABAS.map(({ chave, rotulo }) => (
                            <Tab
                                key={chave}
                                value={chave}
                                label={`${chave === 'sem_entrada' ? rotuloSemEntrada : rotulo} (${contagens[chave]})`}
                                sx={{ textTransform: 'none', fontWeight: 600 }}
                            />
                        ))}
                    </Tabs>

                    <Box sx={{ p: 2 }}>
                        <TextField
                            size="small"
                            fullWidth
                            label="Buscar pelo nome nesta lista"
                            value={busca}
                            onChange={(event) => setBusca(event.target.value)}
                        />
                    </Box>

                    <TableContainer>
                        <Table size="small">
                            <TableHead>
                                <TableRow sx={{ bgcolor: AZUL }}>
                                    <TableCell sx={{ color: '#fff', fontWeight: 700 }}>Aluno</TableCell>
                                    <TableCell sx={{ color: '#fff', fontWeight: 700, display: { xs: 'none', sm: 'table-cell' } }}>
                                        Turma
                                    </TableCell>
                                    <TableCell sx={{ color: '#fff', fontWeight: 700 }}>Entrada</TableCell>
                                    <TableCell sx={{ color: '#fff', fontWeight: 700 }}>Saída</TableCell>
                                    <TableCell sx={{ color: '#fff', fontWeight: 700, display: { xs: 'none', md: 'table-cell' } }}>
                                        Permanência
                                    </TableCell>
                                    <TableCell />
                                </TableRow>
                            </TableHead>
                            <TableBody>
                                {linhas.length === 0 && (
                                    <TableRow>
                                        <TableCell colSpan={6} align="center" sx={{ py: 5, color: 'text.secondary' }}>
                                            Nenhum aluno nesta lista.
                                        </TableCell>
                                    </TableRow>
                                )}
                                {linhas.map((aluno) => (
                                    <TableRow key={aluno.id} hover>
                                        <TableCell sx={{ fontWeight: 600 }}>{aluno.nome}</TableCell>
                                        <TableCell sx={{ display: { xs: 'none', sm: 'table-cell' } }}>{aluno.turma ?? '—'}</TableCell>
                                        <TableCell>{aluno.entrada ?? '—'}</TableCell>
                                        <TableCell>{aluno.saida ?? '—'}</TableCell>
                                        <TableCell sx={{ display: { xs: 'none', md: 'table-cell' } }}>
                                            {formatarPermanencia(aluno.permanencia_minutos)}
                                        </TableCell>
                                        <TableCell align="right">
                                            <Button
                                                component={Link} nativeButton={false}
                                                href={`/estudantes/${aluno.id}`}
                                                size="small"
                                                sx={{ textTransform: 'none', color: AZUL, whiteSpace: 'nowrap' }}
                                            >
                                                Ficha
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </TableContainer>
                </Paper>

                <Typography variant="caption" sx={{ color: 'text.secondary', display: 'block', mt: 1.5 }}>
                    Considera apenas acessos liberados. O horário de início e a tolerância de atraso são
                    configurados no .env (ESCOLA_HORA_INICIO e ESCOLA_TOLERANCIA_MINUTOS).
                </Typography>
            </Container>
        </Layout>
    );
}
