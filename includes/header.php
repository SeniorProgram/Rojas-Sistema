<?php
// Carga la configuración y la base de datos.
require_once __DIR__ . '/../config/database.php';

// Asegurarnos de que la sesión esté iniciada
if (session_status() == PHP_SESSION_NONE) { 
    session_start(); 
}
$__uri = $_SERVER['REQUEST_URI'] ?? '';
$__section = 'Sistema';
if (preg_match('#/modules/([^/]+)/#', $__uri, $m)) {
    $__map = ['auth' => 'Login'];
    $__section = isset($__map[$m[1]]) ? $__map[$m[1]] : ucfirst($m[1]);
} elseif (strpos($__uri, '/index.php') !== false) {
    $__section = 'Dashboard';
}
$__appName = getConfig('nombre_tienda') ?? 'Rojas Distribuciones';
$__pageTitle = isset($page_title) && $page_title ? $page_title : $__section;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $__appName . ' - ' . $__pageTitle; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="/mi_sistema/image/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="/mi_sistema/assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        :root {
            --color-primary: #e60023;
            --color-accent: #ff3b3b;
            --color-light: #ffffff;
            --color-primary-dark: #990014;
            --color-primary-light: #ff4d4d;
            --color-accent-dark: #ff1f1f;
            --color-accent-light: #ff8a8a;
            --shadow: 0 2px 12px rgba(0, 0, 0, 0.15);
            --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.2);
        }
        
        body {
            background: var(--color-light);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        
        .main-layout {
            display: flex;
            min-height: 100vh;
        }
        
        /* ============================================
           SIDEBAR
        ============================================ */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
            box-shadow: var(--shadow-lg);
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            z-index: 1000;
            transform: translateX(-100%);
            transition: transform 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        
        .sidebar::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--color-accent);
        }
        
        .sidebar.active {
            transform: translateX(0);
        }
        
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.1);
            flex-shrink: 0;
        }
        
        .sidebar-brand {
            color: white;
            text-decoration: none;
            font-size: 1.3rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
        }
        
        .sidebar-brand i {
            color: var(--color-accent);
            font-size: 1.5rem;
        }
        
        .sidebar-brand:hover {
            color: var(--color-accent);
        }
        
        .sidebar-nav {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 1rem 0 9rem 0;
        }
        
        .sidebar-nav::-webkit-scrollbar {
            width: 6px;
        }
        
        .sidebar-nav::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
        }
        
        .sidebar-nav::-webkit-scrollbar-thumb {
            background: var(--color-accent);
            border-radius: 3px;
        }
        
        .nav-item {
            margin-bottom: 4px;
            padding: 0 0.75rem;
        }
        
        .nav-link {
            color: rgba(236, 240, 241, 0.85) !important;
            padding: 12px 16px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
            border-radius: 8px;
            cursor: pointer;
            position: relative;
            font-weight: 500;
        }
        
        .nav-link::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 3px;
            height: 0;
            background: var(--color-accent);
            border-radius: 0 3px 3px 0;
            transition: height 0.3s ease;
        }
        
        .nav-link:hover {
            background: rgba(255, 59, 59, 0.15);
            color: white !important;
        }
        
        .nav-link:hover::before {
            height: 60%;
        }
        
        .nav-link.active {
            background: rgba(255, 59, 59, 0.2);
            color: #fff !important;
            font-weight: 600;
        }
        
        .nav-link.active::before {
            height: 80%;
        }
        
        .nav-link i {
            font-size: 1.1rem;
            width: 20px;
            text-align: center;
        }
        
        .nav-link i.ms-auto {
            font-size: 0.75rem;
            transition: transform 0.3s ease;
        }
        
        .nav-link.expanded i.ms-auto {
            transform: rotate(180deg);
        }
        
        .dropdown-menu-custom {
            background: rgba(26, 38, 47, 0.6);
            border: none;
            margin: 4px 0 0 0;
            padding: 0;
            overflow: hidden;
            max-height: 0;
            opacity: 0;
            transition: all 0.3s ease;
            border-radius: 6px;
        }
        
        .dropdown-menu-custom.show {
            max-height: 1000px;
            opacity: 1;
            padding: 4px 0;
        }
        
        .dropdown-item-custom {
            color: rgba(236, 240, 241, 0.8) !important;
            padding: 10px 16px 10px 48px;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.2s ease;
            text-decoration: none;
            font-size: 0.9rem;
            border-radius: 6px;
            margin: 2px 8px;
        }
        
        .dropdown-item-custom::before {
            content: '';
            position: absolute;
            left: 36px;
            width: 4px;
            height: 4px;
            background: var(--color-accent);
            border-radius: 50%;
        }
        
        .dropdown-item-custom:hover {
            background: rgba(255, 59, 59, 0.15);
            color: white !important;
            padding-left: 52px;
        }
        
        .dropdown-item-custom.active {
            background: rgba(255, 59, 59, 0.25);
            color: #fff !important;
            font-weight: 600;
        }
        
        /* ============================================
           TOP NAVBAR - BOTÓN A LA IZQUIERDA
        ============================================ */
        .top-navbar {
            background: white;
            box-shadow: var(--shadow);
            padding: 0.75rem 0;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 999;
            height: 70px;
            border-bottom: 2px solid var(--color-light);
        }
        
        .navbar-container {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        
        .navbar-toggler-custom {
            background: var(--color-primary);
            border: none;
            color: white;
            border-radius: 8px;
            padding: 10px 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(44, 62, 80, 0.2);
            order: 1; /* Primero */
        }
        
        .navbar-toggler-custom:hover {
            background: var(--color-accent);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(26, 188, 156, 0.3);
        }
        
        .navbar-brand-main {
            color: var(--color-primary) !important;
            font-size: 1.5rem;
            font-weight: 700;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
            order: 2; /* Segundo */
        }
        
        .navbar-brand-main i {
            color: var(--color-accent);
            font-size: 1.75rem;
        }
        
        .navbar-brand-main:hover {
            color: var(--color-accent) !important;
        }
        
        /* ============================================
           CONTENT AREA
        ============================================ */
        .content-area {
            flex: 1;
            margin-top: 70px;
            padding: 2rem;
            transition: margin-left 0.3s ease;
            min-height: calc(100vh - 70px);
        }
        
        .content-area.shifted {
            margin-left: 280px;
        }
        
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(44, 62, 80, 0.5);
            backdrop-filter: blur(4px);
            z-index: 999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .overlay.active {
            opacity: 1;
            visibility: visible;
        }
        
        /* ============================================
           USER PROFILE
        ============================================ */
        .user-profile {
            padding: 1.25rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.15);
            flex-shrink: 0;
            position: sticky;
            bottom: 0;
            margin-top: auto;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            margin-bottom: 12px;
            padding: 10px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.05);
        }
        
        .user-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: var(--color-accent);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            border: 2px solid rgba(255, 59, 59, 0.3);
            font-size: 16px;
            flex-shrink: 0;
        }
        
        .user-info-text {
            flex: 1;
            min-width: 0;
        }
        
        .user-info-text .fw-bold {
            font-size: 0.95rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .user-info-text small {
            font-size: 0.75rem;
            color: var(--color-accent);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .user-info-text small::before {
            content: '';
            width: 6px;
            height: 6px;
            background: var(--color-accent);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }
        
        .user-profile .nav-link {
            margin: 4px 0;
            padding: 10px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.05);
            font-size: 0.9rem;
        }
        
        .user-profile .nav-link:hover {
            background: rgba(255, 59, 59, 0.15);
        }
        
        /* ============================================
           RESPONSIVE
        ============================================ */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
            }
            
            .content-area.shifted {
                margin-left: 0;
            }
        }
    </style>
</head>
<body class="bg-light">

<!-- Navbar Superior - BOTÓN A LA IZQUIERDA -->
<nav class="top-navbar">
    <div class="container-fluid">
        <div class="navbar-container">
            <?php if (isset($_SESSION['id_usuario'])): ?>
            <div class="navbar-toggler-custom" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </div>
            <?php endif; ?>
            
            <a class="navbar-brand-main" href="/mi_sistema/index.php">
                <img src="/mi_sistema/image/logo.png" alt="Logo" style="height:24px;width:auto">
                <span><?php echo getConfig('nombre_tienda') ?? 'Rojas Distribuciones'; ?></span>
            </a>
        </div>
    </div>
</nav>

<!-- Overlay -->
<div class="overlay" id="overlay"></div>

<!-- Sidebar -->
<?php if (isset($_SESSION['id_usuario'])): ?>
<aside class="sidebar" id="sidebar">
    <!-- Header del Sidebar -->
    <div class="sidebar-header">
        <a href="/mi_sistema/index.php" class="sidebar-brand">
            <img src="/mi_sistema/image/logo.png" alt="Logo" style="height:24px;width:auto">
            <span><?php echo getConfig('nombre_tienda') ?? 'Rojas Distribuciones'; ?></span>
        </a>
    </div>
    
    <!-- Navegación con scroll -->
    <nav class="sidebar-nav">
        <!-- Dashboard -->
        <?php if (tienePermiso('dashboard_ver')): ?>
        <div class="nav-item">
            <a class="nav-link" href="/mi_sistema/index.php">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard</span>
            </a>
        </div>
        <?php endif; ?>
        
        <!-- Ventas -->
        <?php if (tienePermiso('ventas_crear') || tienePermiso('ventas_ver_listado')): ?>
        <div class="nav-item">
            <a class="nav-link" href="javascript:void(0)" onclick="toggleDropdown('ventasDropdown', this)">
                <i class="fas fa-cash-register"></i>
                <span>Ventas</span>
                <i class="fas fa-chevron-down ms-auto"></i>
            </a>
            <div class="dropdown-menu-custom" id="ventasDropdown">
                <?php if (tienePermiso('ventas_crear')): ?>
                    <a class="dropdown-item-custom" href="/mi_sistema/modules/ventas/index.php">
                        <i class="fas fa-plus-circle"></i>
                        <span>Punto de Venta (POS)</span>
                    </a>
                <?php endif; ?>
                <?php if (tienePermiso('ventas_ver_listado')): ?>
                    <a class="dropdown-item-custom" href="/mi_sistema/modules/ventas/listado_ventas.php">
                        <i class="fas fa-history"></i>
                        <span>Historial de Ventas</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- INVENTARIO -->
        <?php if (tienePermiso('productos_ver_lista') || tienePermiso('inventario_guia_entrada') || tienePermiso('inventario_guia_salida') || tienePermiso('inventario_kardex')): ?>
        <div class="nav-item">
            <a class="nav-link" href="javascript:void(0)" onclick="toggleDropdown('inventarioDropdown', this)">
                <i class="fas fa-boxes"></i>
                <span>Inventario</span>
                <i class="fas fa-chevron-down ms-auto"></i>
            </a>
            <div class="dropdown-menu-custom" id="inventarioDropdown">
                <?php if (tienePermiso('productos_ver_lista')): ?>
                    <a class="dropdown-item-custom" href="/mi_sistema/modules/productos/index.php">
                        <i class="fas fa-box"></i>
                        <span>Productos</span>
                    </a>
                <?php endif; ?>
                <?php if (tienePermiso('productos_ver_lista')): ?>
                    <a class="dropdown-item-custom" href="/mi_sistema/modules/productos/entrada/index.php">
                        <i class="fas fa-download"></i>
                        <span>Guía de Entrada</span>
                    </a>
                <?php endif; ?>
                <?php if (tienePermiso('productos_ver_lista')): ?>
                    <a class="dropdown-item-custom" href="/mi_sistema/modules/productos/salida/index.php">
                        <i class="fas fa-upload"></i>
                        <span>Guía de Salida</span>
                    </a>
                <?php endif; ?>
                <?php if (tienePermiso('productos_ver_lista')): ?>
                    <a class="dropdown-item-custom" href="/mi_sistema/modules/productos/ajustes.php">
                        <i class="fas fa-sliders-h"></i>
                        <span>Ajuste de Inventario</span>
                    </a>
                <?php endif; ?>
                <?php if (tienePermiso('productos_ver_lista')): ?>
                    <a class="dropdown-item-custom" href="/mi_sistema/modules/productos/transferencias.php">
                        <i class="fas fa-exchange-alt"></i>
                        <span>Transferencias</span>
                    </a>
                <?php endif; ?>
                <?php if (tienePermiso('productos_ver_lista')): ?>
                    <a class="dropdown-item-custom" href="/mi_sistema/modules/productos/kardex/index.php">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Kardex</span>
                    </a>
                <?php endif; ?>
                <?php if (tienePermiso('productos_ver_lista')): ?>
                    <a class="dropdown-item-custom" href="/mi_sistema/modules/productos/alertas/index.php">
                        <i class="fas fa-bell"></i>
                        <span>Alertas de Stock</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Categorías -->
        <?php if (tienePermiso('categorias_ver_lista')): ?>
        <div class="nav-item">
            <a class="nav-link" href="/mi_sistema/modules/categorias/index.php">
                <i class="fas fa-tags"></i>
                <span>Categorías</span>
            </a>
        </div>
        <?php endif; ?>

        <!-- Compras -->
        <?php if (tienePermiso('compras_ver_lista')): ?>
        <div class="nav-item">
            <a class="nav-link" href="/mi_sistema/modules/compras/index.php">
                <i class="fas fa-shopping-cart"></i>
                <span>Compras</span>
            </a>
        </div>
        <?php endif; ?>

        <!-- Proveedores -->
        <?php if (tienePermiso('proveedores_ver_lista')): ?>
        <div class="nav-item">
            <a class="nav-link" href="/mi_sistema/modules/proveedores/index.php">
                <i class="fas fa-truck-loading"></i>
                <span>Proveedores</span>
            </a>
        </div>
        <?php endif; ?>

        <!-- Clientes -->
        <?php if (tienePermiso('clientes_ver_lista')): ?>
        <div class="nav-item">
            <a class="nav-link" href="/mi_sistema/modules/clientes/index.php">
                <i class="fas fa-users"></i>
                <span>Clientes</span>
            </a>
        </div>
        <?php endif; ?>

        <!-- Caja -->
        <?php if (tienePermiso('caja_gestionar')): ?>
        <div class="nav-item">
            <a class="nav-link" href="/mi_sistema/modules/caja/index.php">
                <i class="fas fa-wallet"></i>
                <span>Caja</span>
            </a>
        </div>
        <?php endif; ?>

        <!-- Reportes -->
        <?php if (tienePermiso('reportes_ver_ventas') || tienePermiso('reportes_ver_inventario')): ?>
        <div class="nav-item">
            <a class="nav-link" href="/mi_sistema/modules/reportes/index.php">
                <i class="fas fa-chart-bar"></i>
                <span>Reportes</span>
            </a>
        </div>
        <?php endif; ?>

        <!-- Agua pH -->
        <div class="nav-item">
            <a class="nav-link" href="/mi_sistema/modules/agua_ph/index.php">
                <i class="fas fa-tint"></i>
                <span>Agua pH</span>
            </a>
        </div>

        <!-- Usuarios -->
        <?php if (tienePermiso('usuarios_ver_lista')): ?>
        <div class="nav-item">
            <a class="nav-link" href="/mi_sistema/modules/usuarios/index.php">
                <i class="fas fa-user-shield"></i>
                <span>Usuarios</span>
            </a>
        </div>
        <?php endif; ?>

        <!-- Roles -->
        <?php if (tienePermiso('admin_gestionar_permisos')): ?>
        <div class="nav-item">
            <a class="nav-link" href="/mi_sistema/modules/roles/index.php">
                <i class="fas fa-user-tag"></i>
                <span>Roles</span>
            </a>
        </div>
        <?php endif; ?>
    </nav>
    
    <!-- Perfil de Usuario -->
    <div class="user-profile">
        <div class="user-info">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['nombre_usuario'] ?? 'U', 0, 1)); ?>
            </div>
            <div class="user-info-text">
                <div class="fw-bold"><?php echo htmlspecialchars($_SESSION['nombre_usuario'] ?? 'Usuario'); ?></div>
                <small>En línea</small>
            </div>
        </div>
        <div class="d-grid gap-2">
            <a href="/mi_sistema/modules/perfil/index.php" class="nav-link text-center">
                <i class="fas fa-user-circle"></i> Mi Perfil
            </a>
            <a href="/mi_sistema/modules/auth/logout.php" class="nav-link text-center">
                <i class="fas fa-power-off"></i> Cerrar Sesión
            </a>
        </div>
    </div>
</aside>
<?php endif; ?>

<!-- Área de Contenido -->
<main class="content-area" id="contentArea">

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    const contentArea = document.getElementById('contentArea');

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
            
            if (window.innerWidth > 768) {
                contentArea.classList.toggle('shifted');
            }
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            contentArea.classList.remove('shifted');
        });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            contentArea.classList.remove('shifted');
        }
    });

    const currentPath = window.location.pathname;
    const navLinks = document.querySelectorAll('.nav-link[href]');
    
    navLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (href && currentPath.includes(href) && href !== '/mi_sistema/index.php') {
            link.classList.add('active');
        }
    });
    
    const dropdownItems = document.querySelectorAll('.dropdown-item-custom');
    dropdownItems.forEach(item => {
        const href = item.getAttribute('href');
        if (href && currentPath.includes(href)) {
            item.classList.add('active');
            
            const dropdown = item.closest('.dropdown-menu-custom');
            if (dropdown) {
                dropdown.classList.add('show');
                const parentLink = dropdown.previousElementSibling;
                if (parentLink) {
                    parentLink.classList.add('expanded', 'active');
                }
            }
        }
    });
});

function toggleDropdown(dropdownId, element) {
    const dropdown = document.getElementById(dropdownId);
    
    if (!dropdown) return;
    
    const allDropdowns = document.querySelectorAll('.dropdown-menu-custom');
    const allLinks = document.querySelectorAll('.nav-link[onclick]');
    
    if (dropdown.classList.contains('show')) {
        dropdown.classList.remove('show');
        element.classList.remove('expanded');
        return;
    }
    
    allDropdowns.forEach(dd => {
        if (dd.id !== dropdownId) {
            dd.classList.remove('show');
        }
    });
    
    allLinks.forEach(link => {
        if (link !== element) {
            link.classList.remove('expanded');
        }
    });
    
    dropdown.classList.add('show');
    element.classList.add('expanded');
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
