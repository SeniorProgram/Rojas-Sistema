<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

if (!isset($_SESSION['id_usuario']) || !tienePermiso('reportes_ver_inventario')) { exit; }

$dias = isset($_GET['dias']) ? max(1, intval($_GET['dias'])) : 30;

$has_fecha = $conexion->query("SHOW COLUMNS FROM productos LIKE 'fecha_vencimiento'");
$items = [];
if ($has_fecha && $has_fecha->num_rows > 0) {
    $res = $conexion->query("SELECT sku, nombre, numero_serie_lote, fecha_vencimiento, precio_venta, stock_actual FROM productos WHERE activo=1 AND deleted_at IS NULL AND fecha_vencimiento IS NOT NULL ORDER BY fecha_vencimiento ASC");
    while($p = $res->fetch_assoc()){
        $fexp = DateTime::createFromFormat('Y-m-d', $p['fecha_vencimiento']);
        if ($fexp) {
            $hoy = new DateTime('today');
            $diff = (int)$hoy->diff($fexp)->format('%r%a');
            if ($diff >= 0 && $diff <= $dias) {
                $items[] = [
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
    $res = $conexion->query("SELECT sku, nombre, numero_serie_lote, precio_venta, stock_actual FROM productos WHERE activo=1 AND deleted_at IS NULL ORDER BY nombre ASC");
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
                    $items[] = [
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

$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);

$html = '<h1>Productos Próximos a Vencer</h1>';
$html .= '<p>Próximos ' . $dias . ' días</p>';
$html .= '<table border="1" cellpadding="5" cellspacing="0" width="100%">';
$html .= '<thead><tr><th>SKU</th><th>Producto</th><th>Lote/Serie</th><th>Fecha Vencimiento</th><th>Días restantes</th><th>Stock</th><th>Precio Venta</th></tr></thead><tbody>';
if (!empty($items)) {
    foreach($items as $it){
        $html .= '<tr>';
        $html .= '<td>'.htmlspecialchars($it['sku']).'</td>';
        $html .= '<td>'.htmlspecialchars($it['nombre']).'</td>';
        $html .= '<td>'.htmlspecialchars($it['lote']).'</td>';
        $html .= '<td>'.htmlspecialchars($it['exp']).'</td>';
        $html .= '<td class="num">'.number_format($it['dias']).'</td>';
        $html .= '<td class="num">'.number_format($it['stock'],2).'</td>';
        $html .= '<td class="num">'.getMoneda().number_format($it['venta'],2).'</td>';
        $html .= '</tr>';
    }
} else {
    $html .= '<tr><td colspan="7">No se detectaron productos próximos a vencer en el período.</td></tr>';
}
$html .= '</tbody></table>';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream('reporte_vencimientos_'.date('Y-m-d').'.pdf', ['Attachment'=>true]);
