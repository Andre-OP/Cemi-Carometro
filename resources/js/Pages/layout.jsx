import React, { useState } from 'react';
import {
    Box, Drawer, AppBar, Toolbar, List, ListItem, ListItemButton, ListItemIcon,
    ListItemText, Typography, IconButton, Avatar, Divider,
} from '@mui/material';
import { Link, router, usePage } from '@inertiajs/react';
import MenuIcon from '@mui/icons-material/Menu';
import PersonAddAlt1Icon from '@mui/icons-material/PersonAddAlt1';
import GroupsIcon from '@mui/icons-material/Groups';
import AccessTimeIcon from '@mui/icons-material/AccessTime';
import LogoutIcon from '@mui/icons-material/Logout';
import SchoolIcon from '@mui/icons-material/School';
import KeyOutlinedIcon from '@mui/icons-material/KeyOutlined';

const drawerWidth = 260;

const reportMenuItem = [
    { label: 'Movimentações', icon: <AccessTimeIcon />, href: '/' },
];

const passwordMenuItem = [
    { label: 'Trocar senha', icon: <KeyOutlinedIcon />, href: '/senha' },
];

const adminMenuItems = [
    { label: 'Estudantes', icon: <GroupsIcon />, href: '/estudantes' },
    { label: 'Cadastrar Estudante', icon: <PersonAddAlt1Icon />, href: '/estudantes/cadastro' },
];

export default function Layout({ children, title }) {
    const [mobileOpen, setMobileOpen] = useState(false);
    const { url, props } = usePage();
    const isAdmin = Boolean(props.auth?.user?.is_admin);
    const menuItems = isAdmin
        ? [...reportMenuItem, ...adminMenuItems, ...passwordMenuItem]
        : [...reportMenuItem, ...passwordMenuItem];

    const drawerContent = (
        <Box sx={{ height: '100%', display: 'flex', flexDirection: 'column' }}>
            <Toolbar sx={{ display: 'flex', alignItems: 'center', gap: 1.5, bgcolor: '#0c326f' }}>
                <Avatar src="/cemi-icon.png" variant="square" sx={{ width: 40, height: 40, bgcolor: '#fff', p: 0.3 }} />
                <Box>
                    <Typography sx={{ color: '#fff', fontWeight: 700, fontSize: '0.95rem', lineHeight: 1.2 }}>
                        CEMI Cruzeiro
                    </Typography>
                    <Typography sx={{ color: '#ffcd07', fontSize: '0.7rem', fontWeight: 600 }}>
                        {isAdmin ? 'PAINEL ADMINISTRATIVO' : 'PORTAL DO ESTUDANTE'}
                    </Typography>
                </Box>
            </Toolbar>
            <Divider />
            <List sx={{ flexGrow: 1, px: 1, py: 2 }}>
                {menuItems.map((item) => {
                    const active = url === item.href;
                    return (
                        <ListItem key={item.href} disablePadding sx={{ mb: 0.5 }}>
                            <ListItemButton
                                component={Link}
                                href={item.href}
                                selected={active}
                                sx={{
                                    borderRadius: 2,
                                    '&.Mui-selected': {
                                        bgcolor: '#0c326f',
                                        color: '#fff',
                                        '& .MuiListItemIcon-root': { color: '#ffcd07' },
                                        '&:hover': { bgcolor: '#0c326f' },
                                    },
                                }}
                            >
                                <ListItemIcon sx={{ minWidth: 40, color: active ? '#ffcd07' : '#0c326f' }}>
                                    {item.icon}
                                </ListItemIcon>
                                <ListItemText
                                    primary={item.label}
                                    primaryTypographyProps={{ fontSize: '0.9rem', fontWeight: active ? 700 : 500 }}
                                />
                            </ListItemButton>
                        </ListItem>
                    );
                })}
            </List>
            <Divider />
            <List sx={{ px: 1, py: 1 }}>
                <ListItem disablePadding>
                    <ListItemButton
                        component="button"
                        type="button"
                        onClick={() => router.post('/logout')}
                        sx={{ borderRadius: 2, color: '#c62828' }}
                    >
                        <ListItemIcon sx={{ minWidth: 40, color: '#c62828' }}>
                            <LogoutIcon />
                        </ListItemIcon>
                        <ListItemText primary="Sair" primaryTypographyProps={{ fontSize: '0.9rem', fontWeight: 600 }} />
                    </ListItemButton>
                </ListItem>
            </List>
        </Box>
    );

    return (
        <Box sx={{ display: 'flex', minHeight: '100vh', bgcolor: '#f4f6f8' }}>
            <AppBar
                position="fixed"
                sx={{
                    bgcolor: '#0c326f',
                    boxShadow: 'none',
                    borderBottom: '4px solid #ffcd07',
                    width: { md: `calc(100% - ${drawerWidth}px)` },
                    ml: { md: `${drawerWidth}px` },
                }}
            >
                <Toolbar>
                    <IconButton
                        color="inherit"
                        edge="start"
                        onClick={() => setMobileOpen(true)}
                        sx={{ mr: 2, display: { md: 'none' } }}
                    >
                        <MenuIcon />
                    </IconButton>
                    <SchoolIcon sx={{ color: '#ffcd07', mr: 1.5, display: { xs: 'none', sm: 'block' } }} />
                    <Typography variant="h6" sx={{ fontWeight: 700 }}>
                        {title || 'Portal de Acompanhamento Escolar'}
                         <Box sx={{ display: 'flex', alignItems: 'center', gap: 2 }}>
                                
                                <Box>
                                    <Typography variant="subtitle2" sx={{ letterSpacing: 1, color: '#b0bec5', textTransform: 'uppercase', fontSize: '0.75rem' }}>
                                        Centro de Ensino Médio Integrado • CEMI Cruzeiro - DF
                                    </Typography>
                                    
                                </Box>
                            </Box>
                    </Typography>
                </Toolbar>
            </AppBar>

            <Box component="nav" sx={{ width: { md: drawerWidth }, flexShrink: { md: 0 } }}>
                <Drawer
                    variant="temporary"
                    open={mobileOpen}
                    onClose={() => setMobileOpen(false)}
                    ModalProps={{ keepMounted: true }}
                    sx={{
                        display: { xs: 'block', md: 'none' },
                        '& .MuiDrawer-paper': { boxSizing: 'border-box', width: drawerWidth },
                    }}
                >
                    {drawerContent}
                </Drawer>
                <Drawer
                    variant="permanent"
                    sx={{
                        display: { xs: 'none', md: 'block' },
                        '& .MuiDrawer-paper': { boxSizing: 'border-box', width: drawerWidth, borderRight: '1px solid #e0e0e0' },
                    }}
                    open
                >
                    {drawerContent}
                </Drawer>
            </Box>

            <Box component="main" sx={{ flexGrow: 1, width: { md: `calc(100% - ${drawerWidth}px)` } }}>
                <Toolbar />
                {children}
            </Box>
        </Box>
    );
}