<?php
require_once __DIR__ . '/../../../config/database.php';
if (!isset($_SESSION['id_usuario'])) { redirigir('/mi_sistema/modules/auth/login.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'orden_compra_rapida') {
    try {
        $id_producto = intval($_POST['id_producto'] ?? 0);
        $cantidad = floatval($_POST['cantidad'] ?? 0);
        $id_usuario = intval($_SESSION['id_usuario'] ?? 1);
        if ($id_producto <= 0 || $cantidad <= 0) { throw new Exception('Datos inválidos'); }

        $pstmt = $conexion->prepare("SELECT precio_compra, id_proveedor FROM productos WHERE id_producto=?");
        $pstmt->bind_param("i", $id_producto);
        $pstmt->execute();
        $prod = $pstmt->get_result()->fetch_assoc();
        if (!$prod) { throw new Exception('Producto no encontrado'); }
        $precio = floatval($prod['precio_compra'] ?? 0);
        $id_proveedor = isset($prod['id_proveedor']) ? intval($prod['id_proveedor']) : null;
        $total = $precio * $cantidad;

        $conexion->begin_transaction();
        $sqlc = "INSERT INTO compras (id_proveedor, fecha_compra, total_compra, estado, id_usuario) VALUES (?, NOW(), ?, 'solicitada', ?)";
        $stmtc = $conexion->prepare($sqlc);
        $stmtc->bind_param("idi", $id_proveedor, $total, $id_usuario);
        if (!$stmtc->execute()) { throw new Exception('No se pudo crear la orden'); }
        $id_compra = $conexion->insert_id;

        $sqld = "INSERT INTO detalle_compras (id_compra, id_producto, cantidad, costo_unitario) VALUES (?, ?, ?, ?)";
        $stmtd = $conexion->prepare($sqld);
        $stmtd->bind_param("iiid", $id_compra, $id_producto, $cantidad, $precio);
        if (!$stmtd->execute()) { throw new Exception('No se pudo agregar detalle'); }

        $conexion->commit();
        header('Location: index.php?success=1');
        exit;
    } catch (Exception $e) {
        if (isset($conexion)) { $conexion->rollback(); }
        header('Location: index.php?error=' . urlencode($e->getMessage()));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'orden_compra_seleccion') {
    try {
        $id_usuario = intval($_SESSION['id_usuario'] ?? 1);
        $cantidades = isset($_POST['cantidades']) && is_array($_POST['cantidades']) ? $_POST['cantidades'] : [];
        $items = isset($_POST['items']) && is_array($_POST['items']) ? array_keys($_POST['items']) : [];
        $seleccion = [];
        foreach ($items as $idp) {
            $idp = intval($idp);
            $q = isset($cantidades[$idp]) ? floatval($cantidades[$idp]) : 0;
            if ($idp > 0 && $q > 0) { $seleccion[$idp] = $q; }
        }
        if (empty($seleccion)) { throw new Exception('Sin selección válida'); }

        $grupos = [];
        foreach ($seleccion as $idp => $q) {
            $ps = $conexion->prepare("SELECT id_proveedor, precio_compra FROM productos WHERE id_producto=?");
            $ps->bind_param("i", $idp);
            $ps->execute();
            $row = $ps->get_result()->fetch_assoc();
            if (!$row) { throw new Exception('Producto inválido'); }
            $prov = intval($row['id_proveedor'] ?? 0);
            if ($prov <= 0) { throw new Exception('Producto sin proveedor'); }
            $precio = floatval($row['precio_compra'] ?? 0);
            if (!isset($grupos[$prov])) { $grupos[$prov] = []; }
            $grupos[$prov][] = ['id_producto' => $idp, 'cantidad' => $q, 'precio' => $precio];
        }

        $conexion->begin_transaction();
        foreach ($grupos as $prov => $detalles) {
            $total = 0.0;
            foreach ($detalles as $d) { $total += $d['cantidad'] * $d['precio']; }
            $sqlc = "INSERT INTO compras (id_proveedor, fecha_compra, total_compra, estado, id_usuario) VALUES (?, NOW(), ?, 'solicitada', ?)";
            $stmtc = $conexion->prepare($sqlc);
            $stmtc->bind_param("idi", $prov, $total, $id_usuario);
            if (!$stmtc->execute()) { throw new Exception('No se pudo crear la orden'); }
            $id_compra = $conexion->insert_id;
            $sqld = "INSERT INTO detalle_compras (id_compra, id_producto, cantidad, costo_unitario) VALUES (?, ?, ?, ?)";
            $stmtd = $conexion->prepare($sqld);
            foreach ($detalles as $d) {
                $idp = $d['id_producto'];
                $q = $d['cantidad'];
                $precio = $d['precio'];
                $stmtd->bind_param("iiid", $id_compra, $idp, $q, $precio);
                if (!$stmtd->execute()) { throw new Exception('No se pudo agregar detalle'); }
            }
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

$sql = "SELECT p.id_producto, p.sku, p.nombre, p.stock_actual, p.stock_minimo, p.precio_compra, pr.nombre_proveedor
         FROM productos p
         LEFT JOIN proveedores pr ON p.id_proveedor = pr.id_proveedor
         WHERE p.activo=1 AND (p.stock_actual <= p.stock_minimo)
         ORDER BY p.stock_actual ASC";
$bajos = $conexion->query($sql);
$total_bajos = $bajos ? $bajos->num_rows : 0;

$dias = isset($_GET['dias']) ? max(1, intval($_GET['dias'])) : 30;
$has_deleted_col = $conexion->query("SHOW COLUMNS FROM productos LIKE 'deleted_at'");
$where_activos = ($has_deleted_col && $has_deleted_col->num_rows>0) ? "activo=1 AND deleted_at IS NULL" : "activo=1";
$has_fecha = $conexion->query("SHOW COLUMNS FROM productos LIKE 'fecha_vencimiento'");
$exp_items = [];
if ($has_fecha && $has_fecha->num_rows > 0) {
    $stmt = $conexion->prepare("SELECT sku, nombre, numero_serie_lote, fecha_vencimiento, stock_actual, precio_venta FROM productos WHERE $where_activos AND fecha_vencimiento IS NOT NULL AND fecha_vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY) ORDER BY fecha_vencimiento ASC");
    $stmt->bind_param("i", $dias);
    $stmt->execute();
    $res = $stmt->get_result();
    while($p = $res->fetch_assoc()){
        $fexp = DateTime::createFromFormat('Y-m-d', $p['fecha_vencimiento']);
        if ($fexp) {
            $hoy = new DateTime('today');
            $diff = (int)$hoy->diff($fexp)->format('%r%a');
            if ($diff >= 0) {
                $exp_items[] = [
                    'sku' => $p['sku'],
                    'nombre' => $p['nombre'],
                    'lote' => trim($p['numero_serie_lote'] ?? ''),
                    'exp' => $fexp->format('Y-m-d'),
                    'dias' => $diff,
                    'stock' => $p['stock_actual'],
                    'venta' => $p['precio_venta'],
                ];
            }
        }
    }
} else {
    $res = $conexion->query("SELECT sku, nombre, numero_serie_lote, precio_venta, stock_actual FROM productos WHERE $where_activos ORDER BY nombre ASC");
    if ($res) {
        while($p = $res->fetch_assoc()){
            $txt = trim($p['numero_serie_lote'] ?? '');
            $exp = null;
            if ($txt !== '') {
                if (preg_match('/\\b(\\d{4}-\\d{2}-\\d{2})\\b/', $txt, $m)) { $exp = $m[1]; }
                elseif (preg_match('/\\b(\\d{2}\\/\\d{2}\\/\\d{4})\\b/', $txt, $m)) { $d = DateTime::createFromFormat('d/m/Y', $m[1]); $exp = $d ? $d->format('Y-m-d') : null; }
                elseif (preg_match('/\\b(\\d{2}-\\d{2}-\\d{4})\\b/', $txt, $m)) { $d = DateTime::createFromFormat('d-m-Y', $m[1]); $exp = $d ? $d->format('Y-m-d') : null; }
            }
            if ($exp) {
                $hoy = new DateTime('today');
                $fexp = DateTime::createFromFormat('Y-m-d', $exp);
                if ($fexp) {
                    $diff = (int)$hoy->diff($fexp)->format('%r%a');
                    if ($diff >= 0 && $diff <= $dias) {
                        $exp_items[] = [
                            'sku' => $p['sku'],
                            'nombre' => $p['nombre'],
                            'lote' => $txt,
                            'exp' => $fexp->format('Y-m-d'),
                            'dias' => $diff,
                            'stock' => $p['stock_actual'],
                            'venta' => $p['precio_venta'],
                        ];
                    }
                }
            }
        }
    }
}
$total_exp = count($exp_items);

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
.stat-card.warning{--stat-color:#f59e0b}
.stat-icon{width:55px;height:55px;background:var(--stat-color);border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.5rem;margin-bottom:1rem}
.stat-number{font-size:2rem;font-weight:800;color:var(--stat-color)}
.stat-label{color:#64748b;font-weight:600;margin-top:.5rem;font-size:.85rem}
.table-card{background:#fff;border-radius:20px;box-shadow:0 4px 16px rgba(44,62,80,.08);overflow:hidden}
.table-custom thead{background:linear-gradient(135deg,var(--color-primary) 0%,var(--color-primary-dark) 100%);color:#fff}
.table-custom thead th{padding:1.25rem 1rem;font-weight:700;font-size:.85rem;text-transform:uppercase;border:none}
.table-custom tbody tr{transition:all .3s;border-bottom:1px solid #e2e8f0}
.table-custom tbody tr:hover{background:#f8fafc}
.table-custom tbody td{padding:1rem;vertical-align:middle;font-size:.9rem}
.badge-low{background:linear-gradient(135deg,#e74c3c 0%,#c0392b 100%);color:#fff;padding:.5rem 1rem;border-radius:20px;font-weight:600;font-size:.85rem}
.form-label{font-weight:600;color:var(--color-primary);margin-bottom:.5rem;font-size:.9rem}
.form-control{border:2px solid #e2e8f0;border-radius:10px;padding:.75rem 1rem}
.btn-primary-custom{background:linear-gradient(135deg,var(--color-accent) 0%,var(--color-accent-dark) 100%);color:#fff;padding:.5rem 1rem;border-radius:10px;font-weight:600;border:none}
</style>

<div class="container-fluid" style="padding:1.5rem">
  <div class="page-header">
    <div class="container-fluid">
      <h1 class="page-title"><i class="fas fa-bell"></i>Alertas</h1>
      <p class="page-subtitle">Productos con bajo stock y próximos a vencer</p>
    </div>
  </div>

  <?php if(isset($_GET['success'])):?>
  <div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i> Orden de compra creada correctamente
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif;?>
  <?php if(isset($_GET['error'])):?>
  <div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i> <?=htmlspecialchars($_GET['error'])?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif;?>

  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
      <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-number"><?=number_format($total_bajos)?></div>
        <div class="stat-label">Productos con bajo stock</div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-hourglass-end"></i></div>
        <div class="stat-number"><?=number_format($total_exp)?></div>
        <div class="stat-label">Próximos a vencer</div>
      </div>
    </div>
  </div>

  <div class="d-flex justify-content-end mb-2">
    <button class="btn btn-primary" onclick="generarSeleccion()"><i class="fas fa-file-invoice"></i> Generar orden(es) por selección</button>
  </div>
  <div class="table-card">
    <form id="formSeleccion" method="POST" action="index.php">
      <input type="hidden" name="action" value="orden_compra_seleccion" />
      <table class="table table-custom">
        <thead><tr><th></th><th>SKU</th><th>Producto</th><th>Proveedor</th><th>Stock</th><th>Mínimo</th><th>Sugerida</th><th>Costo</th><th class="text-center">Acciones</th></tr></thead>
        <tbody>
        <?php if($bajos && $bajos->num_rows>0): while($p=$bajos->fetch_assoc()): $sug=max(1, (int)($p['stock_minimo'] - $p['stock_actual']));?>
        <tr class="table-danger">
          <td><input type="checkbox" name="items[<?= (int)$p['id_producto'] ?>]" /></td>
          <td><?=htmlspecialchars($p['sku'])?></td>
          <td><?=htmlspecialchars($p['nombre'])?></td>
          <td><?=htmlspecialchars($p['nombre_proveedor'] ?? '—')?></td>
          <td><strong><?=number_format($p['stock_actual'],2)?></strong></td>
          <td><?=number_format($p['stock_minimo'],2)?></td>
          <td style="max-width:120px"><input type="number" step="1" min="1" class="form-control" name="cantidades[<?= (int)$p['id_producto'] ?>]" value="<?= (int)$sug ?>" /></td>
          <td><?= getMoneda() ?> <?=number_format((float)$p['precio_compra'],2)?></td>
          <td class="text-center">
            <button type="button" class="btn-primary-custom" onclick="ordenRapida(<?= (int)$p['id_producto'] ?>, '<?= htmlspecialchars($p['nombre'], ENT_QUOTES) ?>', <?= (int)$sug ?>)"><i class="fas fa-truck me-1"></i> Orden rápida</button>
          </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="7" class="text-center">No hay productos con bajo stock.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </form>
  </div>
</div>

<div class="card shadow-sm my-4">
  <div class="card-body">
    <form method="GET" action="index.php" class="row g-3 align-items-end">
      <div class="col-md-3">
        <label class="form-label">Días a revisar</label>
        <input type="number" name="dias" class="form-control" min="1" value="<?= (int)$dias ?>">
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-primary w-100">Aplicar</button>
      </div>
    </form>
  </div>
  </div>

<div class="table-card">
  <table class="table table-custom">
    <thead>
      <tr>
        <th>SKU</th>
        <th>Producto</th>
        <th>Lote/Serie</th>
        <th>Fecha Vencimiento</th>
        <th>Días</th>
        <th>Stock</th>
        <th>Precio Venta</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($exp_items)): foreach($exp_items as $it): ?>
        <tr class="<?= ($it['dias'] <= 7 ? 'table-warning' : '') ?>">
          <td><?= htmlspecialchars($it['sku']) ?></td>
          <td><?= htmlspecialchars($it['nombre']) ?></td>
          <td><?= htmlspecialchars($it['lote']) ?></td>
          <td><?= htmlspecialchars($it['exp']) ?></td>
          <td class="text-end"><?= number_format($it['dias']) ?></td>
          <td class="text-end"><?= number_format($it['stock'], 2) ?></td>
          <td class="text-end"><?= getMoneda() ?> <?= number_format((float)$it['venta'], 2) ?></td>
        </tr>
      <?php endforeach; else: ?>
        <tr><td colspan="7" class="text-center">No hay productos próximos a vencer para el período seleccionado.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
function ordenRapida(idProducto, nombre, sugerida){
  const html = `<div class="mb-2"><label class="form-label">Producto</label><input class="form-control" value="${nombre}" disabled></div>
               <div class="mb-2"><label class="form-label">Cantidad</label><input id="qty" type="number" min="1" class="form-control" value="${sugerida}"></div>`;
  Swal.fire({ title:'Generar Orden de Compra', html, confirmButtonText:'Crear', showCancelButton:true }).then(res=>{
    if(!res.isConfirmed) return;
    const q = Number(document.getElementById('qty').value);
    if(!q || q<=0){ Swal.fire('Cantidad inválida','','warning'); return; }
    const fd = new FormData();
    fd.append('action','orden_compra_rapida');
    fd.append('id_producto', idProducto);
    fd.append('cantidad', q);
    fetch('index.php', { method:'POST', body: fd }).then(r=>{ if(r.redirected){ window.location = r.url; } else { Swal.fire('No se pudo crear','','error'); } });
  });
}

function generarSeleccion(){
  const form = document.getElementById('formSeleccion');
  const checks = form.querySelectorAll('input[type="checkbox"][name^="items"]:checked');
  if(checks.length===0){ Swal.fire('Selecciona al menos un producto','','info'); return; }
  Swal.fire({ title:'Generar orden(es) de compra', text:'Se crearán órdenes por proveedor según la selección', showCancelButton:true, confirmButtonText:'Crear' }).then(res=>{
    if(!res.isConfirmed) return;
    const fd = new FormData(form);
    fetch('index.php', { method:'POST', body: fd }).then(r=>{ if(r.redirected){ window.location = r.url; } else { Swal.fire('No se pudo crear','','error'); } });
  });
}
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
