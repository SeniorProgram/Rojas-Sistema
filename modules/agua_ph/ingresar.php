<?php
require_once __DIR__ . '/../../config/database.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'error'=>'Metodo no permitido']); exit; }
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) { $data = $_POST; }
$piso = intval($data['piso'] ?? 0);
$ph = isset($data['ph']) ? floatval($data['ph']) : null;
$fecha = isset($data['fecha']) ? $data['fecha'] : null;
if ($piso<1 || $piso>4 || $ph===null) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'Datos invalidos']); exit; }
if ($ph<0 || $ph>14) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'pH fuera de rango']); exit; }
$floors = [1=>'Piso 1 – Facturación',2=>'Piso 2 – Gerencia',3=>'Piso 3 – Fiscalización',4=>'Piso 4 – Contabilidad'];
$conexion->query("CREATE TABLE IF NOT EXISTS ph_mediciones (id INT AUTO_INCREMENT PRIMARY KEY, piso INT NOT NULL, nombre_piso VARCHAR(80) NOT NULL, ph DECIMAL(4,2) NOT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP)");
if ($fecha) {
    $stmt = $conexion->prepare("INSERT INTO ph_mediciones (piso, nombre_piso, ph, fecha) VALUES (?,?,?,?)");
    $stmt->bind_param("isds", $piso, $floors[$piso], $ph, $fecha);
} else {
    $stmt = $conexion->prepare("INSERT INTO ph_mediciones (piso, nombre_piso, ph) VALUES (?,?,?)");
    $stmt->bind_param("isd", $piso, $floors[$piso], $ph);
}
if (!$stmt || !$stmt->execute()) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'No se pudo insertar']); exit; }
echo json_encode(['ok'=>true]);
