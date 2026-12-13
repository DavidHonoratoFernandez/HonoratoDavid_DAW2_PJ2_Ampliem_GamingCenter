<?php

require_once __DIR__ . '/../config/sesion.php';

requerirRol(['admin', 'gamemaster']);

$volver = '../index/panel_gamemaster.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $volver);
    exit;
}

$idModulo = filter_var($_POST['id_modulo'] ?? null, FILTER_VALIDATE_INT);
$numJugadores = filter_var($_POST['num_jugadores'] ?? null, FILTER_VALIDATE_INT);
$duracion = filter_var($_POST['duracion'] ?? null, FILTER_VALIDATE_INT);
$fechaRecibida = $_POST['fecha'] ?? '';
$horaRecibida = $_POST['hora_inicio'] ?? '';
$fecha = is_string($fechaRecibida) ? $fechaRecibida : '';
$hora = is_string($horaRecibida) ? $horaRecibida : '';
$formatoFechaHoraValido = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) === 1
    && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $hora) === 1;
$fechaHora = $formatoFechaHoraValido
    ? DateTimeImmutable::createFromFormat('!Y-m-d H:i', $fecha . ' ' . $hora)
    : false;
$erroresFecha = DateTimeImmutable::getLastErrors();
$fechaValida = $fechaHora !== false
    && ($erroresFecha === false || ($erroresFecha['warning_count'] === 0 && $erroresFecha['error_count'] === 0))
    && $fechaHora->format('Y-m-d H:i') === $fecha . ' ' . $hora;

if (
    $idModulo === false || $idModulo === null || $idModulo < 1
    || $numJugadores === false || $numJugadores === null || $numJugadores < 1
    || $duracion === false || $duracion === null || $duracion < 30 || $duracion > 480 || $duracion % 30 !== 0
    || !$fechaValida
) {
    header('Location: ' . $volver . '?resultado=reserva_datos_invalidos');
    exit;
}

$fechaInicio = $fechaHora->format('Y-m-d H:i:s');

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/usuario_activo.php';

if (!usuarioSesionActivo($conexion)) {
    cerrarSesionPorCuentaNoDisponible();
}

try {
    $conexion->beginTransaction();

    $consultaGamemaster = $conexion->prepare(
        'SELECT id_gamemaster, nombre, apellido
         FROM gamemasters
         WHERE id_gamemaster = :id_gamemaster'
    );
    $consultaGamemaster->execute(['id_gamemaster' => (int) $_SESSION['usuario']['id_gamemaster']]);
    $gamemaster = $consultaGamemaster->fetch();
    if (!$gamemaster) {
        $conexion->rollBack();
        cerrarSesionPorCuentaNoDisponible();
    }

    $consultaFechas = $conexion->prepare(
        "SELECT DATE_ADD(:fecha_inicio_fin, INTERVAL {$duracion} MINUTE) AS fecha_fin,
                :fecha_inicio_futuro > NOW() AS fecha_futura"
    );
    $consultaFechas->execute([
        'fecha_inicio_fin' => $fechaInicio,
        'fecha_inicio_futuro' => $fechaInicio,
    ]);
    $fechas = $consultaFechas->fetch();
    if (!(bool) $fechas['fecha_futura']) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=reserva_fecha_pasada');
        exit;
    }
    $fechaFin = $fechas['fecha_fin'];

    $consultaModulo = $conexion->prepare(
        'SELECT m.id_modulo, m.codigo, m.id_sala, s.nombre AS nombre_sala,
                s.id_zona, z.nombre AS nombre_zona,
                tm.nombre AS tipo_modulo, tm.capacidad AS capacidad_maxima,
                (SELECT COUNT(*)
                 FROM puestos_juego AS p
                 WHERE p.id_modulo = m.id_modulo AND p.estado = \'operativo\') AS capacidad
         FROM modulos AS m
         INNER JOIN salas AS s ON s.id_sala = m.id_sala AND s.activo = 1
         INNER JOIN zonas AS z ON z.id_zona = s.id_zona AND z.activo = 1
         INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo AND tm.activo = 1
         WHERE m.id_modulo = :id_modulo AND m.activo = 1'
    );
    $consultaModulo->execute(['id_modulo' => $idModulo]);
    $modulo = $consultaModulo->fetch();
    if (!$modulo) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=reserva_modulo_no_disponible');
        exit;
    }

    if ($numJugadores > (int) $modulo['capacidad']) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=reserva_capacidad');
        exit;
    }

    $consultaSolape = $conexion->prepare(
        'SELECT id_reserva
         FROM reservas
         WHERE id_modulo = :id_modulo
           AND estado = \'activa\'
           AND fecha_inicio < :fecha_fin
           AND fecha_fin > :fecha_inicio
         LIMIT 1'
    );
    $consultaSolape->execute([
        'id_modulo' => $idModulo,
        'fecha_fin' => $fechaFin,
        'fecha_inicio' => $fechaInicio,
    ]);
    if ($consultaSolape->fetchColumn() !== false) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=reserva_solapada');
        exit;
    }

    $insertar = $conexion->prepare(
        'INSERT INTO reservas (
            id_modulo, id_gamemaster, num_jugadores, fecha_inicio, fecha_fin,
            nombre_gamemaster_historico, apellido_gamemaster_historico,
            id_zona_historico, id_sala_historico, nombre_zona_historico,
            nombre_sala_historico, codigo_modulo_historico,
            tipo_modulo_historico, capacidad_modulo_historico
         )
         VALUES (
            :id_modulo, :id_gamemaster, :num_jugadores, :fecha_inicio, :fecha_fin,
            :nombre_gamemaster, :apellido_gamemaster,
            :id_zona, :id_sala, :nombre_zona, :nombre_sala,
            :codigo_modulo, :tipo_modulo, :capacidad
         )'
    );
    $insertar->execute([
        'id_modulo' => $idModulo,
        'id_gamemaster' => (int) $gamemaster['id_gamemaster'],
        'num_jugadores' => $numJugadores,
        'fecha_inicio' => $fechaInicio,
        'fecha_fin' => $fechaFin,
        'nombre_gamemaster' => $gamemaster['nombre'],
        'apellido_gamemaster' => $gamemaster['apellido'],
        'id_zona' => (int) $modulo['id_zona'],
        'id_sala' => (int) $modulo['id_sala'],
        'nombre_zona' => $modulo['nombre_zona'],
        'nombre_sala' => $modulo['nombre_sala'],
        'codigo_modulo' => $modulo['codigo'],
        'tipo_modulo' => $modulo['tipo_modulo'],
        'capacidad' => (int) $modulo['capacidad'],
    ]);

    $conexion->commit();
    header('Location: ' . $volver . '?resultado=reserva_creada');
    exit;
} catch (PDOException $error) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    error_log('Error al crear una reserva: ' . $error->getMessage());
    header('Location: ' . $volver . '?resultado=error_bd');
    exit;
}
