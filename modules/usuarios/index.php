<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario']) || !tienePermiso('usuarios_ver_lista')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// Obtener la lista de roles para el formulario
$roles_res = $conexion->query("SELECT * FROM roles ORDER BY nombre_rol ASC");

// Consulta para obtener usuarios
$sql_usuarios = "SELECT u.id_usuario, u.nombre_completo, u.username, u.activo, u.id_rol, r.nombre_rol 
                 FROM usuarios u 
                 JOIN roles r ON u.id_rol = r.id_rol 
                 ORDER BY u.nombre_completo ASC";
$usuarios_res = $conexion->query($sql_usuarios);

// Obtener todos los permisos disponibles para el modal de usuario
$permisos_disponibles = $conexion->query("SELECT * FROM permisos ORDER BY nombre_permiso ASC");
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    :root {
        --color-primary: #2c3e50;
        --color-accent: #1abc9c;
        --color-light: #ecf0f1;
        --color-primary-dark: #1a252f;
        --color-accent-dark: #16a085;
    }

    body {
        font-family: 'Inter', sans-serif !important;
    }

    /* ============================================
       HEADER DE PÁGINA
    ============================================ */
    .page-header {
        background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
        color: white;
        padding: 2.5rem;
        margin: -1.5rem -1.5rem 2rem -1.5rem;
        border-radius: 0 0 24px 24px;
        box-shadow: 0 8px 24px rgba(44, 62, 80, 0.15);
        position: relative;
        overflow: hidden;
    }

    .page-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-image: 
            linear-gradient(30deg, transparent 0%, transparent 49%, rgba(26, 188, 156, 0.08) 49%, rgba(26, 188, 156, 0.08) 51%, transparent 51%, transparent 100%),
            linear-gradient(-30deg, transparent 0%, transparent 49%, rgba(26, 188, 156, 0.08) 49%, rgba(26, 188, 156, 0.08) 51%, transparent 51%, transparent 100%);
        background-size: 60px 60px;
    }

    .page-header::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: var(--color-accent);
    }

    .page-header .container-fluid {
        position: relative;
        z-index: 2;
    }

    .page-title {
        font-size: 2rem;
        font-weight: 800;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .page-title i {
        color: var(--color-accent);
        font-size: 2rem;
    }

    /* ============================================
       TARJETA PRINCIPAL
    ============================================ */
    .main-card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 4px 16px rgba(44, 62, 80, 0.08);
        border: 1px solid rgba(44, 62, 80, 0.08);
        overflow: hidden;
        margin-bottom: 2rem;
    }

    .card-header-custom {
        background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
        color: white;
        padding: 1.5rem 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: relative;
    }

    .card-header-custom::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 2rem;
        right: 2rem;
        height: 2px;
        background: linear-gradient(90deg, transparent, var(--color-accent), transparent);
    }

    .card-title {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .card-title i {
        color: var(--color-accent);
    }

    .btn-group-custom {
        display: flex;
        gap: 0.75rem;
    }

    /* ============================================
       BOTONES MEJORADOS
    ============================================ */
    .btn-custom {
        padding: 0.6rem 1.25rem;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.9rem;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }

    .btn-primary-custom {
        background: linear-gradient(135deg, var(--color-accent) 0%, var(--color-accent-dark) 100%);
        color: white;
        box-shadow: 0 4px 12px rgba(26, 188, 156, 0.3);
    }

    .btn-primary-custom:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(26, 188, 156, 0.4);
        color: white;
    }

    .btn-info-custom {
        background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
        color: white;
        box-shadow: 0 4px 12px rgba(44, 62, 80, 0.3);
    }

    .btn-info-custom:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(44, 62, 80, 0.4);
        color: white;
    }

    /* ============================================
       TABLA MEJORADA
    ============================================ */
    .table-custom {
        margin: 0;
    }

    .table-custom thead {
        background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
        color: white;
    }

    .table-custom thead th {
        padding: 1rem 1.25rem;
        font-weight: 700;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border: none;
    }

    .table-custom thead th i {
        color: var(--color-accent);
        margin-right: 0.5rem;
    }

    .table-custom tbody tr {
        transition: all 0.3s ease;
        border-bottom: 1px solid #e2e8f0;
    }

    .table-custom tbody tr:hover {
        background: #f8fafc;
        transform: translateX(4px);
        box-shadow: 0 2px 8px rgba(44, 62, 80, 0.08);
    }

    .table-custom tbody td {
        padding: 1.25rem 1.25rem;
        vertical-align: middle;
        font-size: 0.95rem;
    }

    /* ============================================
       BADGES MEJORADOS
    ============================================ */
    .badge-custom {
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .badge-info {
        background: linear-gradient(135deg, var(--color-accent) 0%, var(--color-accent-dark) 100%);
        color: white;
    }

    .badge-success {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
    }

    .badge-danger {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: white;
    }

    /* ============================================
       BOTONES DE ACCIÓN
    ============================================ */
    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }

    .btn-action {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        font-size: 0.9rem;
    }

    .btn-info {
        background: var(--color-accent);
        color: white;
    }

    .btn-info:hover {
        background: var(--color-accent-dark);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(26, 188, 156, 0.4);
    }

    .btn-edit {
        background: #f59e0b;
        color: white;
    }

    .btn-edit:hover {
        background: #d97706;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(245, 158, 11, 0.4);
    }

    .btn-toggle {
        background: #10b981;
        color: white;
    }

    .btn-toggle:hover {
        background: #059669;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
    }

    .btn-deactivate {
        background: #ef4444;
        color: white;
    }

    .btn-deactivate:hover {
        background: #dc2626;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
    }

    /* ============================================
       MODALES MEJORADOS
    ============================================ */
    .modal-content {
        border-radius: 20px;
        border: none;
        overflow: hidden;
        box-shadow: 0 20px 60px rgba(44, 62, 80, 0.3);
    }

    .modal-header-custom {
        background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
        color: white;
        padding: 1.75rem 2rem;
        border: none;
    }

    .modal-header-custom.info {
        background: linear-gradient(135deg, var(--color-accent) 0%, var(--color-accent-dark) 100%);
    }

    .modal-title {
        font-size: 1.5rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .modal-title i {
        font-size: 1.75rem;
    }

    .modal-body {
        padding: 2rem;
    }

    /* ============================================
       TABS MEJORADOS
    ============================================ */
    .nav-tabs-custom {
        border-bottom: 2px solid #e2e8f0;
        margin-bottom: 2rem;
    }

    .nav-tabs-custom .nav-link {
        color: #64748b;
        font-weight: 600;
        padding: 1rem 1.5rem;
        border: none;
        border-bottom: 3px solid transparent;
        transition: all 0.3s ease;
    }

    .nav-tabs-custom .nav-link:hover {
        color: var(--color-accent);
        border-bottom-color: rgba(26, 188, 156, 0.3);
    }

    .nav-tabs-custom .nav-link.active {
        color: var(--color-accent);
        border-bottom-color: var(--color-accent);
        background: transparent;
    }

    .nav-tabs-custom .nav-link i {
        margin-right: 0.5rem;
    }

    /* ============================================
       FORMULARIOS MEJORADOS
    ============================================ */
    .form-label {
        font-weight: 600;
        color: var(--color-primary);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .form-label i {
        color: var(--color-accent);
    }

    .form-control, .form-select {
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.75rem 1rem;
        transition: all 0.3s ease;
        font-size: 0.95rem;
    }

    .form-control:focus, .form-select:focus {
        border-color: var(--color-accent);
        box-shadow: 0 0 0 4px rgba(26, 188, 156, 0.1);
    }

    /* ============================================
       PERMISOS GRID
    ============================================ */
    .permissions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 1rem;
        max-height: 450px;
        overflow-y: auto;
        padding: 1.5rem;
        background: #f8fafc;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
    }

    .permissions-grid::-webkit-scrollbar {
        width: 8px;
    }

    .permissions-grid::-webkit-scrollbar-track {
        background: #e2e8f0;
        border-radius: 10px;
    }

    .permissions-grid::-webkit-scrollbar-thumb {
        background: var(--color-accent);
        border-radius: 10px;
    }

    .permission-item {
        background: white;
        padding: 1rem;
        border-radius: 10px;
        border: 2px solid #e2e8f0;
        transition: all 0.3s ease;
    }

    .permission-item:hover {
        border-color: var(--color-accent);
        box-shadow: 0 4px 12px rgba(26, 188, 156, 0.15);
        transform: translateY(-2px);
    }

    .form-check-input {
        width: 20px;
        height: 20px;
        cursor: pointer;
        border: 2px solid #cbd5e1;
    }

    .form-check-input:checked {
        background-color: var(--color-accent);
        border-color: var(--color-accent);
    }

    .form-check-label {
        cursor: pointer;
        margin-left: 0.5rem;
    }

    /* ============================================
       ALERTAS MEJORADAS
    ============================================ */
    .alert-custom {
        border-radius: 12px;
        padding: 1.25rem 1.5rem;
        border: none;
        display: flex;
        align-items: center;
        gap: 1rem;
        font-weight: 500;
    }

    .alert-info-custom {
        background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%);
        color: #0c4a6e;
        border-left: 4px solid #0284c7;
    }

    .alert-warning-custom {
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        color: #92400e;
        border-left: 4px solid #f59e0b;
    }

    .alert-custom i {
        font-size: 1.5rem;
    }

    /* ============================================
       ANIMACIONES
    ============================================ */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .main-card {
        animation: fadeInUp 0.6s ease;
    }

    /* ============================================
       RESPONSIVE
    ============================================ */
    @media (max-width: 768px) {
        .page-header {
            padding: 1.5rem;
        }

        .page-title {
            font-size: 1.5rem;
        }

        .btn-group-custom {
            flex-direction: column;
        }

        .permissions-grid {
            grid-template-columns: 1fr;
        }

        .action-buttons {
            justify-content: center;
        }
    }
</style>

<div class="container-fluid" style="padding: 1.5rem;">
    <!-- Header de Página -->
    <div class="page-header">
        <div class="container-fluid">
            <h1 class="page-title">
                <i class="fas fa-users-cog"></i>
                Gestión de Usuarios y Permisos
            </h1>
        </div>
    </div>

    <!-- Tarjeta Principal de Usuarios -->
    <div class="main-card">
        <div class="card-header-custom">
            <h6 class="card-title">
                <i class="fas fa-users"></i>
                Lista de Usuarios
            </h6>
            <div class="btn-group-custom">
                <?php if (tienePermiso('admin_gestionar_permisos')): ?>
                    <button type="button" class="btn-custom btn-info-custom" data-bs-toggle="modal" data-bs-target="#permisosRolModal">
                        <i class="fas fa-shield-alt"></i>
                        Gestionar Permisos por Rol
                    </button>
                <?php endif; ?>
                <?php if (tienePermiso('usuarios_crear_editar')): ?>
                    <button type="button" class="btn-custom btn-primary-custom" data-bs-toggle="modal" data-bs-target="#usuarioModal">
                        <i class="fas fa-user-plus"></i>
                        Nuevo Usuario
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table table-custom" id="tablaUsuarios">
                    <thead>
                        <tr>
                            <th><i class="fas fa-hashtag"></i> ID</th>
                            <th><i class="fas fa-user"></i> Nombre Completo</th>
                            <th><i class="fas fa-at"></i> Username</th>
                            <th><i class="fas fa-user-tag"></i> Rol</th>
                            <th><i class="fas fa-toggle-on"></i> Estado</th>
                            <th style="text-align: center;"><i class="fas fa-cogs"></i> Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($usuarios_res && $usuarios_res->num_rows > 0): ?>
                            <?php while($usuario = $usuarios_res->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $usuario['id_usuario']; ?></strong></td>
                                <td><?php echo htmlspecialchars($usuario['nombre_completo']); ?></td>
                                <td><code>@<?php echo htmlspecialchars($usuario['username']); ?></code></td>
                                <td>
                                    <span class="badge-custom badge-info">
                                        <i class="fas fa-user-tag"></i>
                                        <?php echo htmlspecialchars($usuario['nombre_rol']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge-custom <?php echo $usuario['activo'] ? 'badge-success' : 'badge-danger'; ?>">
                                        <i class="fas fa-<?php echo $usuario['activo'] ? 'check-circle' : 'times-circle'; ?>"></i>
                                        <?php echo $usuario['activo'] ? 'Activo' : 'Inactivo'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <!-- Botón Ver Permisos del Rol -->
                                        <button type="button" class="btn-action btn-info" 
                                                onclick="verPermisosRol(<?php echo $usuario['id_rol']; ?>, '<?php echo htmlspecialchars($usuario['nombre_rol']); ?>')"
                                                title="Ver Permisos del Rol">
                                            <i class="fas fa-shield-alt"></i>
                                        </button>
                                        
                                        <?php if (tienePermiso('usuarios_crear_editar')): ?>
                                            <button type="button" class="btn-action btn-edit edit-user-btn" 
                                                    data-bs-toggle="modal" data-bs-target="#usuarioModal"
                                                    data-id="<?php echo $usuario['id_usuario']; ?>"
                                                    data-nombre="<?php echo htmlspecialchars($usuario['nombre_completo']); ?>"
                                                    data-username="<?php echo htmlspecialchars($usuario['username']); ?>"
                                                    data-rol="<?php echo $usuario['id_rol']; ?>"
                                                    title="Editar Usuario">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if (tienePermiso('usuarios_cambiar_estado') && $_SESSION['id_usuario'] != $usuario['id_usuario']): ?>
                                            <?php if ($usuario['activo']): ?>
                                                <a href="cambiar_estado.php?id=<?php echo $usuario['id_usuario']; ?>&estado=0" 
                                                   class="btn-action btn-deactivate" 
                                                   onclick="return confirm('¿Desactivar este usuario?')"
                                                   title="Desactivar">
                                                    <i class="fas fa-ban"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="cambiar_estado.php?id=<?php echo $usuario['id_usuario']; ?>&estado=1" 
                                                   class="btn-action btn-toggle"
                                                   onclick="return confirm('¿Activar este usuario?')"
                                                   title="Activar">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center" style="padding: 3rem;">
                                    <i class="fas fa-users" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                                    <p style="color: #64748b; font-size: 1.1rem; margin: 0;">No hay usuarios registrados</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal para Agregar/Editar Usuario -->
<div class="modal fade" id="usuarioModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header-custom">
                <h5 class="modal-title" id="usuarioModalLabel">
                    <i class="fas fa-user-plus"></i>
                    Agregar Usuario
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="guardar.php" method="POST" id="formUsuario">
                <div class="modal-body">
                    <!-- Tabs -->
                    <ul class="nav nav-tabs nav-tabs-custom" id="userTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="datos-tab" data-bs-toggle="tab" data-bs-target="#datos-basicos" type="button">
                                <i class="fas fa-user"></i> Datos Básicos
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="permisos-tab" data-bs-toggle="tab" data-bs-target="#permisos-usuario" type="button">
                                <i class="fas fa-shield-alt"></i> Permisos Personalizados
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="userTabContent">
                        <!-- Tab 1: Datos Básicos -->
                        <div class="tab-pane fade show active" id="datos-basicos">
                            <input type="hidden" name="id_usuario" id="id_usuario">
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="nombre_completo" class="form-label">
                                        <i class="fas fa-user"></i> Nombre Completo <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" name="nombre_completo" id="nombre_completo" required placeholder="Ej: Juan Pérez García">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="username" class="form-label">
                                        <i class="fas fa-at"></i> Username <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" name="username" id="username" required placeholder="Ej: jperez">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="id_rol" class="form-label">
                                        <i class="fas fa-user-tag"></i> Rol <span class="text-danger">*</span>
                                    </label>
                                    <select name="id_rol" id="id_rol" class="form-select" required>
                                        <option value="">Seleccione un rol</option>
                                        <?php if ($roles_res) { mysqli_data_seek($roles_res, 0); } ?>
                                        <?php while($rol = $roles_res->fetch_assoc()): ?>
                                            <option value="<?php echo $rol['id_rol']; ?>">
                                                <?php echo htmlspecialchars($rol['nombre_rol']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <small class="form-text text-muted">
                                        <i class="fas fa-info-circle"></i> El rol determina los permisos base
                                    </small>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="password" class="form-label">
                                        <i class="fas fa-lock"></i> Contraseña
                                    </label>
                                    <input type="password" class="form-control" name="password" id="password" placeholder="••••••••">
                                    <small class="form-text text-muted">
                                        <i class="fas fa-info-circle"></i> Dejar en blanco para no cambiar
                                    </small>
                                </div>
                            </div>

                            <div class="alert-custom alert-info-custom">
                                <i class="fas fa-lightbulb"></i>
                                <div>
                                    <strong>Tip:</strong> Los permisos del rol se asignan automáticamente. 
                                    Si necesitas permisos adicionales, ve a "Permisos Personalizados".
                                </div>
                            </div>
                        </div>

                        <!-- Tab 2: Permisos Personalizados -->
                        <div class="tab-pane fade" id="permisos-usuario">
                            <div class="alert-custom alert-warning-custom">
                                <i class="fas fa-exclamation-triangle"></i>
                                <div>
                                    <strong>Importante:</strong> Los permisos aquí son ADICIONALES a los del rol. 
                                    El usuario tendrá permisos del rol + permisos personalizados.
                                </div>
                            </div>

                            <div class="mb-3">
                                <button type="button" class="btn-custom btn-primary-custom" id="seleccionar_todos_usuario">
                                    <i class="fas fa-check-double"></i> Seleccionar Todos
                                </button>
                                <button type="button" class="btn-custom btn-info-custom" id="deseleccionar_todos_usuario">
                                    <i class="fas fa-times"></i> Deseleccionar Todos
                                </button>
                                <button type="button" class="btn-custom btn-primary-custom" id="cargar_permisos_rol">
                                    <i class="fas fa-sync"></i> Cargar Permisos del Rol
                                </button>
                            </div>

                            <div class="permissions-grid" id="permisos_usuario_list">
                                <?php 
                                mysqli_data_seek($permisos_disponibles, 0);
                                while($permiso = $permisos_disponibles->fetch_assoc()): 
                                ?>
                                <div class="permission-item">
                                    <div class="form-check">
                                        <input class="form-check-input permiso-usuario-check" 
                                               type="checkbox" 
                                               name="permisos_usuario[]" 
                                               value="<?php echo $permiso['id_permiso']; ?>" 
                                               id="perm_user_<?php echo $permiso['id_permiso']; ?>">
                                        <label class="form-check-label" for="perm_user_<?php echo $permiso['id_permiso']; ?>">
                                            <strong><?php echo htmlspecialchars($permiso['nombre_permiso']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($permiso['descripcion']); ?></small>
                                        </label>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i> Cerrar
                    </button>
                    <button type="submit" class="btn-custom btn-primary-custom">
                        <i class="fas fa-save"></i> Guardar Usuario
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para Gestionar Permisos por Rol -->
<div class="modal fade" id="permisosRolModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header-custom info">
                <h5 class="modal-title">
                    <i class="fas fa-shield-alt"></i>
                    Gestión de Permisos por Rol
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="rol_seleccionado" class="form-label">
                            <i class="fas fa-users"></i> Seleccionar Rol
                        </label>
                        <select id="rol_seleccionado" class="form-select">
                            <option value="">-- Seleccione un rol --</option>
                            <?php 
                            $roles_permisos = $conexion->query("SELECT * FROM roles ORDER BY nombre_rol ASC");
                            while($rol = $roles_permisos->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $rol['id_rol']; ?>">
                                    <?php echo htmlspecialchars($rol['nombre_rol']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <div class="alert-custom alert-info-custom">
                            <i class="fas fa-info-circle"></i>
                            <div>Seleccione un rol para ver y modificar sus permisos</div>
                        </div>
                    </div>
                </div>

                <div id="permisos_container" style="display: none;">
                    <hr>
                    <div class="mb-3">
                        <button type="button" class="btn-custom btn-primary-custom" id="seleccionar_todos">
                            <i class="fas fa-check-double"></i> Seleccionar Todos
                        </button>
                        <button type="button" class="btn-custom btn-info-custom" id="deseleccionar_todos">
                            <i class="fas fa-times"></i> Deseleccionar Todos
                        </button>
                    </div>
                    
                    <form id="formPermisos">
                        <input type="hidden" id="rol_id_hidden" name="id_rol">
                        <div class="permissions-grid" id="permisos_list">
                            <!-- Los permisos se cargarán aquí dinámicamente -->
                        </div>
                    </form>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Cerrar
                </button>
                <button type="button" class="btn-custom btn-primary-custom" id="guardar_permisos_rol" style="display: none;">
                    <i class="fas fa-save"></i> Guardar Permisos
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal para VER Permisos del Rol (Solo Lectura) -->
<div class="modal fade" id="verPermisosModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header-custom info">
                <h5 class="modal-title" id="verPermisosModalTitle">
                    <i class="fas fa-shield-alt"></i>
                    Permisos del Rol
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert-custom alert-info-custom mb-3">
                    <i class="fas fa-info-circle"></i>
                    <div>
                        <strong>Vista de Solo Lectura</strong><br>
                        Estos son los permisos asignados a este rol. Para editarlos, usa el botón "Gestionar Permisos por Rol".
                    </div>
                </div>

                <div id="permisos_readonly_container">
                    <div class="permissions-display-grid" id="permisos_readonly_list">
                        <!-- Los permisos se cargarán aquí -->
                    </div>
                </div>

                <div id="loading_permisos" style="text-align: center; padding: 3rem;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 3rem; color: var(--color-accent);"></i>
                    <p style="margin-top: 1rem; color: #64748b;">Cargando permisos...</p>
                </div>

                <div id="no_permisos" style="text-align: center; padding: 3rem; display: none;">
                    <i class="fas fa-shield-alt" style="font-size: 3rem; color: #cbd5e1;"></i>
                    <p style="margin-top: 1rem; color: #64748b;">Este rol no tiene permisos asignados</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Cerrar
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Grid para mostrar permisos en modo lectura */
.permissions-display-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 0.75rem;
    max-height: 500px;
    overflow-y: auto;
    padding: 0.5rem;
}

.permissions-display-grid::-webkit-scrollbar {
    width: 8px;
}

.permissions-display-grid::-webkit-scrollbar-track {
    background: #e2e8f0;
    border-radius: 10px;
}

.permissions-display-grid::-webkit-scrollbar-thumb {
    background: var(--color-accent);
    border-radius: 10px;
}

.permission-display-item {
    background: white;
    padding: 1rem;
    border-radius: 10px;
    border: 2px solid var(--color-accent);
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    transition: all 0.3s ease;
}

.permission-display-item:hover {
    box-shadow: 0 4px 12px rgba(26, 188, 156, 0.2);
    transform: translateY(-2px);
}

.permission-icon {
    flex-shrink: 0;
    width: 36px;
    height: 36px;
    background: linear-gradient(135deg, var(--color-accent) 0%, var(--color-accent-dark) 100%);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1rem;
}

.permission-info {
    flex: 1;
}

.permission-name {
    font-weight: 700;
    color: var(--color-primary);
    margin-bottom: 0.25rem;
    font-size: 0.9rem;
}

.permission-desc {
    font-size: 0.85rem;
    color: #64748b;
    line-height: 1.4;
}
</style>

<script src="/mi_sistema/assets/js/usuarios.js"></script>

<script>
// Función para ver permisos del rol (solo lectura)
function verPermisosRol(idRol, nombreRol) {
    const modal = new bootstrap.Modal(document.getElementById('verPermisosModal'));
    const modalTitle = document.getElementById('verPermisosModalTitle');
    const permisosList = document.getElementById('permisos_readonly_list');
    const loadingDiv = document.getElementById('loading_permisos');
    const noPermisosDiv = document.getElementById('no_permisos');
    
    // Actualizar título
    modalTitle.innerHTML = `
        <i class="fas fa-shield-alt"></i>
        Permisos del Rol: <span style="color: white;">${nombreRol}</span>
    `;
    
    // Mostrar loading
    loadingDiv.style.display = 'block';
    noPermisosDiv.style.display = 'none';
    permisosList.innerHTML = '';
    permisosList.style.display = 'none';
    
    // Abrir modal
    modal.show();
    
    console.log('Cargando permisos del rol:', idRol, nombreRol);
    
    // Cargar permisos
    fetch(`get_permisos_rol.php?id_rol=${idRol}`)
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Datos recibidos:', data);
            loadingDiv.style.display = 'none';
            
            // Verificar si la respuesta es exitosa
            if (!data.success) {
                throw new Error(data.error || 'Error desconocido');
            }
            
            // Verificar si hay permisos asignados
            if (data.permisos_asignados && data.permisos_asignados.length > 0) {
                // Filtrar solo los permisos asignados
                const permisosAsignados = data.permisos.filter(p => 
                    data.permisos_asignados.includes(p.id_permiso.toString())
                );
                
                console.log('Permisos asignados filtrados:', permisosAsignados.length);
                
                if (permisosAsignados.length === 0) {
                    noPermisosDiv.style.display = 'block';
                    return;
                }
                
                permisosList.style.display = 'grid';
                
                permisosAsignados.forEach(permiso => {
                    const div = document.createElement('div');
                    div.className = 'permission-display-item';
                    div.innerHTML = `
                        <div class="permission-icon">
                            <i class="fas fa-check"></i>
                        </div>
                        <div class="permission-info">
                            <div class="permission-name">${permiso.nombre_permiso}</div>
                            <div class="permission-desc">${permiso.descripcion || 'Sin descripción'}</div>
                        </div>
                    `;
                    permisosList.appendChild(div);
                });
            } else {
                console.log('No hay permisos asignados');
                noPermisosDiv.style.display = 'block';
            }
        })
        .catch(error => {
            console.error('Error completo:', error);
            loadingDiv.style.display = 'none';
            permisosList.style.display = 'block';
            permisosList.innerHTML = `
                <div style="text-align: center; padding: 2rem; color: #ef4444; grid-column: 1/-1;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 2rem;"></i>
                    <p style="margin-top: 1rem; font-weight: 600;">Error al cargar los permisos</p>
                    <p style="font-size: 0.9rem; color: #64748b; margin-top: 0.5rem;">${error.message}</p>
                    <p style="font-size: 0.85rem; color: #94a3b8; margin-top: 0.5rem;">Verifica que el archivo get_permisos_rol.php exista en el módulo de usuarios</p>
                </div>
            `;
        });
}

// Script para gestionar permisos por ROL
document.addEventListener('DOMContentLoaded', function() {
    const rolSelect = document.getElementById('rol_seleccionado');
    const permisosContainer = document.getElementById('permisos_container');
    const permisosList = document.getElementById('permisos_list');
    const guardarBtn = document.getElementById('guardar_permisos_rol');
    const rolIdHidden = document.getElementById('rol_id_hidden');

    // Cargar permisos cuando se selecciona un rol
    if (rolSelect) {
        rolSelect.addEventListener('change', function() {
            const idRol = this.value;
            
            if (!idRol) {
                permisosContainer.style.display = 'none';
                guardarBtn.style.display = 'none';
                return;
            }

            rolIdHidden.value = idRol;
            
            fetch(`get_permisos_rol.php?id_rol=${idRol}`)
                .then(response => response.json())
                .then(data => {
                    permisosList.innerHTML = '';
                    
                    data.permisos.forEach(permiso => {
                        const checked = data.permisos_asignados.includes(permiso.id_permiso.toString());
                        
                        const div = document.createElement('div');
                        div.className = 'permission-item';
                        div.innerHTML = `
                            <div class="form-check">
                                <input class="form-check-input permiso-check" 
                                       type="checkbox" 
                                       name="permisos[]" 
                                       value="${permiso.id_permiso}" 
                                       id="perm_${permiso.id_permiso}"
                                       ${checked ? 'checked' : ''}>
                                <label class="form-check-label" for="perm_${permiso.id_permiso}">
                                    <strong>${permiso.nombre_permiso}</strong>
                                    <br>
                                    <small class="text-muted">${permiso.descripcion}</small>
                                </label>
                            </div>
                        `;
                        permisosList.appendChild(div);
                    });

                    permisosContainer.style.display = 'block';
                    guardarBtn.style.display = 'inline-block';
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los permisos');
                });
        });
    }

    // Botones de selección masiva
    document.getElementById('seleccionar_todos')?.addEventListener('click', () => {
        document.querySelectorAll('.permiso-check').forEach(cb => cb.checked = true);
    });

    document.getElementById('deseleccionar_todos')?.addEventListener('click', () => {
        document.querySelectorAll('.permiso-check').forEach(cb => cb.checked = false);
    });

    document.getElementById('seleccionar_todos_usuario')?.addEventListener('click', () => {
        document.querySelectorAll('.permiso-usuario-check').forEach(cb => cb.checked = true);
    });

    document.getElementById('deseleccionar_todos_usuario')?.addEventListener('click', () => {
        document.querySelectorAll('.permiso-usuario-check').forEach(cb => cb.checked = false);
    });

    // Guardar permisos del rol
    guardarBtn?.addEventListener('click', function() {
        const formData = new FormData(document.getElementById('formPermisos'));
        
        fetch('guardar_permisos.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Permisos actualizados correctamente');
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al guardar los permisos');
        });
    });

    // Cargar permisos del rol en usuario
    document.getElementById('cargar_permisos_rol')?.addEventListener('click', function() {
        const rolId = document.getElementById('id_rol').value;
        
        if (!rolId) {
            alert('Primero selecciona un rol');
            return;
        }

        fetch(`get_permisos_rol.php?id_rol=${rolId}`)
            .then(response => response.json())
            .then(data => {
                document.querySelectorAll('.permiso-usuario-check').forEach(cb => cb.checked = false);
                
                data.permisos_asignados.forEach(idPermiso => {
                    const checkbox = document.getElementById('perm_user_' + idPermiso);
                    if (checkbox) checkbox.checked = true;
                });
                
                alert('Permisos del rol cargados');
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al cargar permisos');
            });
    });
});
</script>

<?php 
require_once __DIR__ . '/../../includes/footer.php'; 
?>