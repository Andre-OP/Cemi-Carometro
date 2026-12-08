import React, { useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import {
    Box, Button, Chip, Container, MenuItem, Pagination, Paper, Stack,
    Table, TableBody, TableCell, TableContainer, TableHead, TableRow, TextField, Typography,
} from '@mui/material';
import SearchIcon from '@mui/icons-material/Search';
import ClearIcon from '@mui/icons-material/Clear';
import LoginIcon from '@mui/icons-material/Login';
import LogoutIcon from '@mui/icons-material/Logout';
import AccessTimeIcon from '@mui/icons-material/AccessTime';
import DownloadIcon from '@mui/icons-material/Download';
import Layout from './layout';
import {
    AMARELO, AZUL, Indicador, SITUACAO_ALUNO, StatusChip, TituloPagina, diaDaSemana,
    estiloBotaoPrimario, formatarData,
} from '../components/comum';

const COR_RESULTADO = {
    'Acesso Liberado': 'success',
    'Acesso Negado': 'error',
    'Alarme / Problema na Máquina': 'warning',
};

// Só um acesso liberado é entrada/saída de verdade; negados e alarmes não mudam a situação do aluno.
const ehPassagem = (log) => log.resultado === 'Acesso Liberado' && Boolean(log.movimento);

function CartaoAluno({ aluno }) {
        return (
        <Paper elevation={2} sx={{ p: 2.5, borderRadius: 2, borderLeft: `6px solid ${AMARELO}` }}>
            <Typography sx={{ fontWeight: 700, color: AZUL }}>{aluno.nome}</Typography>
            {aluno.turma && (
                <Typography variant="body2" sx={{ color: 'text.secondary' }}>{aluno.turma}</Typography>
            )}
            <StatusChip mapa={SITUACAO_ALUNO} chave={aluno.situacao in SITUACAO_ALUNO ? aluno.situacao : 'sem_registro'} sx={{ mt: 1.5 }} />
            <Box sx={{ display: 'flex', gap: 4, mt: 2 }}>
                <Box>
                    <Typography variant="caption" sx={{ color: 'text.secondary' }}>Entrada</Typography>
                    <Typography sx={{ fontWeight: 600 }}>{aluno.entrada ?? '—'}</Typography>
                </Box>
                <Box>
                    <Typography variant="caption" sx={{ color: 'text.secondary' }}>Saída</Typography>
                    <Typography sx={{ fontWeight: 600 }}>{aluno.saida ?? '—'}</Typography>
                </Box>
            </Box>
            <Button
                component={Link} nativeButton={false}
                href={`/frequencia?estudante=${aluno.id}`}
                size="small"
                sx={{ textTransform: 'none', color: AZUL, mt: 1.5, ml: -1 }}
            >
                Ver frequência do mês
            </Button>
        </Paper>
    );
}

function ResumoDoDia({ resumo }) {
    if (!resumo) return null;

    const titulo = `Hoje, ${diaDaSemana(resumo.data)} ${formatarData(resumo.data)}`;

    if (resumo.tipo === 'geral') {
        return (
            <Box sx={{ mb: 4 }}>
                <Typography variant="subtitle1" sx={{ fontWeight: 700, mb: 1.5 }}>{titulo}</Typography>
                <Box sx={{ display: 'grid', gap: 2, gridTemplateColumns: { xs: 'repeat(2, 1fr)', md: 'repeat(4, 1fr)' } }}>
                    <Indicador titulo="Movimentações" valor={resumo.total} />
                    <Indicador titulo="Entradas" valor={resumo.entradas} cor="#2e7d32" />
                    <Indicador titulo="Saídas" valor={resumo.saidas} cor="#0288d1" />
                    <Indicador titulo="Acessos negados" valor={resumo.negados} cor="#c62828" />
                </Box>
            </Box>
        );
    }

    if (!resumo.alunos?.length) return null;

    return (
        <Box sx={{ mb: 4 }}>
            <Typography variant="subtitle1" sx={{ fontWeight: 700, mb: 1.5 }}>{titulo}</Typography>
            <Box sx={{ display: 'grid', gap: 2, gridTemplateColumns: { xs: '1fr', md: 'repeat(auto-fill, minmax(280px, 1fr))' } }}>
                {resumo.alunos.map((aluno) => (
                    <CartaoAluno key={aluno.id} aluno={aluno} />
                ))}
            </Box>
        </Box>
    );
}

export default function Movimentacoes({ logs, filtros, resumo }) {
    const { props } = usePage();
    const isAdmin = Boolean(props.auth?.user?.is_admin);
    const errors = props.errors ?? {};

    const [form, setForm] = useState({
        busca: filtros?.busca ?? '',
        de: filtros?.de ?? '',
        ate: filtros?.ate ?? '',
        movimento: filtros?.movimento ?? '',
    });

    const consultar = (params) => {
        const limpos = Object.fromEntries(
            Object.entries(params).filter(([, valor]) => valor !== '' && valor !== null && valor !== undefined)
        );
        router.get('/', limpos, { preserveState: true, preserveScroll: true, replace: true });
    };

    const aplicar = (event) => {
        event.preventDefault();
        consultar(form);
    };

    const limpar = () => {
        const vazio = { busca: '', de: '', ate: '', movimento: '' };
        setForm(vazio);
        consultar(vazio);
    };

    const atualizar = (campo) => (event) => setForm({ ...form, [campo]: event.target.value });

    // O CSV leva os mesmos filtros que estão aplicados na lista.
    const parametrosAplicados = new URLSearchParams(
        Object.entries(filtros ?? {}).filter(([, valor]) => valor !== null && valor !== undefined && valor !== ''),
    ).toString();
    const urlExportar = `/movimentacoes/exportar${parametrosAplicados ? `?${parametrosAplicados}` : ''}`;

    return (
        <Layout title="Movimentações">
            <Container maxWidth="lg" sx={{ py: 4 }}>
                <TituloPagina
                    icone={<AccessTimeIcon />}
                    titulo="Entradas e saídas"
                    subtitulo={isAdmin
                        ? 'Acompanhe os horários de todos os estudantes.'
                        : 'Horários de entrada e saída registrados na portaria da escola.'}
                >
                    <Button
                        component="a" nativeButton={false}
                        href={urlExportar}
                        startIcon={<DownloadIcon />}
                        variant="outlined"
                        sx={{ textTransform: 'none', fontWeight: 600, color: AZUL, borderColor: AZUL }}
                    >
                        Baixar CSV
                    </Button>
                </TituloPagina>

                <ResumoDoDia resumo={resumo} />

                <Paper
                    component="form"
                    onSubmit={aplicar}
                    elevation={2}
                    sx={{ p: 2.5, borderRadius: 2, mb: 3 }}
                >
                    <Stack direction={{ xs: 'column', md: 'row' }} spacing={2} sx={{ alignItems: { md: 'flex-start' } }}>
                        <TextField
                            label={isAdmin ? 'Nome ou matrícula' : 'Nome do aluno'}
                            size="small"
                            fullWidth
                            value={form.busca}
                            onChange={atualizar('busca')}
                            error={Boolean(errors.busca)}
                            helperText={errors.busca}
                        />
                        <TextField
                            label="De"
                            type="date"
                            size="small"
                            value={form.de}
                            onChange={atualizar('de')}
                            error={Boolean(errors.de)}
                            helperText={errors.de}
                            slotProps={{ inputLabel: { shrink: true } }}
                            sx={{ minWidth: 160 }}
                        />
                        <TextField
                            label="Até"
                            type="date"
                            size="small"
                            value={form.ate}
                            onChange={atualizar('ate')}
                            error={Boolean(errors.ate)}
                            helperText={errors.ate}
                            slotProps={{ inputLabel: { shrink: true } }}
                            sx={{ minWidth: 160 }}
                        />
                        <TextField
                            select
                            label="Movimento"
                            size="small"
                            value={form.movimento}
                            onChange={atualizar('movimento')}
                            error={Boolean(errors.movimento)}
                            helperText={errors.movimento}
                            slotProps={{ inputLabel: { shrink: true }, select: { displayEmpty: true } }}
                            sx={{ minWidth: 150 }}
                        >
                            <MenuItem value="">Todos</MenuItem>
                            <MenuItem value="Entrada">Entrada</MenuItem>
                            <MenuItem value="Saída">Saída</MenuItem>
                        </TextField>
                        <Button
                            type="submit"
                            variant="contained"
                            startIcon={<SearchIcon />}
                            sx={estiloBotaoPrimario}
                        >
                            Filtrar
                        </Button>
                        <Button
                            type="button"
                            onClick={limpar}
                            startIcon={<ClearIcon />}
                            sx={{ textTransform: 'none', color: AZUL }}
                        >
                            Limpar
                        </Button>
                    </Stack>
                </Paper>

                {/* Celular: um cartão por movimentação */}
                <Box sx={{ display: { xs: 'grid', md: 'none' }, gap: 1.5 }}>
                    {logs.data.length === 0 && (
                        <Paper elevation={1} sx={{ p: 4, borderRadius: 2, textAlign: 'center', color: 'text.secondary' }}>
                            Nenhuma movimentação encontrada.
                        </Paper>
                    )}
                    {logs.data.map((log) => (
                        <Paper key={log.id} elevation={1} sx={{ p: 2, borderRadius: 2 }}>
                            <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: 1 }}>
                                <Box sx={{ minWidth: 0 }}>
                                    <Typography sx={{ fontWeight: 700, color: AZUL }}>{log.nome}</Typography>
                                    <Typography variant="caption" sx={{ color: 'text.secondary' }}>
                                        {[log.matricula, log.turma].filter(Boolean).join(' · ')}
                                    </Typography>
                                </Box>
                                {ehPassagem(log) ? (
                                    <Chip
                                        size="small"
                                        variant="outlined"
                                        color={log.movimento === 'Entrada' ? 'success' : 'info'}
                                        icon={log.movimento === 'Entrada' ? <LoginIcon /> : <LogoutIcon />}
                                        label={log.movimento}
                                    />
                                ) : (
                                    <Chip size="small" color={COR_RESULTADO[log.resultado] ?? 'default'} label={log.resultado ?? '—'} />
                                )}
                            </Box>
                            <Typography variant="body2" sx={{ mt: 1 }}>
                                {formatarData(log.data)} ({diaDaSemana(log.data)}) · <strong>{log.hora}</strong>
                                {log.maquina ? ` · ${log.maquina}` : ''}
                            </Typography>
                        </Paper>
                    ))}
                </Box>

                {/* Computador: tabela */}
                <TableContainer component={Paper} elevation={2} sx={{ borderRadius: 2, display: { xs: 'none', md: 'block' } }}>
                    <Table>
                        <TableHead>
                            <TableRow sx={{ bgcolor: AZUL }}>
                                {['Data', 'Hora', 'Aluno', 'Movimento', 'Resultado', 'Portaria'].map((titulo) => (
                                    <TableCell key={titulo} sx={{ color: '#fff', fontWeight: 700 }}>
                                        {titulo}
                                    </TableCell>
                                ))}
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {logs.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={6} align="center" sx={{ py: 6, color: 'text.secondary' }}>
                                        Nenhuma movimentação encontrada.
                                    </TableCell>
                                </TableRow>
                            )}
                            {logs.data.map((log) => (
                                <TableRow key={log.id} hover>
                                    <TableCell sx={{ whiteSpace: 'nowrap' }}>
                                        {formatarData(log.data)}{' '}
                                        <Typography component="span" variant="caption" sx={{ color: 'text.secondary' }}>
                                            {diaDaSemana(log.data)}
                                        </Typography>
                                    </TableCell>
                                    <TableCell sx={{ fontWeight: 600 }}>{log.hora}</TableCell>
                                    <TableCell>
                                        <Typography variant="body2" sx={{ fontWeight: 600 }}>{log.nome}</Typography>
                                        <Typography variant="caption" sx={{ color: 'text.secondary' }}>
                                            {[log.matricula, log.turma].filter(Boolean).join(' · ')}
                                        </Typography>
                                    </TableCell>
                                    <TableCell>
                                        {ehPassagem(log) && (
                                            <Chip
                                                size="small"
                                                variant="outlined"
                                                color={log.movimento === 'Entrada' ? 'success' : 'info'}
                                                icon={log.movimento === 'Entrada' ? <LoginIcon /> : <LogoutIcon />}
                                                label={log.movimento}
                                            />
                                        )}
                                    </TableCell>
                                    <TableCell>
                                        {log.resultado && (
                                            <Chip
                                                size="small"
                                                color={COR_RESULTADO[log.resultado] ?? 'default'}
                                                label={log.resultado}
                                            />
                                        )}
                                    </TableCell>
                                    <TableCell>{log.maquina}</TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </TableContainer>

                {logs.total > 0 && (
                    <Typography variant="body2" sx={{ color: 'text.secondary', mt: 1.5 }}>
                        Mostrando {logs.from}–{logs.to} de {logs.total} movimentações
                    </Typography>
                )}

                {logs.last_page > 1 && (
                    <Box sx={{ display: 'flex', justifyContent: 'center', mt: 3 }}>
                        <Pagination
                            count={logs.last_page}
                            page={logs.current_page}
                            onChange={(_event, pagina) => consultar({ ...filtros, page: pagina })}
                            color="primary"
                            shape="rounded"
                        />
                    </Box>
                )}
            </Container>
        </Layout>
    );
}
