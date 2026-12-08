import React, { useState } from 'react';
import { useForm , usePage} from '@inertiajs/react';
import {
    Container, Paper, Grid, TextField, Button, Typography, Box, CircularProgress, Alert, Divider,
} from '@mui/material';
import PersonAddAlt1Icon from '@mui/icons-material/PersonAddAlt1';
import UploadFileIcon from '@mui/icons-material/UploadFile';
import Layout from './layout';
import IconButton from '@mui/material/IconButton';
import Tooltip from '@mui/material/Tooltip';
import ContentCopyIcon from '@mui/icons-material/ContentCopy';

export default function CadastroEstudante() {
    const {flash} = usePage().props;
    const [arquivoCsv, setArquivoCsv] = useState(null);
    const credenciais = flash?.credenciais;
    const credenciaisImportacao = flash?.credenciaisImportacao || [];
    const { data: csvData, setData: setCsvData, post: postCsv, processing: importing, errors: csvErrors } = useForm({
        arquivo: null,
    });
    const { data, setData, post, processing, errors } = useForm({
        nome: '',
        matricula: '',
        turma: '',
        serie: '',
    
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/estudantes/cadastro');
    };

    const handleNomeChange = (e) => {
        const value = e.target.value.replace(/[^\p{L}\p{M}\s.'-]/gu, '').replace(/\s+/g, ' ');
        setData('nome', value);
    };

    const handleMatriculaChange = (e) => {
        const value = e.target.value.replace(/\D/g, '').slice(0, 10);
        setData('matricula', value);
    };

    const handleSerieChange = (e) => {
        const value = e.target.value.replace(/\D/g, '').slice(0, 1);
        setData('serie', ['1', '2', '3'].includes(value) ? value : '');
    };

    const handleTurmaChange = (e) => {
        const value = e.target.value.replace(/[^A-Za-z]/g, '').toUpperCase().slice(0, 1);
        setData('turma', value);
    };

    const handleCsvChange = (e) => {
        const file = e.target.files?.[0] || null;
        setArquivoCsv(file);
        setCsvData('arquivo', file);
    };

    const handleCsvSubmit = (e) => {
        e.preventDefault();
        postCsv('/estudantes/cadastro/csv', { forceFormData: true });
    };

    const downloadTemplate = () => {
        const blob = new Blob(['\uFEFFnome;matricula;serie;turma\r\n'], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'modelo-estudantes.csv';
        link.click();
        URL.revokeObjectURL(url);
    };

    const downloadCredentials = () => {
        const escapeCsv = (value) => `"${String(value).replace(/"/g, '""')}"`;
        const rows = [
            ['nome', 'matricula', 'email', 'senha', 'codigo_vinculo'],
            ...credenciaisImportacao.map(({ nome, matricula, email, senha, codigo }) => [nome, matricula, email, senha, codigo ?? '']),
        ];
        const blob = new Blob(
            ['\uFEFF', rows.map((row) => row.map(escapeCsv).join(';')).join('\r\n')],
            { type: 'text/csv;charset=utf-8;' },
        );
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'credenciais-estudantes.csv';
        link.click();
        URL.revokeObjectURL(url);
    };

    return (
        <Layout title="Cadastro de Estudante">
            <Container maxWidth="md" sx={{ py: 4 }}>
                <Paper elevation={2} sx={{ borderRadius: 2, overflow: 'hidden' }}>
                    <Box sx={{ bgcolor: '#0c326f', px: 3, py: 2.5, display: 'flex', alignItems: 'center', gap: 1.5 }}>
                        <PersonAddAlt1Icon sx={{ color: '#ffcd07' }} />
                        <Box>
                            <Typography sx={{ color: '#fff', fontWeight: 700 }}>Cadastro de Estudante</Typography>
                            <Typography sx={{ color: '#cfd8e3', fontSize: '0.8rem' }}>
                                Preencha os dados do aluno
                            </Typography>
                        </Box>
                    </Box>

                    <Box sx={{ p: { xs: 2.5, sm: 4 } }}>
                        {credenciais?.email && credenciais?.senha && (
                            <>
                            
                              <Alert severity="success" sx={{ mb: 3, borderRadius: 2 }}>
                                Estudante cadastrado com sucesso!
                                <Typography>
                                    email: {credenciais.email}
                                    <br />
                                    senha: {credenciais.senha}
                                    {credenciais.codigo && (
                                        <>
                                            <br />
                                            código de vínculo (responsável): <strong>{credenciais.codigo}</strong>
                                        </>
                                    )}
                                </Typography>

                                </Alert>
                                <Tooltip title="Copiar credenciais de Aluno">
                                     <IconButton
                                        type="button"
                                        onClick={() => navigator.clipboard.writeText(
                                            [
                                                `E-mail: ${credenciais?.email}`,
                                                `Senha: ${credenciais?.senha}`,
                                                credenciais?.codigo ? `Código de vínculo do responsável: ${credenciais.codigo}` : null,
                                            ].filter(Boolean).join('\n')
                                        )}
                                     >
                                        <ContentCopyIcon />
                                     </IconButton>
                                </Tooltip>
                            
                            </>

                        )}

                        {flash?.importacao && (
                            <Alert severity={flash.importacao.falhas ? 'warning' : 'success'} sx={{ mb: 3, borderRadius: 2 }}>
                                Importação concluída: {flash.importacao.importados} estudante(s) cadastrado(s) e {flash.importacao.falhas} linha(s) com erro.
                                {credenciaisImportacao.length > 0 && (
                                    <Box sx={{ mt: 1 }}>
                                        <Button size="small" onClick={downloadCredentials}>
                                            Baixar credenciais dos estudantes cadastrados
                                        </Button>
                                    </Box>
                                )}
                            </Alert>
                        )}
                        {flash?.errosImportacao?.length > 0 && (
                            <Alert severity="error" sx={{ mb: 3, borderRadius: 2 }}>
                                <Typography sx={{ fontWeight: 700 }}>Linhas não importadas:</Typography>
                                {flash.errosImportacao.map(({ linha, erros }) => (
                                    <Typography key={linha} variant="body2">
                                        Linha {linha}: {erros.join(' ')}
                                    </Typography>
                                ))}
                                {flash.importacao.falhas > flash.errosImportacao.length && (
                                    <Typography variant="body2">Exibindo apenas os primeiros 100 erros.</Typography>
                                )}
                            </Alert>
                        )}

                        <Box component="form" onSubmit={handleSubmit}>
                            <Typography variant="subtitle2" sx={{ fontWeight: 700, color: '#0c326f', mb: 2 }}>
                                DADOS DO ESTUDANTE
                            </Typography>
                            <Grid container spacing={2}>
                                <Grid size={{ xs: 12, sm: 6 }}>
                                    <TextField
                                        label="Nome completo"
                                        fullWidth
                                        value={data.nome}
                                        slotProps={{ htmlInput: { maxLength: 255, autoComplete: 'name' } }}
                                        onChange={handleNomeChange}
                                        onBlur={() => setData('nome', data.nome.trim().replace(/\s+/g, ' '))}
                                        error={!!errors.nome}
                                        helperText={errors.nome}
                                    />
                                </Grid>
                                <Grid size={{ xs: 12, sm: 3 }}>
                                    <TextField
                                        label="Matrícula"
                                        fullWidth
                                        value={data.matricula}
                                        slotProps={{ htmlInput: { maxLength: 10, inputMode: 'numeric', pattern: '[0-9]*' } }}
                                        onChange={handleMatriculaChange}
                                        error={!!errors.matricula}
                                        helperText={errors.matricula}
                                        placeholder="Ex: 20261234"
                                    />
                                </Grid>
                                <Grid size={{ xs: 12, sm: 3 }}>
                                    <TextField
                                        label="Série"
                                        fullWidth
                                        value={data.serie}
                                        slotProps={{ htmlInput: { maxLength: 1, inputMode: 'numeric', pattern: '[1-3]' } }}
                                        onChange={handleSerieChange}
                                        error={!!errors.serie}
                                        helperText={errors.serie}
                                        placeholder="Ex: 1, 2 ou 3"
                                    />
                                </Grid>
                                <Grid size={{ xs: 12, sm: 6 }}>
                                    <TextField
                                        label="Turma"
                                        fullWidth
                                        value={data.turma}
                                        slotProps={{ htmlInput: { maxLength: 1, style: { textTransform: 'uppercase' } } }}
                                        onChange={handleTurmaChange}
                                        error={!!errors.turma}
                                        helperText={errors.turma}
                                        placeholder="Ex: A"
                                    />
                                </Grid>
                            </Grid>

                            <Box sx={{ display: 'flex', justifyContent: 'flex-end', mt: 4 }}>
                                <Button
                                    type="submit"
                                    variant="contained"
                                    disabled={processing}
                                    sx={{
                                        bgcolor: '#0c326f',
                                        px: 4,
                                        py: 1.2,
                                        borderRadius: 2,
                                        textTransform: 'none',
                                        fontWeight: 600,
                                        '&:hover': { bgcolor: '#092950' },
                                    }}
                                >
                                    {processing ? <CircularProgress size={22} color="inherit" /> : 'Cadastrar Estudante'}
                                </Button>
                            </Box>
                        </Box>

                        <Divider sx={{ my: 4 }} />
                        <Box component="form" onSubmit={handleCsvSubmit}>
                            <Typography variant="subtitle2" sx={{ fontWeight: 700, color: '#0c326f', mb: 1 }}>
                                CADASTRAR POR PLANILHA CSV
                            </Typography>
                            <Typography variant="body2" sx={{ color: 'text.secondary', mb: 2 }}>
                                O CSV é separado por ponto e vírgula e deve ter as colunas nome, matricula, serie e turma, nesta ordem. Matrícula somente com números; série de 1 a 3; turma com uma letra. Limite de 500 estudantes por arquivo.
                            </Typography>
                            <Button onClick={downloadTemplate} sx={{ mb: 2, textTransform: 'none' }}>
                                Baixar modelo CSV
                            </Button>
                            <Box sx={{ display: 'flex', alignItems: 'center', gap: 2, flexWrap: 'wrap' }}>
                                <Button component="label" nativeButton={false} variant="outlined" startIcon={<UploadFileIcon />}>
                                    Selecionar arquivo CSV
                                    <input hidden type="file" accept=".csv,text/csv" onChange={handleCsvChange} />
                                </Button>
                                <Typography variant="body2" sx={{ color: 'text.secondary' }}>
                                    {arquivoCsv?.name || 'Nenhum arquivo selecionado'}
                                </Typography>
                                <Button
                                    type="submit"
                                    variant="contained"
                                    disabled={!csvData.arquivo || importing}
                                    sx={{ bgcolor: '#0c326f', textTransform: 'none', '&:hover': { bgcolor: '#092950' } }}
                                >
                                    {importing ? <CircularProgress size={22} color="inherit" /> : 'Importar planilha'}
                                </Button>
                            </Box>
                            {csvErrors.arquivo && (
                                <Alert severity="error" sx={{ mt: 2 }}>{csvErrors.arquivo}</Alert>
                            )}
                        </Box>
                    </Box>
                </Paper>
            </Container>
        </Layout>
    );
}