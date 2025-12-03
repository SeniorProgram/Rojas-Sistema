<?php
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

// Verificar que el usuario tenga permisos
if (!isset($_SESSION['id_usuario']) || !tienePermiso('usuarios_crear_editar')) {
    echo json_encode(['error' => 'No tienes permiso para realizar esta acción']);
    exit;
}

$id_usuario = isset($_GET['id_usuario']) ? intval($_GET['id_usuario']) : 0;

if ($id_usuario <= 0) {
    echo json_encode(['error' => 'ID de usuario inválido']);
    exit;
}

// Verificar que el usuario existe
$check_user = $conexion->query("SELECT id_usuario FROM usuarios WHERE id_usuario = $id_usuario");
if ($check_user->num_rows === 0) {
    echo json_encode(['error' => 'El usuario no existe']);
    exit;
}

// Verificar si la tabla usuario_permiso existe
$table_check = $conexion->query("SHOW TABLES LIKE 'usuario_permiso'");

$permisos_personalizados = [];

if ($table_check->num_rows > 0) {
    // Obtener los permisos personalizados del usuario
    $sql_permisos = "SELECT id_permiso FROM usuario_permiso WHERE id_usuario = ?";
    $stmt = $conexion->prepare($sql_permisos);
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $permisos_personalizados[] = $row['id_permiso'];
    }
}

echo json_encode([
    'permisos_personalizados' => $permisos_personalizados
]);
?>