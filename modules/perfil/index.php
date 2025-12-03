<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';
if (!isset($_SESSION['id_usuario'])) { redirigir('/mi_sistema/modules/auth/login.php'); }
if (!isset($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'guardar') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        header('Location: index.php?error=CSRF');
        exit;
    }
    $moneda = isset($_POST['moneda']) ? trim($_POST['moneda']) : 'S/';
    $stmtU = $conexion->prepare("UPDATE usuarios SET moneda=? WHERE id_usuario=?");
    $stmtU->bind_param("si", $moneda, $_SESSION['id_usuario']);
    if ($stmtU->execute()) {
        header('Location: index.php?success=1');
        exit;
    } else {
        header('Location: index.php?error=No%20se%20pudo%20guardar');
        exit;
    }
}

$stmt = $conexion->prepare("SELECT nombre_completo, username, moneda FROM usuarios WHERE id_usuario = ?");
$stmt->bind_param("i", $_SESSION['id_usuario']);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--color-primary:#e60023;--color-accent:#ff3b3b;--color-primary-dark:#990014;--color-accent-dark:#ff1f1f}
body{font-family:'Inter',sans-serif!important;background:#f8fafc}
.page-header{background:linear-gradient(135deg,var(--color-primary) 0%,var(--color-primary-dark) 100%);color:#fff;padding:2rem;margin:-1.5rem -1.5rem 2rem -1.5rem;border-radius:0 0 24px 24px;box-shadow:0 8px 24px rgba(44,62,80,.15);position:relative;overflow:hidden}
.page-header::before{content:'';position:absolute;top:0;left:0;right:0;bottom:0;background-image:linear-gradient(30deg,transparent 0%,transparent 49%,rgba(255,59,59,.08) 49%,rgba(255,59,59,.08) 51%,transparent 51%,transparent 100%);background-size:60px 60px}
.page-header::after{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--color-accent)}
.page-header .container-fluid{position:relative;z-index:2}
.page-title{font-size:2rem;font-weight:800;margin:0;display:flex;align-items:center;gap:1rem}
.page-title i{color:#fff}
.page-subtitle{color:rgba(236,240,241,.9);margin:.5rem 0 0 0}

.profile-card{background:#fff;border-radius:20px;box-shadow:0 4px 16px rgba(44,62,80,.08);overflow:hidden}
.profile-header{display:flex;align-items:center;gap:1rem;padding:1.5rem;border-bottom:1px solid #e2e8f0;background:#fafafa}
.avatar{width:70px;height:70px;border-radius:50%;background:var(--color-accent);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:1.8rem;box-shadow:0 4px 12px rgba(255,59,59,.3)}
.profile-name{font-size:1.4rem;font-weight:800;color:var(--color-primary);margin:0}
.profile-username{color:#64748b;font-weight:600}

.profile-grid{display:grid;grid-template-columns:1.1fr .9fr;gap:1.25rem;padding:1.5rem}
@media(max-width:992px){.profile-grid{grid-template-columns:1fr}}

.card-section{background:#fff;border:1px solid #eef2f7;border-radius:16px;padding:1.25rem}
.section-title{font-weight:700;color:var(--color-primary);margin:0 0 1rem 0;padding-bottom:.5rem;border-bottom:2px solid var(--color-accent);font-size:1rem}

.form-label{font-weight:600;color:var(--color-primary);margin-bottom:.5rem;font-size:.9rem}
.form-control,.form-select{border:2px solid #e2e8f0;border-radius:10px;padding:.75rem 1rem;transition:all .3s}
.form-control:focus,.form-select:focus{border-color:var(--color-accent);box-shadow:0 0 0 4px rgba(255,59,59,.15)}

.btn-primary-custom{background:linear-gradient(135deg,var(--color-accent) 0%,var(--color-accent-dark) 100%);color:#fff;padding:.75rem 1.5rem;border-radius:12px;font-weight:700;border:none;box-shadow:0 4px 12px rgba(255,59,59,.3);transition:all .3s}
.btn-primary-custom:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(255,59,59,.4);color:#fff}

.stat-list{display:grid;grid-template-columns:repeat(2,minmax(140px,1fr));gap:.75rem}
.stat-item{background:#f8fafc;border-radius:12px;padding:1rem;border-left:4px solid var(--color-accent)}
.stat-label{color:#64748b;font-weight:600;font-size:.8rem}
.stat-value{color:var(--color-primary);font-weight:800}
</style>

<div class="container-fluid" style="padding:1.5rem">
  <div class="page-header">
    <div class="container-fluid">
      <h1 class="page-title"><i class="fas fa-user-circle"></i>Mi Perfil</h1>
      <p class="page-subtitle">Gestiona tu información y preferencias</p>
    </div>
  </div>

  <?php if(isset($_GET['success'])):?>
    <div class="alert alert-success alert-dismissible fade show">
      <i class="fas fa-check-circle me-2"></i> Cambios guardados correctamente
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif;?>
  <?php if(isset($_GET['error'])):?>
    <div class="alert alert-danger alert-dismissible fade show">
      <i class="fas fa-exclamation-circle me-2"></i> <?php echo htmlspecialchars($_GET['error']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif;?>

  <div class="profile-card">
    <div class="profile-header">
      <div class="avatar"><?php echo strtoupper(substr($usuario['nombre_completo'] ?? 'U',0,1)); ?></div>
      <div>
        <h3 class="profile-name"><?php echo htmlspecialchars($usuario['nombre_completo']); ?></h3>
        <div class="profile-username">@<?php echo htmlspecialchars($usuario['username']); ?></div>
      </div>
    </div>
    <div class="profile-grid">
      <div class="card-section">
        <h6 class="section-title"><i class="fas fa-sliders-h me-2"></i>Preferencias</h6>
        <form action="index.php" method="POST">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <input type="hidden" name="action" value="guardar">
          <div class="mb-3">
            <label for="moneda" class="form-label">Moneda Preferida</label>
            <select name="moneda" id="moneda" class="form-select">
              <option value="$" <?php echo ($usuario['moneda'] == '$') ? 'selected' : ''; ?>>Dólar ($)</option>
              <option value="€" <?php echo ($usuario['moneda'] == '€') ? 'selected' : ''; ?>>Euro (€)</option>
              <option value="S/" <?php echo ($usuario['moneda'] == 'S/') ? 'selected' : ''; ?>>Soles (S/)</option>
            </select>
          </div>
          <button type="submit" class="btn-primary-custom"><i class="fas fa-save me-2"></i>Guardar</button>
        </form>
      </div>
      <div class="card-section">
        <h6 class="section-title"><i class="fas fa-info-circle me-2"></i>Resumen</h6>
        <div class="stat-list">
          <div class="stat-item"><div class="stat-label">Usuario</div><div class="stat-value"><?php echo htmlspecialchars($usuario['username']); ?></div></div>
          <div class="stat-item"><div class="stat-label">Tienda</div><div class="stat-value"><?php echo getConfig('nombre_tienda') ?? 'Rojas Distribuciones'; ?></div></div>
          <div class="stat-item"><div class="stat-label">Moneda</div><div class="stat-value"><?php echo htmlspecialchars($usuario['moneda']); ?></div></div>
          <div class="stat-item"><div class="stat-label">Año</div><div class="stat-value"><?php echo date('Y'); ?></div></div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
