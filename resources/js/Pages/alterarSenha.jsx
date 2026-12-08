import React, { useState } from 'react';
import { useForm } from '@inertiajs/react';
import {
    Alert,
    Box,
    Button,
    CircularProgress,
    Container,
    Paper,
    TextField,
    Typography,
} from '@mui/material';
import KeyOutlinedIcon from '@mui/icons-material/KeyOutlined';
import Layout from './layout';

export default function AlterarSenha() {
    const [updated, setUpdated] = useState(false);
    const { data, setData, put, processing, errors, reset } = useForm({
        current_password: '',
        new_password: '',
        new_password_confirmation: '',
    });

    const handleSubmit = (event) => {
        event.preventDefault();
        setUpdated(false);
        put('/senha', {
            onSuccess: () => {
                reset();
                setUpdated(true);
            },
        });
    };

    return (
        <Layout title="Trocar senha">
            <Container maxWidth="sm" sx={{ py: 4 }}>
                <Paper elevation={2} sx={{ borderRadius: 2, overflow: 'hidden' }}>
                    <Box sx={{ bgcolor: '#0c326f', px: 3, py: 2.5, display: 'flex', alignItems: 'center', gap: 1.5 }}>
                        <KeyOutlinedIcon sx={{ color: '#ffcd07' }} />
                        <Box>
                            <Typography sx={{ color: '#fff', fontWeight: 700 }}>Trocar senha</Typography>
                            <Typography sx={{ color: '#cfd8e3', fontSize: '0.8rem' }}>
                                Altere a senha provisória recebida no cadastro
                            </Typography>
                        </Box>
                    </Box>

                    <Box component="form" onSubmit={handleSubmit} sx={{ p: { xs: 2.5, sm: 4 }, display: 'flex', flexDirection: 'column', gap: 2.5 }}>
                        {updated && <Alert severity="success">Sua senha foi alterada.</Alert>}

                        <TextField
                            label="Senha atual"
                            type="password"
                            autoComplete="current-password"
                            value={data.current_password}
                            onChange={(event) => setData('current_password', event.target.value)}
                            error={!!errors.current_password}
                            helperText={errors.current_password}
                            required
                            fullWidth
                        />
                        <TextField
                            label="Nova senha"
                            type="password"
                            autoComplete="new-password"
                            value={data.new_password}
                            onChange={(event) => setData('new_password', event.target.value)}
                            error={!!errors.new_password}
                            helperText={errors.new_password || 'Use pelo menos 8 caracteres.'}
                            slotProps={{ htmlInput: { minLength: 8 } }}
                            required
                            fullWidth
                        />
                        <TextField
                            label="Confirmar nova senha"
                            type="password"
                            autoComplete="new-password"
                            value={data.new_password_confirmation}
                            onChange={(event) => setData('new_password_confirmation', event.target.value)}
                            error={!!errors.new_password_confirmation}
                            helperText={errors.new_password_confirmation}
                            slotProps={{ htmlInput: { minLength: 8 } }}
                            required
                            fullWidth
                        />
                        <Box sx={{ display: 'flex', justifyContent: 'flex-end' }}>
                            <Button
                                type="submit"
                                variant="contained"
                                disabled={processing}
                                sx={{ bgcolor: '#0c326f', px: 4, py: 1.2, borderRadius: 2, textTransform: 'none', '&:hover': { bgcolor: '#092950' } }}
                            >
                                {processing ? <CircularProgress size={22} color="inherit" /> : 'Salvar nova senha'}
                            </Button>
                        </Box>
                    </Box>
                </Paper>
            </Container>
        </Layout>
    );
}
