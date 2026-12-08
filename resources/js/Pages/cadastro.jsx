import { useForm } from '@inertiajs/react';
import {
    Box,
    Paper,
    TextField,
    Button,
    Typography,
    Alert,
    CircularProgress,
    InputAdornment,
    Link,
} from '@mui/material';
import PersonOutlineIcon from '@mui/icons-material/PersonOutlineOutlined';
import BadgeOutlinedIcon from '@mui/icons-material/BadgeOutlined';
import EmailOutlinedIcon from '@mui/icons-material/EmailOutlined';
import LockOutlinedIcon from '@mui/icons-material/LockOutlined';
import KeyOutlinedIcon from '@mui/icons-material/KeyOutlined';

const adorno = (icone) => ({
    input: {
        startAdornment: <InputAdornment position="start">{icone}</InputAdornment>,
    },
});

export default function Register() {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        email: '',
        matricula_aluno: '',
        codigo: '',
        password: '',
        password_confirmation: '',
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/register');
    };

    return (
        <Box
            sx={{
                minHeight: '100vh',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                backgroundColor: '#f4f6f9',
                padding: 2,
            }}
        >
            <Paper
                elevation={0}
                sx={{
                    width: '100%',
                    maxWidth: 880,
                    display: 'flex',
                    borderRadius: 3,
                    overflow: 'hidden',
                    boxShadow: '0 10px 40px rgba(0, 0, 0, 0.08)',
                }}
            >
                {/* Painel institucional */}
                <Box
                    sx={{
                        flex: 1,
                        display: { xs: 'none', md: 'flex' },
                        flexDirection: 'column',
                        justifyContent: 'space-between',
                        background: 'linear-gradient(160deg, #0d3b66 0%, #145c9e 100%)',
                        color: '#fff',
                        p: 5,
                    }}
                >
                    <Box>
                        <Box
                            component="img"
                            src="/cemi-icon.png"
                            alt="Brasão CEMI Cruzeiro"
                            sx={{ width: 56, height: 56, mb: 3 }}
                        />
                        <Typography variant="h5" gutterBottom sx={{ fontWeight: 700 }}>
                            CEMI Cruzeiro
                        </Typography>
                        <Typography variant="body2" sx={{ opacity: 0.85, lineHeight: 1.7 }}>
                            Crie seu acesso como responsável e acompanhe os horários de
                            entrada e saída do seu filho ou filha, além da frequência do mês.
                        </Typography>
                        <Typography variant="body2" sx={{ opacity: 0.85, lineHeight: 1.7, mt: 2 }}>
                            Para criar a conta você precisa da <strong>matrícula</strong> e do{' '}
                            <strong>código de vínculo</strong> do aluno, que a secretaria da escola
                            entrega à família.
                        </Typography>
                    </Box>

                    <Typography variant="caption" sx={{ opacity: 0.6 }}>
                        Portal do Responsável &middot; Secretaria de Educação do DF
                    </Typography>
                </Box>

                {/* Formulário */}
                <Box
                    sx={{
                        flex: 1,
                        backgroundColor: '#fff',
                        p: { xs: 4, sm: 5 },
                        display: 'flex',
                        flexDirection: 'column',
                        justifyContent: 'center',
                    }}
                >
                    <Box
                        component="img"
                        src="/cemi-icon.png"
                        alt="Brasão CEMI Cruzeiro"
                        sx={{ width: 44, height: 44, mb: 2, display: { xs: 'block', md: 'none' } }}
                    />

                    <Typography variant="h5" gutterBottom sx={{ fontWeight: 700 }}>
                        Criar conta
                    </Typography>
                    <Typography variant="body2" sx={{ color: 'text.secondary', mb: 4 }}>
                        Preencha os dados abaixo para se cadastrar
                    </Typography>

                    <Box component="form" onSubmit={handleSubmit} sx={{ display: 'flex', flexDirection: 'column', gap: 2.5 }}>
                        <TextField
                            label="Seu nome completo"
                            type="text"
                            fullWidth
                            autoComplete="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            error={!!errors.name}
                            helperText={errors.name}
                            slotProps={adorno(<PersonOutlineIcon fontSize="small" color="action" />)}
                        />

                        <TextField
                            label="Seu e-mail"
                            type="email"
                            fullWidth
                            autoComplete="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            error={!!errors.email}
                            helperText={errors.email || 'É com ele que você vai entrar no portal'}
                            placeholder="seu@email.com"
                            slotProps={adorno(<EmailOutlinedIcon fontSize="small" color="action" />)}
                        />

                        <TextField
                            label="Matrícula do aluno"
                            type="text"
                            fullWidth
                            value={data.matricula_aluno}
                            onChange={(e) => setData('matricula_aluno', e.target.value)}
                            error={!!errors.matricula_aluno}
                            helperText={errors.matricula_aluno}
                            placeholder="Ex: 20261234"
                            slotProps={{
                                ...adorno(<BadgeOutlinedIcon fontSize="small" color="action" />),
                                htmlInput: { inputMode: 'numeric' },
                            }}
                        />

                        <TextField
                            label="Código de vínculo"
                            type="text"
                            fullWidth
                            value={data.codigo}
                            onChange={(e) => setData('codigo', e.target.value.toUpperCase())}
                            error={!!errors.codigo}
                            helperText={errors.codigo || 'Ex: K7QM-4XNB (entregue pela secretaria)'}
                            placeholder="XXXX-XXXX"
                            slotProps={{
                                ...adorno(<KeyOutlinedIcon fontSize="small" color="action" />),
                                htmlInput: { autoCapitalize: 'characters', autoComplete: 'off', spellCheck: false },
                            }}
                        />

                        <TextField
                            label="Senha"
                            type="password"
                            fullWidth
                            autoComplete="new-password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            error={!!errors.password}
                            helperText={errors.password || 'Pelo menos 8 caracteres'}
                            slotProps={adorno(<LockOutlinedIcon fontSize="small" color="action" />)}
                        />

                        <TextField
                            label="Confirmar senha"
                            type="password"
                            fullWidth
                            autoComplete="new-password"
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            error={!!errors.password_confirmation}
                            helperText={errors.password_confirmation}
                            slotProps={adorno(<LockOutlinedIcon fontSize="small" color="action" />)}
                        />

                        {errors.register && (
                            <Alert severity="error" sx={{ borderRadius: 2 }}>
                                {errors.register}
                            </Alert>
                        )}

                        <Button
                            type="submit"
                            variant="contained"
                            disabled={processing}
                            size="large"
                            sx={{
                                mt: 1,
                                py: 1.3,
                                borderRadius: 2,
                                textTransform: 'none',
                                fontWeight: 600,
                                fontSize: '15px',
                                backgroundColor: '#0d3b66',
                                '&:hover': { backgroundColor: '#0a2e50' },
                            }}
                        >
                            {processing ? <CircularProgress size={22} color="inherit" /> : 'Criar conta'}
                        </Button>
                    </Box>

                    <Typography variant="body2" sx={{ color: 'text.secondary', mt: 3, textAlign: 'center' }}>
                        Já tem uma conta?{' '}
                        <Link href="/login" underline="hover" sx={{ fontWeight: 600, color: '#0d3b66' }}>
                            Entrar
                        </Link>
                    </Typography>
                </Box>
            </Paper>
        </Box>
    );
}
