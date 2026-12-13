<?php

require_once __DIR__ . '/../config/sesion.php';

requerirRol(['admin']);

$volver = '../index/gestion_gamemasters.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $volver);
    exit;
}

$idUsuario = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($idUsuario === false || $idUsuario === null || $idUsuario < 1) {
    header('Location: ' . $volver . '?resultado=datos_invalidos');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/usuario_activo.php';

if (!usuarioSesionActivo($conexion)) {
    cerrarSesionPorCuentaNoDisponible();
}

try {
    $conexion->beginTransaction();

    $consultaRolAdmin = $conexion->prepare("SELECT id_rol FROM roles WHERE nombre = 'admin'");
    $consultaRolAdmin->execute();
    $idRolAdmin = $consultaRolAdmin->fetchColumn();
    if ($idRolAdmin === false) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=rol_invalido');
        exit;
    }

    $consultaUsuario = $conexion->prepare(
        'SELECT id_rol FROM gamemasters WHERE id_gamemaster = :id'
    );
    $consultaUsuario->execute(['id' => $idUsuario]);
    $idRolUsuario = $consultaUsuario->fetchColumn();
    if ($idRolUsuario === false) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=no_encontrado');
        exit;
    }

    if ($idUsuario === (int) $_SESSION['usuario']['id_gamemaster']) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=no_autoeliminar');
        exit;
    }

    if ((int) $idRolUsuario === (int) $idRolAdmin) {
        $consultaAdmins = $conexion->prepare('SELECT COUNT(*) FROM gamemasters WHERE id_rol = :id_rol');
        $consultaAdmins->execute(['id_rol' => $idRolAdmin]);
        if ((int) $consultaAdmins->fetchColumn() <= 1) {
            $conexion->rollBack();
            header('Location: ' . $volver . '?resultado=ultimo_admin');
            exit;
        }
    }

    $cerrarOcupaciones = $conexion->prepare(
        'UPDATE ocupaciones
         SET fecha_fin = NOW()
         WHERE id_gamemaster = :id AND fecha_fin IS NULL'
    );
    $cerrarOcupaciones->execute(['id' => $idUsuario]);
    $ocupacionesCerradas = $cerrarOcupaciones->rowCount();

    $cancelarReservas = $conexion->prepare(
        'UPDATE reservas
         SET estado = \'cancelada\'
         WHERE id_gamemaster = :id AND estado = \'activa\' AND fecha_fin > NOW()'
    );
    $cancelarReservas->execute(['id' => $idUsuario]);
    $reservasCanceladas = $cancelarReservas->rowCount();

    $eliminarUsuario = $conexion->prepare('DELETE FROM gamemasters WHERE id_gamemaster = :id');
    $eliminarUsuario->execute(['id' => $idUsuario]);
    if ($eliminarUsuario->rowCount() !== 1) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=no_encontrado');
        exit;
    }

    $conexion->commit();
    header(
        'Location: ' . $volver . '?resultado=usuario_eliminado'
        . '&cerradas=' . $ocupacionesCerradas
        . '&canceladas=' . $reservasCanceladas
    );
    exit;
} catch (PDOException $error) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    error_log('Error al eliminar un usuario: ' . $error->getMessage());
    header('Location: ' . $volver . '?resultado=error_bd');
    exit;
}
