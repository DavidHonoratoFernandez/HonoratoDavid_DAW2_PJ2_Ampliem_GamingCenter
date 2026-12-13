<?php

require_once __DIR__ . '/../config/sesion.php';

iniciarSesion();
if (!usuarioTieneSesion()) {
    redirigirLogin();
}

$volver = '../index/gestion_puestos.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $volver);
    exit;
}

$accionRecibida = $_POST['accion'] ?? '';
$accion = is_string($accionRecibida) ? $accionRecibida : '';
$rolesPorAccion = [
    'crear' => ['admin'],
    'asignar' => ['admin', 'gamemaster'],
    'eliminar' => ['admin'],
];
if (isset($rolesPorAccion[$accion]) && !usuarioTieneRol($rolesPorAccion[$accion])) {
    header('Location: ' . rutaInicioPorRol($_SESSION['usuario']['rol']));
    exit;
}

$id = filter_var($_POST['id_puesto'] ?? null, FILTER_VALIDATE_INT);
$idModuloRecibido = $_POST['id_modulo'] ?? '';
$idModuloTexto = is_string($idModuloRecibido) ? trim($idModuloRecibido) : '';
$idModulo = $idModuloTexto === '' ? null : filter_var($idModuloTexto, FILTER_VALIDATE_INT);
$codigoRecibido = $_POST['codigo'] ?? '';
$codigo = is_string($codigoRecibido) ? strtoupper(trim($codigoRecibido)) : '';
$tipoRecibido = $_POST['tipo'] ?? '';
$tipo = is_string($tipoRecibido) ? $tipoRecibido : '';
$tiposValidos = ['PC', 'CONSOLA', 'SIMULADOR', 'VR'];

if (
    !in_array($accion, ['crear', 'asignar', 'eliminar'], true)
    || ($accion !== 'crear' && ($id === false || $id === null || $id < 1))
    || ($accion === 'crear' && (
        !preg_match('/^[A-Z0-9][A-Z0-9._-]{0,19}$/', $codigo)
        || !in_array($tipo, $tiposValidos, true)
    ))
    || ($accion === 'asignar' && $idModulo !== null && ($idModulo === false || $idModulo < 1))
) {
    header('Location: ' . $volver . '?resultado=datos_invalidos');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/limites.php';
require_once __DIR__ . '/../config/usuario_activo.php';
require_once __DIR__ . '/../consultas/validar_capacidad_puesto.php';

if (!usuarioSesionActivo($conexion)) {
    cerrarSesionPorCuentaNoDisponible();
}

try {
    $conexion->beginTransaction();

    if ($accion === 'crear') {
        $insertar = $conexion->prepare(
            'INSERT INTO puestos_juego (codigo, tipo, estado, id_modulo)
             VALUES (:codigo, :tipo, \'operativo\', NULL)'
        );
        $insertar->execute(['codigo' => $codigo, 'tipo' => $tipo]);
        $conexion->commit();
        header('Location: ' . $volver . '?resultado=puesto_creado');
        exit;
    }

    $consultaPuesto = $conexion->prepare(
        'SELECT id_modulo, estado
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

    if ($accion === 'eliminar') {
        if ($puesto['id_modulo'] !== null) {
            $conexion->rollBack();
            header('Location: ' . $volver . '?resultado=puesto_asignado');
            exit;
        }
        $eliminar = $conexion->prepare(
            'DELETE FROM puestos_juego
             WHERE id_puesto = :id_puesto AND id_modulo IS NULL'
        );
        $eliminar->execute(['id_puesto' => $id]);
        if ($eliminar->rowCount() !== 1) {
            $conexion->rollBack();
            header('Location: ' . $volver . '?resultado=puesto_modificado');
            exit;
        }
        $conexion->commit();
        header('Location: ' . $volver . '?resultado=puesto_eliminado');
        exit;
    }

    if ($puesto['estado'] !== 'operativo') {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=puesto_no_operativo');
        exit;
    }

    $idModuloActual = $puesto['id_modulo'] === null ? null : (int) $puesto['id_modulo'];
    if ($idModuloActual === $idModulo) {
        $conexion->commit();
        header('Location: ' . $volver . '?resultado=puesto_actualizado');
        exit;
    }

    if ($idModulo !== null) {
        $consultaModulo = $conexion->prepare(
            'SELECT m.id_modulo
             FROM modulos AS m
             INNER JOIN salas AS s ON s.id_sala = m.id_sala
             INNER JOIN zonas AS z ON z.id_zona = s.id_zona
             INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo
             WHERE m.id_modulo = :id_modulo
               AND m.activo = 1 AND s.activo = 1
               AND z.activo = 1 AND tm.activo = 1
             FOR UPDATE'
        );
        $consultaModulo->execute(['id_modulo' => $idModulo]);
        $moduloDestino = $consultaModulo->fetch();
        if (!$moduloDestino) {
            $conexion->rollBack();
            header('Location: ' . $volver . '?resultado=modulo_no_disponible');
            exit;
        }

        $consultaPuestosModulo = $conexion->prepare(
            'SELECT id_puesto
             FROM puestos_juego
             WHERE id_modulo = :id_modulo
             FOR UPDATE'
        );
        $consultaPuestosModulo->execute(['id_modulo' => $idModulo]);
        if (count($consultaPuestosModulo->fetchAll(PDO::FETCH_COLUMN)) >= MAX_PUESTOS_POR_MODULO) {
            $conexion->rollBack();
            header('Location: ' . $volver . '?resultado=limite_fisico');
            exit;
        }
    }

    if (
        $idModuloActual !== null
        && !capacidadSuficienteTrasRetirarPuestos($conexion, $idModuloActual, 1)
    ) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=demanda_puestos');
        exit;
    }

    $actualizar = $conexion->prepare(
        'UPDATE puestos_juego
         SET id_modulo = :id_modulo
         WHERE id_puesto = :id_puesto
           AND estado = \'operativo\'
           AND id_modulo <=> :id_modulo_actual'
    );
    $actualizar->execute([
        'id_modulo' => $idModulo,
        'id_puesto' => $id,
        'id_modulo_actual' => $idModuloActual,
    ]);
    if ($actualizar->rowCount() !== 1) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=puesto_modificado');
        exit;
    }

    $conexion->commit();
    header('Location: ' . $volver . '?resultado=puesto_actualizado');
    exit;
} catch (PDOException $error) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    error_log('Error al guardar un puesto: ' . $error->getMessage());
    $resultado = $error->getCode() === '23000' ? 'duplicado' : 'error_bd';
    header('Location: ' . $volver . '?resultado=' . $resultado);
    exit;
}
