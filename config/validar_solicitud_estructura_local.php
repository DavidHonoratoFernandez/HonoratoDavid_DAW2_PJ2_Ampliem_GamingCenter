<?php

require_once __DIR__ . '/sesion.php';

function validarSolicitudEstructuraLocal(string $entidadEsperada): array
{
    $volver = '../index/gestion_estructura_local.php';
    requerirRol(['admin', 'gamemaster']);

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ' . $volver);
        exit;
    }

    $entidadRecibida = $_POST['entidad'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if (
        $entidadRecibida !== $entidadEsperada
        || $id === false
        || $id === null
        || $id < 1
    ) {
        header('Location: ' . $volver . '?resultado=datos_invalidos');
        exit;
    }

    require_once __DIR__ . '/conexion.php';
    require_once __DIR__ . '/usuario_activo.php';

    if (!usuarioSesionActivo($conexion)) {
        cerrarSesionPorCuentaNoDisponible();
    }

    return ['conexion' => $conexion, 'id' => $id];
}
