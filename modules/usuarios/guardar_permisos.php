<?php
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

// Verificar que el usuario tenga permisos
if (!isset($_SESSION['id_usuario']) || !tienePermiso('admin_gestionar_permisos')) {
    echo json_encode([
        'success' => false, 
        'message' => 'No tienes permiso para realizar esta acción'
    ]);
    exit;
}

$id_rol = isset($_POST['id_rol']) ? intval($_POST['id_rol']) : 0;
$permisos = isset($_POST['permisos']) ? $_POST['permisos'] : [];

if ($id_rol <= 0) {
    echo json_encode([
        'success' => false, 
        'message' => 'ID de rol inválido'
    ]);
    exit;
}

// Validar que el rol existe
$check_rol = $conexion->query("SELECT id_rol FROM roles WHERE id_rol = $id_rol");
if ($check_rol->num_rows === 0) {
    echo json_encode([
        'success' => false, 
        'message' => 'El rol no existe'
    ]);
    exit;
}

// Iniciar transacción
$conexion->begin_transaction();

try {
    // Eliminar todos los permisos actuales del rol
    $sql_delete = "DELETE FROM rol_permiso WHERE id_rol = ?";
    $stmt_delete = $conexion->prepare($sql_delete);
    $stmt_delete->bind_param("i", $id_rol);
    $stmt_delete->execute();

    // Insertar los nuevos permisos seleccionados
    if (!empty($permisos)) {
        $sql_insert = "INSERT INTO rol_permiso (id_rol, id_permiso) VALUES (?, ?)";
        $stmt_insert = $conexion->prepare($sql_insert);

        foreach ($permisos as $id_permiso) {
            $id_permiso = intval($id_permiso);
            
            // Validar que el permiso existe
            $check_permiso = $conexion->query("SELECT id_permiso FROM permisos WHERE id_permiso = $id_permiso");
            if ($check_permiso->num_rows > 0) {
                $stmt_insert->bind_param("ii", $id_rol, $id_permiso);
                $stmt_insert->execute();
            }
        }
        $stmt_insert->close();
    }

    // Confirmar la transacción
    $conexion->commit();

    echo json_encode([
        'success' => true, 
        'message' => 'Permisos actualizados correctamente'
    ]);

} catch (Exception $e) {
    // Revertir en caso de error
    $conexion->rollback();
    
    echo json_encode([
        'success' => false, 
        'message' => 'Error al actualizar permisos: ' . $e->getMessage()
    ]);
}
?>