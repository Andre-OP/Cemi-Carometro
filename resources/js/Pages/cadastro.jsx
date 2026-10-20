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

export default function Register() {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        matricula: '',
        email: '',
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
                        <Typography variant="h5" fontWeight={700} gutterBottom>
                            CEMI Cruzeiro
                        </Typography>
                        <Typography variant="body2" sx={{ opacity: 0.85, lineHeight: 1.7 }}>
                            Crie seu acesso como responsável e acompanhe de perto
                            a jornada escolar do seu filho ou filha.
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

                    <Typography variant="h5" fontWeight={700} gutterBottom>
                        Criar conta
                    </Typography>
                    <Typography variant="body2" color="text.secondary" sx={{ mb: 4 }}>
                        Preencha os dados abaixo para se cadastrar
                    </Typography>

                    <Box component="form" onSubmit={handleSubmit} sx={{ display: 'flex', flexDirection: 'column', gap: 2.5 }}>
                        <TextField
                            label="Nome completo"
                            type="text"
                            fullWidth
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            error={!!errors.name}
                            helperText={errors.name}
                            placeholder="Seu nome completo"
                            InputProps={{
                                startAdornment: (
                                    <InputAdornment position="start">
                                        <PersonOutlineIcon fontSize="small" color="action" />
                                    </InputAdornment>
                                ),
                            }}
                        />

                        <TextField
                            label="Matrícula do aluno"
                            type="text"
                            fullWidth
                            value={data.matricula}
                            onChange={(e) => setData('matricula', e.target.value)}
                            error={!!errors.matricula}
                            helperText={errors.matricula || 'Número de matrícula'}
                            placeholder="Ex: 20261234"
                            InputProps={{
                                startAdornment: (
                                    <InputAdornment position="start">
                                        <BadgeOutlinedIcon fontSize="small" color="action" />
                                    </InputAdornment>
                                ),
                            }}
                        />

                        <TextField
                            label="E-mail"
                            type="email"
                            fullWidth
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            error={!!errors.email}
                            helperText={errors.email}
                            placeholder="seu@email.com"
                            InputProps={{
                                startAdornment: (
                                    <InputAdornment position="start">
                                        <EmailOutlinedIcon fontSize="small" color="action" />
                                    </InputAdornment>
                                ),
                            }}
                        />

                        <TextField
                            label="Senha"
                            type="password"
                            fullWidth
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            error={!!errors.password}
                            helperText={errors.password}
                            placeholder="••••••••"
                            InputProps={{
                                startAdornment: (
                                    <InputAdornment position="start">
                                        <LockOutlinedIcon fontSize="small" color="action" />
                                    </InputAdornment>
                                ),
                            }}
                        />

                        <TextField
                            label="Confirmar senha"
                            type="password"
                            fullWidth
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            error={!!errors.password_confirmation}
                            helperText={errors.password_confirmation}
                            placeholder="••••••••"
                            InputProps={{
                                startAdornment: (
                                    <InputAdornment position="start">
                                        <LockOutlinedIcon fontSize="small" color="action" />
                                    </InputAdornment>
                                ),
                            }}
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

                    <Typography variant="body2" color="text.secondary" sx={{ mt: 3, textAlign: 'center' }}>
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