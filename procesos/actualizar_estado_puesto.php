<?php

require_once __DIR__ . '/../config/sesion.php';

requerirRol(['admin', 'mantenimiento']);

$volver = '../index/gestion_puestos.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $volver);
    exit;
}

$id = filter_var($_POST['id_puesto'] ?? null, FILTER_VALIDATE_INT);
$accionRecibida = $_POST['accion'] ?? '';
$accion = is_string($accionRecibida) ? $accionRecibida : '';
if ($id === false || $id === null || $id < 1 || !in_array($accion, ['averiar', 'reparar'], true)) {
    header('Location: ' . $volver . '?resultado=datos_invalidos');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/usuario_activo.php';
require_once __DIR__ . '/../consultas/validar_capacidad_puesto.php';

if (!usuarioSesionActivo($conexion)) {
    cerrarSesionPorCuentaNoDisponible();
}

try {
    $conexion->beginTransaction();

    $consultaPuesto = $conexion->prepare(
        'SELECT estado, id_modulo
         FROM puestos_juego
         WHERE id_puesto = :id_puesto'
    );
    $consultaPuesto->execute(['id_puesto' => $id]);
    $puesto = $consultaPuesto->fetch();
    if (!$puesto) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=no_encontrado');
        exit;
    }

    if ($accion === 'averiar') {
        if ($puesto['estado'] !== 'operativo') {
            $conexion->rollBack();
            header('Location: ' . $volver . '?resultado=estado_puesto_invalido');
            exit;
        }

        if (
            $puesto['id_modulo'] !== null
            && !capacidadSuficienteTrasRetirarPuestos($conexion, (int) $puesto['id_modulo'], 1)
        ) {
            $conexion->rollBack();
            header('Location: ' . $volver . '?resultado=demanda_puestos');
            exit;
        }

        $actualizar = $conexion->prepare(
            "UPDATE puestos_juego
             SET estado = 'averiado', id_modulo = NULL
             WHERE id_puesto = :id_puesto
               AND estado = 'operativo'
               AND id_modulo <=> :id_modulo_actual"
        );
        $actualizar->execute([
            'id_puesto' => $id,
            'id_modulo_actual' => $puesto['id_modulo'],
        ]);
        $resultado = 'puesto_averiado';
    } else {
        if ($puesto['estado'] !== 'averiado') {
            $conexion->rollBack();
            header('Location: ' . $volver . '?resultado=estado_puesto_invalido');
            exit;
        }

        $actualizar = $conexion->prepare(
            "UPDATE puestos_juego
             SET estado = 'operativo', id_modulo = NULL
             WHERE id_puesto = :id_puesto AND estado = 'averiado'"
        );
        $actualizar->execute(['id_puesto' => $id]);
        $resultado = 'puesto_reparado';
    }

    if ($actualizar->rowCount() !== 1) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=puesto_modificado');
        exit;
    }

    $conexion->commit();
    header('Location: ' . $volver . '?resultado=' . $resultado);
    exit;
} catch (PDOException $error) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    error_log('Error al actualizar el estado de un puesto: ' . $error->getMessage());
    header('Location: ' . $volver . '?resultado=error_bd');
    exit;
}
