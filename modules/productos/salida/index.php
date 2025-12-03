<?php
require_once __DIR__ . '/../../../config/database.php';
if (!isset($_SESSION['id_usuario'])) { redirigir('/mi_sistema/modules/auth/login.php'); }

// Registrar salida
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'registrar_salida') {
    try {
        $id_usuario = isset($_SESSION['id_usuario']) ? intval($_SESSION['id_usuario']) : 1;
        $motivo = isset($_POST['motivo']) ? trim($_POST['motivo']) : 'otros';
        $observaciones = isset($_POST['observaciones']) ? trim($_POST['observaciones']) : null;
        $items = isset($_POST['items']) ? json_decode($_POST['items'], true) : [];
        if (json_last_error() !== JSON_ERROR_NONE) { throw new Exception('Error al leer ítems: ' . json_last_error_msg()); }
        if (!is_array($items) || empty($items)) { throw new Exception('Debe agregar al menos un producto'); }

        $conexion->begin_transaction();
        foreach ($items as $it) {
            $id_producto = intval($it['id_producto'] ?? 0);
            $cantidad = floatval($it['cantidad'] ?? 0);
            if ($id_producto <= 0 || $cantidad <= 0) { throw new Exception('Ítem inválido'); }

            $stmt = $conexion->prepare("SELECT stock_actual FROM productos WHERE id_producto=?");
            $stmt->bind_param("i", $id_producto);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res->num_rows === 0) { throw new Exception('Producto no encontrado'); }
            $row = $res->fetch_assoc();
            $stock_anterior = floatval($row['stock_actual']);
            if ($cantidad > $stock_anterior) { throw new Exception('Stock insuficiente para una salida'); }
            $cantidad = (int)floor($cantidad);
            $stock_anterior = (int)floor($stock_anterior);
            $stock_nuevo = $stock_anterior - $cantidad;

            $upd = $conexion->prepare("UPDATE productos SET stock_actual = stock_actual - ?, updated_at = NOW() WHERE id_producto = ?");
            $upd->bind_param("ii", $cantidad, $id_producto);
            if (!$upd->execute()) { throw new Exception('Error actualizando stock: ' . $upd->error); }

            $tipo_db = (strtolower($motivo) === 'venta') ? 'venta' : 'ajuste_negativo';
            $mk = $conexion->prepare("INSERT INTO movimientos_inventario (id_producto, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, fecha, id_usuario, referencia_id) VALUES (?, ?, ?, ?, ?, NOW(), ?, NULL)");
            $mk->bind_param("isiiii", $id_producto, $tipo_db, $cantidad, $stock_anterior, $stock_nuevo, $id_usuario);
            if (!$mk->execute()) { throw new Exception('Error registrando salida: ' . $mk->error); }
        }
        $conexion->commit();
        header('Location: index.php?success=1');
        exit;
    } catch (Exception $e) {
        if (isset($conexion)) { $conexion->rollback(); }
        header('Location: index.php?error=' . urlencode($e->getMessage()));
        exit;
    }
}

// AJAX productos
if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_productos') {
    header('Content-Type: application/json');
    $sql = "SELECT id_producto, sku, nombre, stock_actual, precio_venta FROM productos WHERE activo=1 AND deleted_at IS NULL ORDER BY nombre";
    $result = $conexion->query($sql);
    $productos = [];
    while($row = $result->fetch_assoc()) { $productos[] = $row; }
    echo json_encode($productos); exit;
}

// Datos para vista
$stats_hoy = $conexion->query("SELECT COUNT(*) as total, COALESCE(SUM(cantidad),0) as unidades FROM movimientos_inventario WHERE tipo_movimiento IN ('venta','ajuste_negativo') AND DATE(fecha)=CURDATE()")->fetch_assoc();
$salidas_res = $conexion->query("SELECT m.*, p.nombre as nombre_producto, p.sku, u.nombre_completo,
CASE WHEN m.tipo_movimiento='venta' THEN 'Venta' ELSE 'Ajuste Negativo' END AS motivo
FROM movimientos_inventario m 
INNER JOIN productos p ON m.id_producto=p.id_producto 
LEFT JOIN usuarios u ON m.id_usuario=u.id_usuario 
WHERE m.tipo_movimiento IN ('venta','ajuste_negativo') 
ORDER BY m.fecha DESC LIMIT 100");

require_once __DIR__ . '/../../../includes/header.php';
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

.stat-card{background:#fff;border-radius:16px;padding:1.5rem;box-shadow:0 4px 12px rgba(44,62,80,.08);border-top:3px solid var(--stat-color);transition:all .3s;height:100%}
.stat-card:hover{transform:translateY(-5px);box-shadow:0 8px 20px rgba(44,62,80,.15)}
.stat-card.primary{--stat-color:var(--color-primary)}
.stat-card.accent{--stat-color:var(--color-accent)}
.stat-icon{width:55px;height:55px;background:var(--stat-color);border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.5rem;margin-bottom:1rem}
.stat-number{font-size:2rem;font-weight:800;color:var(--stat-color)}
.stat-label{color:#64748b;font-weight:600;margin-top:.5rem;font-size:.85rem}

.toolbar{background:#fff;border-radius:16px;padding:1.5rem;margin-bottom:1.5rem;box-shadow:0 4px 12px rgba(44,62,80,.08)}
.btn-primary-custom{background:linear-gradient(135deg,var(--color-accent) 0%,var(--color-accent-dark) 100%);color:#fff;padding:.75rem 1.5rem;border-radius:12px;font-weight:600;border:none;box-shadow:0 4px 12px rgba(255,59,59,.3);transition:all .3s}
.btn-primary-custom:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(255,59,59,.4);color:#fff}

.table-card{background:#fff;border-radius:20px;box-shadow:0 4px 16px rgba(44,62,80,.08);overflow:hidden}
.table-custom thead{background:linear-gradient(135deg,var(--color-primary) 0%,var(--color-primary-dark) 100%);color:#fff}
.table-custom thead th{padding:1.25rem 1rem;font-weight:700;font-size:.85rem;text-transform:uppercase;border:none}
.table-custom tbody tr{transition:all .3s;border-bottom:1px solid #e2e8f0}
.table-custom tbody tr:hover{background:#f8fafc}
.table-custom tbody td{padding:1rem;vertical-align:middle;font-size:.9rem}

.carrito-item{background:#f8fafc;padding:1rem;border-radius:10px;margin-bottom:.5rem;display:flex;justify-content:space-between;align-items:center}
.btn-action{width:36px;height:36px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;border:none;cursor:pointer;transition:all .3s;margin:0 2px}
.btn-remove{background:#ef4444;color:#fff}
.btn-action:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,.2)}

.form-label{font-weight:600;color:var(--color-primary);margin-bottom:.5rem;font-size:.9rem}
.form-control,.form-select{border:2px solid #e2e8f0;border-radius:10px;padding:.75rem 1rem;transition:all .3s}
.form-control:focus,.form-select:focus{border-color:var(--color-accent);box-shadow:0 0 0 4px rgba(255,59,59,.15)}

#totalUnidades{font-size:1.5rem;font-weight:800;color:var(--color-accent)}
</style>

<div class="container-fluid" style="padding:1.5rem">
  <div class="page-header">
    <div class="container-fluid">
      <h1 class="page-title"><i class="fas fa-upload"></i>Salidas de Inventario</h1>
      <p class="page-subtitle">Registra salidas de productos por cualquier motivo</p>
    </div>
  </div>

  <?php if(isset($_GET['success'])):?>
  <div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i>✅ <strong>¡Salida registrada!</strong>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif;?>
  <?php if(isset($_GET['error'])):?>
  <div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><strong>Error:</strong> <?=htmlspecialchars($_GET['error'])?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif;?>

  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6"><div class="stat-card primary"><div class="stat-icon"><i class="fas fa-arrow-up"></i></div><div class="stat-number"><?=number_format($stats_hoy['total'] ?? 0)?></div><div class="stat-label">Salidas Hoy</div></div></div>
    <div class="col-xl-3 col-md-6"><div class="stat-card accent"><div class="stat-icon"><i class="fas fa-cubes"></i></div><div class="stat-number"><?=number_format($stats_hoy['unidades'] ?? 0)?></div><div class="stat-label">Unidades Hoy</div></div></div>
  </div>

  <div class="toolbar">
    <div class="row g-3 align-items-end">
      <div class="col-md-4">
        <label class="form-label">Producto</label>
        <select class="form-select" id="selProducto"></select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Cantidad</label>
        <input type="number" min="1" class="form-control" id="inpCantidad" placeholder="Unidades">
      </div>
      <div class="col-md-3">
        <label class="form-label">Motivo</label>
        <select class="form-select" id="selMotivo">
          <option value="venta">Venta</option>
          <option value="ajuste">Ajuste</option>
          <option value="merma">Merma/Daño</option>
          <option value="devolucion">Devolución a Proveedor</option>
          <option value="traslado">Traslado</option>
          <option value="otros">Otros</option>
        </select>
      </div>
      <div class="col-md-2">
        <button class="btn-primary-custom w-100" id="btnAgregar"><i class="fas fa-plus me-2"></i>Agregar</button>
      </div>
      <div class="col-12">
        <label class="form-label">Observaciones</label>
        <input type="text" class="form-control" id="inpObs" placeholder="Detalle opcional de la salida">
      </div>
    </div>
    <div class="mt-3" id="carrito"></div>
    <div class="d-flex justify-content-between align-items-center mt-2">
      <div><strong>Total unidades: </strong><span id="totalUnidades">0</span></div>
      <button class="btn-primary-custom" id="btnRegistrar"><i class="fas fa-save me-2"></i>Registrar Salida</button>
    </div>
  </div>

  <div class="table-card">
    <table class="table table-custom">
      <thead><tr><th>Fecha</th><th>Producto</th><th>SKU</th><th>Cantidad</th><th>Stock Anterior</th><th>Stock Nuevo</th><th>Motivo</th><th>Usuario</th></tr></thead>
      <tbody>
        <?php if($salidas_res && $salidas_res->num_rows>0): while($s=$salidas_res->fetch_assoc()):?>
          <tr>
            <td><?=htmlspecialchars($s['fecha'])?></td>
            <td><?=htmlspecialchars($s['nombre_producto'])?></td>
            <td><?=htmlspecialchars($s['sku'])?></td>
            <td><?=number_format($s['cantidad'],2)?></td>
            <td><?=number_format($s['stock_anterior'],2)?></td>
            <td><?=number_format($s['stock_nuevo'],2)?></td>
            <td><?=htmlspecialchars($s['motivo'])?></td>
            <td><?=htmlspecialchars($s['nombre_completo'] ?? '')?></td>
          </tr>
        <?php endwhile; else: ?>
          <tr><td colspan="8" class="text-center">No hay salidas registradas.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
let productos = [];
let carrito = [];

function renderCarrito(){
  const cont = document.getElementById('carrito');
  cont.innerHTML = '';
  let total = 0;
  carrito.forEach((item,idx)=>{
    total += Number(item.cantidad);
    const div = document.createElement('div');
    div.className = 'carrito-item';
    div.innerHTML = `<div><strong>${item.nombre}</strong><div class="text-muted">SKU: ${item.sku} • Stock: ${item.stock_actual}</div></div><div><span class="me-3">Cant: ${item.cantidad}</span><button class="btn-action btn-remove" onclick="quitar(${idx})"><i class="fas fa-trash"></i></button></div>`;
    cont.appendChild(div);
  });
  document.getElementById('totalUnidades').textContent = total;
}
function quitar(i){ carrito.splice(i,1); renderCarrito(); }

document.addEventListener('DOMContentLoaded', async ()=>{
  const res = await fetch('index.php?ajax=get_productos');
  productos = await res.json();
  const sel = document.getElementById('selProducto');
  productos.forEach(p=>{
    const opt = document.createElement('option');
    opt.value = p.id_producto; opt.textContent = `${p.nombre} (SKU: ${p.sku})`;
    sel.appendChild(opt);
  });

  document.getElementById('btnAgregar').addEventListener('click', ()=>{
    const idp = Number(document.getElementById('selProducto').value);
    const cant = Number(document.getElementById('inpCantidad').value);
    if(!idp || !cant || cant<=0){ alert('Seleccione producto y cantidad válida'); return; }
    const p = productos.find(x=>Number(x.id_producto)===idp);
    if(!p){ alert('Producto inválido'); return; }
    carrito.push({ id_producto:idp, cantidad:cant, nombre:p.nombre, sku:p.sku, stock_actual:p.stock_actual });
    renderCarrito();
    document.getElementById('inpCantidad').value='';
  });

  document.getElementById('btnRegistrar').addEventListener('click', async ()=>{
    if(carrito.length===0){ alert('Agregue productos al listado'); return; }
    const motivo = document.getElementById('selMotivo').value;
    const observaciones = document.getElementById('inpObs').value;
    const form = new FormData();
    form.append('action','registrar_salida');
    form.append('motivo',motivo);
    form.append('observaciones',observaciones);
    form.append('items', JSON.stringify(carrito));
    const r = await fetch('index.php', { method:'POST', body:form });
    if(r.redirected){ window.location = r.url; }
    else { const t = await r.text(); console.log(t); alert('No se pudo registrar'); }
  });
  const c=document.getElementById('inpCantidad');
  if(c){ const ph='Unidades'; c.placeholder=ph; c.addEventListener('focus',()=>{c.placeholder='';}); c.addEventListener('blur',()=>{ if(!c.value) c.placeholder=ph; }); }
});
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
