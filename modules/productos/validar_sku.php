<?php
require_once __DIR__ . '/../../config/database.php';

$sku = $_GET['sku'];
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$sql = "SELECT id_producto FROM productos 
        WHERE sku = ? AND deleted_at IS NULL";

if ($id > 0) {
    $sql .= " AND id_producto != ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("si", $sku, $id);
} else {
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $sku);
}

$stmt->execute();
$result = $stmt->get_result();

echo json_encode([
    'existe' => $result->num_rows > 0
]);
?>