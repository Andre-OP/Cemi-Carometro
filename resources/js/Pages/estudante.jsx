import React, { useState } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import {
    Alert, Box, Button, Chip, Container, FormControlLabel, IconButton, MenuItem, Paper, Switch,
    Table, TableBody, TableCell, TableContainer, TableHead, TableRow, TextField, Tooltip, Typography,
} from '@mui/material';
import PersonIcon from '@mui/icons-material/Person';
import ContentCopyIcon from '@mui/icons-material/ContentCopy';
import AutorenewIcon from '@mui/icons-material/Autorenew';
import EventAvailableIcon from '@mui/icons-material/EventAvailable';
import Layout from './layout';
import { AZUL, TituloPagina, estiloBotaoPrimario, formatarData } from '../components/comum';

const COR_RESULTADO = {
    'Acesso Liberado': 'success',
    'Acesso Negado': 'error',
    'Alarme / Problema na Máquina': 'warning',
};

function Secao({ titulo, descricao, children }) {
    return (
        <Paper elevation={2} sx={{ p: 3, borderRadius: 2, mb: 3 }}>
            <Typography sx={{ fontWeight: 700, color: AZUL }}>{titulo}</Typography>
            {descricao && (
                <Typography variant="body2" sx={{ color: 'text.secondary', mb: 2 }}>{descricao}</Typography>
            )}
            {children}
        </Paper>
    );
}

export default function Estudante({ estudante, responsaveis, ultimas, errors }) {
    const [copiado, setCopiado] = useState(false);

    const dados = useForm({
        nome: estudante.nome,
        serie: estudante.serie ?? '',
        turma: estudante.turma ?? '',
        ativo: Boolean(estudante.ativo),
    });

    const vinculo = useForm({ email: '' });

    const salvar = (event) => {
        event.preventDefault();
        dados.put(`/estudantes/${estudante.id}`, { preserveScroll: true });
    };

    const copiarCodigo = async () => {
        try {
            await navigator.clipboard.writeText(estudante.codigo);
            setCopiado(true);
            setTimeout(() => setCopiado(false), 2000);
        } catch {
            // Sem permissão de área de transferência: o código continua visível na tela.
        }
    };

    const gerarNovoCodigo = () => {
        if (window.confirm('Gerar um novo código? O código atual deixa de valer e a família precisará do novo para se cadastrar.')) {
            router.post(`/estudantes/${estudante.id}/codigo`, {}, { preserveScroll: true });
        }
    };

    const adicionarResponsavel = (event) => {
        event.preventDefault();
        vinculo.post(`/estudantes/${estudante.id}/responsaveis`, {
            preserveScroll: true,
            onSuccess: () => vinculo.reset(),
        });
    };

    const removerResponsavel = (responsavel) => {
        if (window.confirm(`${responsavel.nome} deixará de acompanhar ${estudante.nome}. Continuar?`)) {
            router.delete(`/estudantes/${estudante.id}/responsaveis/${responsavel.id}`, { preserveScroll: true });
        }
    };

    return (
        <Layout title="Ficha do aluno">
            <Container maxWidth="md" sx={{ py: 4 }}>
                <TituloPagina
                    icone={<PersonIcon />}
                    titulo={estudante.nome}
                    subtitulo={`Matrícula ${estudante.matricula}`}
                >
                    <Chip
                        color={estudante.ativo ? 'success' : 'default'}
                        label={estudante.ativo ? 'Ativo' : 'Inativo'}
                    />
                    <Button
                        component={Link} nativeButton={false}
                        href={`/frequencia?estudante=${estudante.id}`}
                        startIcon={<EventAvailableIcon />}
                        variant="outlined"
                        sx={{ textTransform: 'none', fontWeight: 600, color: AZUL, borderColor: AZUL }}
                    >
                        Ver frequência
                    </Button>
                </TituloPagina>

                <Secao titulo="Código de vínculo" descricao="Entregue à família junto com a matrícula. Com eles o responsável cria a conta em /register e passa a acompanhar este aluno.">
                    <Box sx={{ display: 'flex', alignItems: 'center', gap: 1.5, flexWrap: 'wrap' }}>
                        <Typography
                            sx={{
                                fontFamily: 'monospace', fontSize: '1.8rem', fontWeight: 700, letterSpacing: 3,
                                color: AZUL, bgcolor: '#f4f6f8', px: 2, py: 0.5, borderRadius: 2,
                            }}
                        >
                            {estudante.codigo || '—'}
                        </Typography>
                        <Tooltip title={copiado ? 'Copiado!' : 'Copiar código'}>
                            <IconButton onClick={copiarCodigo} aria-label="Copiar código">
                                <ContentCopyIcon />
                            </IconButton>
                        </Tooltip>
                        <Button
                            startIcon={<AutorenewIcon />}
                            color="warning"
                            onClick={gerarNovoCodigo}
                            sx={{ textTransform: 'none' }}
                        >
                            Gerar novo código
                        </Button>
                    </Box>
                </Secao>

                <Secao titulo="Dados do aluno">
                    <Box component="form" onSubmit={salvar} sx={{ display: 'grid', gap: 2 }}>
                        <TextField
                            label="Nome"
                            size="small"
                            value={dados.data.nome}
                            onChange={(event) => dados.setData('nome', event.target.value)}
                            error={Boolean(errors?.nome)}
                            helperText={errors?.nome}
                        />
                        <Box sx={{ display: 'flex', gap: 2, flexDirection: { xs: 'column', sm: 'row' } }}>
                            <TextField
                                select
                                label="Série"
                                size="small"
                                fullWidth
                                value={dados.data.serie}
                                onChange={(event) => dados.setData('serie', event.target.value)}
                                error={Boolean(errors?.serie)}
                                helperText={errors?.serie}
                                slotProps={{ select: { displayEmpty: true }, inputLabel: { shrink: true } }}
                            >
                                <MenuItem value="">Não informada</MenuItem>
                                <MenuItem value="1">1ª série</MenuItem>
                                <MenuItem value="2">2ª série</MenuItem>
                                <MenuItem value="3">3ª série</MenuItem>
                            </TextField>
                            <TextField
                                label="Turma (letra)"
                                size="small"
                                fullWidth
                                value={dados.data.turma}
                                onChange={(event) => dados.setData(
                                    'turma',
                                    event.target.value.replace(/[^A-Za-z]/g, '').toUpperCase().slice(0, 1),
                                )}
                                error={Boolean(errors?.turma)}
                                helperText={errors?.turma}
                            />
                        </Box>
                        <FormControlLabel
                            control={(
                                <Switch
                                    checked={dados.data.ativo}
                                    onChange={(event) => dados.setData('ativo', event.target.checked)}
                                />
                            )}
                            label="Aluno ativo (alunos inativos não entram no painel nem aceitam novos vínculos)"
                        />
                        <Box>
                            <Button type="submit" variant="contained" disabled={dados.processing} sx={estiloBotaoPrimario}>
                                Salvar alterações
                            </Button>
                        </Box>
                    </Box>
                </Secao>

                <Secao titulo="Responsáveis" descricao="Contas que acompanham este aluno.">
                    {responsaveis.length === 0 ? (
                        <Alert severity="info" sx={{ mb: 2 }}>Nenhum responsável vinculado ainda.</Alert>
                    ) : (
                        <Box sx={{ mb: 2 }}>
                            {responsaveis.map((responsavel) => (
                                <Box
                                    key={responsavel.id}
                                    sx={{
                                        display: 'flex', justifyContent: 'space-between', alignItems: 'center',
                                        gap: 2, py: 1, borderBottom: '1px solid #eee',
                                    }}
                                >
                                    <Box sx={{ minWidth: 0 }}>
                                        <Typography sx={{ fontWeight: 600 }}>{responsavel.nome}</Typography>
                                        <Typography variant="body2" noWrap sx={{ color: 'text.secondary' }}>{responsavel.email}</Typography>
                                    </Box>
                                    <Button
                                        size="small"
                                        color="error"
                                        onClick={() => removerResponsavel(responsavel)}
                                        sx={{ textTransform: 'none' }}
                                    >
                                        Remover
                                    </Button>
                                </Box>
                            ))}
                        </Box>
                    )}

                    <Box component="form" onSubmit={adicionarResponsavel} sx={{ display: 'flex', gap: 2, flexDirection: { xs: 'column', sm: 'row' } }}>
                        <TextField
                            label="Vincular por e-mail"
                            type="email"
                            size="small"
                            fullWidth
                            value={vinculo.data.email}
                            onChange={(event) => vinculo.setData('email', event.target.value)}
                            error={Boolean(errors?.email)}
                            helperText={errors?.email || 'O responsável já precisa ter conta no portal.'}
                        />
                        <Button
                            type="submit"
                            variant="contained"
                            disabled={vinculo.processing || !vinculo.data.email}
                            sx={{ ...estiloBotaoPrimario, alignSelf: { sm: 'flex-start' }, minWidth: 120, height: 40 }}
                        >
                            Vincular
                        </Button>
                    </Box>
                </Secao>

                <Secao titulo="Últimas passagens pela portaria">
                    <TableContainer>
                        <Table size="small">
                            <TableHead>
                                <TableRow>
                                    {['Data', 'Hora', 'Movimento', 'Resultado', 'Portaria'].map((titulo) => (
                                        <TableCell key={titulo} sx={{ fontWeight: 700 }}>{titulo}</TableCell>
                                    ))}
                                </TableRow>
                            </TableHead>
                            <TableBody>
                                {ultimas.length === 0 && (
                                    <TableRow>
                                        <TableCell colSpan={5} align="center" sx={{ py: 4, color: 'text.secondary' }}>
                                            Nenhuma movimentação registrada.
                                        </TableCell>
                                    </TableRow>
                                )}
                                {ultimas.map((log) => (
                                    <TableRow key={log.id} hover>
                                        <TableCell sx={{ whiteSpace: 'nowrap' }}>{formatarData(log.data)}</TableCell>
                                        <TableCell sx={{ fontWeight: 600 }}>{log.hora}</TableCell>
                                        <TableCell>
                                            {log.resultado === 'Acesso Liberado' ? (log.movimento ?? '—') : '—'}
                                        </TableCell>
                                        <TableCell>
                                            <Chip size="small" color={COR_RESULTADO[log.resultado] ?? 'default'} label={log.resultado ?? '—'} />
                                        </TableCell>
                                        <TableCell>{log.maquina}</TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </TableContainer>
                    <Button
                        component={Link} nativeButton={false}
                        href={`/?busca=${encodeURIComponent(estudante.matricula)}`}
                        size="small"
                        sx={{ textTransform: 'none', color: AZUL, mt: 1 }}
                    >
                        Ver todas as movimentações
                    </Button>
                </Secao>
            </Container>
        </Layout>
    );
}
