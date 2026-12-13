<?php

require_once __DIR__ . '/../config/sesion.php';

requerirRol(['admin', 'gamemaster']);

$volver = '../index/panel_gamemaster.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $volver);
    exit;
}

$idReserva = filter_var($_POST['id_reserva'] ?? null, FILTER_VALIDATE_INT);
if ($idReserva === false || $idReserva === null || $idReserva < 1) {
    header('Location: ' . $volver . '?resultado=reserva_datos_invalidos');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/usuario_activo.php';

if (!usuarioSesionActivo($conexion)) {
    cerrarSesionPorCuentaNoDisponible();
}

try {
    $conexion->beginTransaction();
    $cancelar = $conexion->prepare(
        'UPDATE reservas
         SET estado = \'cancelada\'
         WHERE id_reserva = :id_reserva
           AND id_gamemaster = :id_gamemaster
           AND estado = \'activa\'
           AND fecha_fin > NOW()'
    );
    $cancelar->execute([
        'id_reserva' => $idReserva,
        'id_gamemaster' => (int) $_SESSION['usuario']['id_gamemaster'],
    ]);
    if ($cancelar->rowCount() !== 1) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=reserva_no_cancelable');
        exit;
    }

    $conexion->commit();
    header('Location: ' . $volver . '?resultado=reserva_cancelada');
    exit;
} catch (PDOException $error) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    error_log('Error al cancelar una reserva: ' . $error->getMessage());
    header('Location: ' . $volver . '?resultado=error_bd');
    exit;
}
