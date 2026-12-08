import React from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import {
    Alert, Box, Button, Container, FormControlLabel, Paper, Switch, TextField, Typography,
} from '@mui/material';
import PeopleAltIcon from '@mui/icons-material/PeopleAlt';
import Layout from './layout';
import {
    AMARELO, AZUL, StatusChip, TituloPagina, estiloBotaoPrimario,
} from '../components/comum';

export default function Vinculos({ alunos, notificarEmail, avisosAtivos, email, errors }) {
    const { data, setData, post, processing, reset } = useForm({
        matricula_aluno: '',
        codigo: '',
    });

    const adicionar = (event) => {
        event.preventDefault();
        post('/vinculos', {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    const remover = (aluno) => {
        if (window.confirm(`Remover ${aluno.nome} da sua lista? Você pode adicionar de novo com o código de vínculo.`)) {
            router.delete(`/vinculos/${aluno.id}`, { preserveScroll: true });
        }
    };

    const alternarAvisos = (event) => {
        router.put('/vinculos/preferencias', { notificar_email: event.target.checked }, { preserveScroll: true });
    };

    return (
        <Layout title="Meus alunos">
            <Container maxWidth="md" sx={{ py: 4 }}>
                <TituloPagina
                    icone={<PeopleAltIcon />}
                    titulo="Meus alunos"
                    subtitulo="Os alunos que você acompanha neste portal."
                />

                {errors?.vinculo && <Alert severity="error" sx={{ mb: 2 }}>{errors.vinculo}</Alert>}

                {alunos.length === 0 ? (
                    <Alert severity="info" sx={{ mb: 3, borderRadius: 2 }}>
                        Você ainda não acompanha nenhum aluno. Use o formulário abaixo com a matrícula e o
                        código de vínculo entregue pela secretaria.
                    </Alert>
                ) : (
                    <Box sx={{ display: 'grid', gap: 2, mb: 4 }}>
                        {alunos.map((aluno) => (
                            <Paper
                                key={aluno.id}
                                elevation={2}
                                sx={{ p: 2.5, borderRadius: 2, borderLeft: `6px solid ${AMARELO}` }}
                            >
                                <Box sx={{ display: 'flex', justifyContent: 'space-between', gap: 2, flexWrap: 'wrap' }}>
                                    <Box>
                                        <Typography sx={{ fontWeight: 700, color: AZUL }}>{aluno.nome}</Typography>
                                        <Typography variant="body2" sx={{ color: 'text.secondary' }}>
                                            {[aluno.turma, `Matrícula ${aluno.matricula}`].filter(Boolean).join(' · ')}
                                        </Typography>
                                        {!aluno.ativo && (
                                            <StatusChip mapa={{ inativo: { texto: 'Aluno inativo', cor: 'default' } }} chave="inativo" sx={{ mt: 1 }} />
                                        )}
                                    </Box>
                                    <Box sx={{ display: 'flex', gap: 1, alignItems: 'center', flexWrap: 'wrap' }}>
                                        <Button
                                            component={Link} nativeButton={false}
                                            href={`/frequencia?estudante=${aluno.id}`}
                                            size="small"
                                            variant="outlined"
                                            sx={{ textTransform: 'none', color: AZUL, borderColor: AZUL }}
                                        >
                                            Frequência
                                        </Button>
                                        <Button
                                            component={Link} nativeButton={false}
                                            href={`/?busca=${encodeURIComponent(aluno.matricula)}`}
                                            size="small"
                                            variant="outlined"
                                            sx={{ textTransform: 'none', color: AZUL, borderColor: AZUL }}
                                        >
                                            Movimentações
                                        </Button>
                                        {aluno.removivel && (
                                            <Button
                                                size="small"
                                                color="error"
                                                onClick={() => remover(aluno)}
                                                sx={{ textTransform: 'none' }}
                                            >
                                                Remover
                                            </Button>
                                        )}
                                    </Box>
                                </Box>
                            </Paper>
                        ))}
                    </Box>
                )}

                <Paper component="form" onSubmit={adicionar} elevation={2} sx={{ p: 3, borderRadius: 2, mb: 4 }}>
                    <Typography sx={{ fontWeight: 700, mb: 0.5 }}>Adicionar outro aluno</Typography>
                    <Typography variant="body2" sx={{ color: 'text.secondary', mb: 2 }}>
                        Tem mais de um filho na escola? Informe a matrícula e o código de vínculo dele.
                    </Typography>
                    <Box sx={{ display: 'flex', gap: 2, flexDirection: { xs: 'column', sm: 'row' } }}>
                        <TextField
                            label="Matrícula do aluno"
                            size="small"
                            fullWidth
                            value={data.matricula_aluno}
                            onChange={(event) => setData('matricula_aluno', event.target.value)}
                            error={Boolean(errors?.matricula_aluno)}
                            helperText={errors?.matricula_aluno}
                            slotProps={{ htmlInput: { inputMode: 'numeric' } }}
                        />
                        <TextField
                            label="Código de vínculo"
                            size="small"
                            fullWidth
                            value={data.codigo}
                            onChange={(event) => setData('codigo', event.target.value.toUpperCase())}
                            error={Boolean(errors?.codigo)}
                            helperText={errors?.codigo || 'Ex: K7QM-4XNB'}
                            slotProps={{ htmlInput: { autoComplete: 'off', spellCheck: false } }}
                        />
                        <Button
                            type="submit"
                            variant="contained"
                            disabled={processing || !data.matricula_aluno || !data.codigo}
                            sx={{ ...estiloBotaoPrimario, alignSelf: { sm: 'flex-start' }, minWidth: 130, height: 40 }}
                        >
                            Adicionar
                        </Button>
                    </Box>
                </Paper>

                <Paper elevation={2} sx={{ p: 3, borderRadius: 2 }}>
                    <Typography sx={{ fontWeight: 700, mb: 0.5 }}>Avisos por e-mail</Typography>
                    {avisosAtivos ? (
                        <>
                            <FormControlLabel
                                control={<Switch checked={Boolean(notificarEmail)} onChange={alternarAvisos} />}
                                label="Receber um e-mail a cada entrada e saída"
                            />
                            <Typography variant="body2" sx={{ color: 'text.secondary' }}>
                                Os avisos são enviados para {email}.
                            </Typography>
                        </>
                    ) : (
                        <Typography variant="body2" sx={{ color: 'text.secondary' }}>
                            A escola ainda não ativou os avisos por e-mail. Enquanto isso, acompanhe as
                            entradas e saídas aqui no portal.
                        </Typography>
                    )}
                </Paper>
            </Container>
        </Layout>
    );
}
