import React from 'react';
import { Box, Chip, Paper, Typography } from '@mui/material';

export const AZUL = '#0c326f';
export const AMARELO = '#ffcd07';

// "2026-11-24" -> "24/11/2026"
export function formatarData(iso) {
    if (!iso) return '';
    const [ano, mes, dia] = iso.split('-');
    return `${dia}/${mes}/${ano}`;
}

// "2026-11-24" -> "ter"
export function diaDaSemana(iso) {
    if (!iso) return '';
    const data = new Date(`${iso}T00:00:00`);
    return data.toLocaleDateString('pt-BR', { weekday: 'short' }).replace('.', '');
}

// "2026-11" -> "novembro de 2026"
export function nomeDoMes(anoMes) {
    if (!anoMes) return '';
    const data = new Date(`${anoMes}-01T00:00:00`);
    return data.toLocaleDateString('pt-BR', { month: 'long', year: 'numeric' });
}

// 125 -> "2h05", 45 -> "45 min"
export function formatarPermanencia(minutos) {
    if (minutos === null || minutos === undefined) return '—';
    if (minutos < 60) return `${minutos} min`;
    const horas = Math.floor(minutos / 60);
    const resto = String(minutos % 60).padStart(2, '0');
    return `${horas}h${resto}`;
}

// "07:10:05" -> "07:10"
export function horaCurta(hora) {
    return hora ? String(hora).slice(0, 5) : '—';
}

export const SITUACAO_ALUNO = {
    na_escola: { texto: 'Na escola', cor: 'success' },
    saiu: { texto: 'Já saiu da escola', cor: 'info' },
    sem_registro: { texto: 'Sem registro hoje', cor: 'default' },
};

export const STATUS_DIA = {
    presente: { texto: 'Presente', cor: 'success' },
    atrasado: { texto: 'Atrasado', cor: 'warning' },
    ausente: { texto: 'Falta', cor: 'error' },
    sem_registro: { texto: 'Ainda sem registro', cor: 'default' },
};

export function Indicador({ titulo, valor, cor, detalhe }) {
    return (
        <Paper elevation={2} sx={{ p: 2.5, borderRadius: 2 }}>
            <Typography variant="body2" sx={{ color: 'text.secondary' }}>{titulo}</Typography>
            <Typography sx={{ fontSize: '1.9rem', fontWeight: 700, lineHeight: 1.2, color: cor ?? AZUL }}>
                {valor}
            </Typography>
            {detalhe && (
                <Typography variant="caption" sx={{ color: 'text.secondary' }}>{detalhe}</Typography>
            )}
        </Paper>
    );
}

export function StatusChip({ mapa, chave, ...resto }) {
    const item = mapa[chave];
    if (!item) return null;
    return <Chip size="small" color={item.cor} label={item.texto} {...resto} />;
}

export function TituloPagina({ icone, titulo, subtitulo, children }) {
    return (
        <Box sx={{ display: 'flex', alignItems: 'center', gap: 1.5, mb: 3, flexWrap: 'wrap' }}>
            {icone && <Box sx={{ color: AZUL, display: 'flex' }}>{icone}</Box>}
            <Box sx={{ flexGrow: 1 }}>
                <Typography variant="h5" sx={{ fontWeight: 700, color: AZUL }}>{titulo}</Typography>
                {subtitulo && (
                    <Typography variant="body2" sx={{ color: 'text.secondary' }}>{subtitulo}</Typography>
                )}
            </Box>
            {children}
        </Box>
    );
}

export const estiloBotaoPrimario = {
    textTransform: 'none',
    fontWeight: 600,
    bgcolor: AZUL,
    '&:hover': { bgcolor: '#0a2757' },
};
