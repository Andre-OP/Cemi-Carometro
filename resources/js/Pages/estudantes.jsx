import React, { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import {
    Box, Button, Chip, Container, Pagination, Paper, Stack,
    Table, TableBody, TableCell, TableContainer, TableHead, TableRow, TextField, Typography,
} from '@mui/material';
import SearchIcon from '@mui/icons-material/Search';
import ClearIcon from '@mui/icons-material/Clear';
import GroupsIcon from '@mui/icons-material/Groups';
import PersonAddAlt1Icon from '@mui/icons-material/PersonAddAlt1';
import Layout from './layout';

const AZUL = '#0c326f';

// "2026-11-24 07:10:00" -> "24/11/2026 07:10"
function formatarDataHora(valor) {
    if (!valor) return '—';
    const [data, hora = ''] = valor.split(' ');
    const [ano, mes, dia] = data.split('-');
    return `${dia}/${mes}/${ano} ${hora.slice(0, 5)}`;
}

export default function Estudantes({ estudantes, busca }) {
    const [termo, setTermo] = useState(busca ?? '');

    const consultar = (params) => {
        const limpos = Object.fromEntries(
            Object.entries(params).filter(([, valor]) => valor !== '' && valor !== null && valor !== undefined)
        );
        router.get('/estudantes', limpos, { preserveState: true, preserveScroll: true, replace: true });
    };

    const aplicar = (event) => {
        event.preventDefault();
        consultar({ busca: termo.trim() });
    };

    const limpar = () => {
        setTermo('');
        consultar({});
    };

    return (
        <Layout title="Estudantes">
            <Container maxWidth="lg" sx={{ py: 4 }}>
                <Box sx={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: 2, mb: 3 }}>
                    <Box sx={{ display: 'flex', alignItems: 'center', gap: 1.5 }}>
                        <GroupsIcon sx={{ color: AZUL }} />
                        <Box>
                            <Typography variant="h5" sx={{ fontWeight: 700, color: AZUL }}>
                                Estudantes
                            </Typography>
                            <Typography variant="body2" sx={{ color: 'text.secondary' }}>
                                Alunos cadastrados e a última movimentação registrada de cada um.
                            </Typography>
                        </Box>
                    </Box>
                    <Button
                        component={Link} nativeButton={false}
                        href="/estudantes/cadastro"
                        variant="contained"
                        startIcon={<PersonAddAlt1Icon />}
                        sx={{ textTransform: 'none', fontWeight: 600, bgcolor: AZUL, '&:hover': { bgcolor: '#0a2757' } }}
                    >
                        Cadastrar estudante
                    </Button>
                </Box>

                <Paper component="form" onSubmit={aplicar} elevation={2} sx={{ p: 2.5, borderRadius: 2, mb: 3 }}>
                    <Stack direction={{ xs: 'column', sm: 'row' }} spacing={2}>
                        <TextField
                            label="Nome ou matrícula"
                            size="small"
                            fullWidth
                            value={termo}
                            onChange={(event) => setTermo(event.target.value)}
                        />
                        <Button
                            type="submit"
                            variant="contained"
                            startIcon={<SearchIcon />}
                            sx={{ textTransform: 'none', fontWeight: 600, bgcolor: AZUL, '&:hover': { bgcolor: '#0a2757' } }}
                        >
                            Buscar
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

                <TableContainer component={Paper} elevation={2} sx={{ borderRadius: 2 }}>
                    <Table>
                        <TableHead>
                            <TableRow sx={{ bgcolor: AZUL }}>
                                {['Nome', 'Matrícula', 'Série / Turma', 'Situação', 'Última movimentação', ''].map((titulo, indice) => (
                                    <TableCell key={indice} sx={{ color: '#fff', fontWeight: 700 }}>
                                        {titulo}
                                    </TableCell>
                                ))}
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {estudantes.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={6} align="center" sx={{ py: 6, color: 'text.secondary' }}>
                                        Nenhum estudante encontrado.
                                    </TableCell>
                                </TableRow>
                            )}
                            {estudantes.data.map((estudante) => (
                                <TableRow key={estudante.id} hover>
                                    <TableCell sx={{ fontWeight: 600 }}>{estudante.nome}</TableCell>
                                    <TableCell>{estudante.matricula}</TableCell>
                                    <TableCell>
                                        {[estudante.serie ? `${estudante.serie}ª série` : null, estudante.turma ? `Turma ${estudante.turma}` : null]
                                            .filter(Boolean)
                                            .join(' · ') || '—'}
                                    </TableCell>
                                    <TableCell>
                                        <Chip
                                            size="small"
                                            color={estudante.ativo ? 'success' : 'default'}
                                            label={estudante.ativo ? 'Ativo' : 'Inativo'}
                                        />
                                    </TableCell>
                                    <TableCell sx={{ whiteSpace: 'nowrap' }}>
                                        {formatarDataHora(estudante.ultima_movimentacao)}
                                    </TableCell>
                                    <TableCell align="right" sx={{ whiteSpace: 'nowrap' }}>
                                        <Button
                                            component={Link} nativeButton={false}
                                            href={`/estudantes/${estudante.id}`}
                                            size="small"
                                            sx={{ textTransform: 'none', color: AZUL, whiteSpace: 'nowrap', fontWeight: 700 }}
                                        >
                                            Ficha e código
                                        </Button>
                                        <Button
                                            component={Link} nativeButton={false}
                                            href={`/?busca=${encodeURIComponent(estudante.matricula)}`}
                                            size="small"
                                            sx={{ textTransform: 'none', color: AZUL, whiteSpace: 'nowrap' }}
                                        >
                                            Ver movimentações
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </TableContainer>

                {estudantes.total > 0 && (
                    <Typography variant="body2" sx={{ color: 'text.secondary', mt: 1.5 }}>
                        Mostrando {estudantes.from}–{estudantes.to} de {estudantes.total} estudantes
                    </Typography>
                )}

                {estudantes.last_page > 1 && (
                    <Box sx={{ display: 'flex', justifyContent: 'center', mt: 3 }}>
                        <Pagination
                            count={estudantes.last_page}
                            page={estudantes.current_page}
                            onChange={(_event, pagina) => consultar({ busca, page: pagina })}
                            color="primary"
                            shape="rounded"
                        />
                    </Box>
                )}
            </Container>
        </Layout>
    );
}
