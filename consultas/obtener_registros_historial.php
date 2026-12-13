<?php

require_once __DIR__ . '/construir_condiciones_historial.php';

// Obtiene una página de ocupaciones o reservas y resuelve sus datos históricos.
function obtenerRegistrosHistorial(
    PDO $conexion,
    string $tipo,
    ?int $idZona,
    ?int $idSala,
    ?int $idModulo,
    ?int $idGamemaster,
    bool $gamemasterEliminado,
    string $estado,
    string $fechaDesde,
    string $fechaHasta,
    bool $errorFiltros,
    int $limite,
    int $desplazamiento
) {
    $condiciones = construirCondicionesHistorial(
        $tipo,
        $idZona,
        $idSala,
        $idModulo,
        $idGamemaster,
        $gamemasterEliminado,
        $estado,
        $fechaDesde,
        $fechaHasta,
        $errorFiltros
    );

    if ($tipo === 'reservas') {
        $sql = 'SELECT r.id_reserva AS id_registro, \'Reserva\' AS tipo_registro,
                       r.num_jugadores, r.fecha_inicio, r.fecha_fin,
                       r.codigo_modulo_historico AS modulo,
                       r.nombre_sala_historico AS sala,
                       r.nombre_zona_historico AS zona,
                       r.tipo_modulo_historico AS tipo_modulo,
                       CASE
                           WHEN r.id_gamemaster IS NULL THEN \'Usuario eliminado\'
                           ELSE COALESCE(r.nombre_gamemaster_historico, g.nombre, \'Usuario eliminado\')
                       END AS gamemaster_nombre,
                       CASE
                           WHEN r.id_gamemaster IS NULL THEN \'\'
                           ELSE COALESCE(r.apellido_gamemaster_historico, g.apellido, \'\')
                       END AS gamemaster_apellido,
                       CASE
                           WHEN r.estado = \'cancelada\' THEN \'Cancelada\'
                           WHEN r.fecha_fin <= NOW() THEN \'Completada\'
                           WHEN r.fecha_inicio <= NOW() THEN \'En curso\'
                           ELSE \'Pendiente\'
                       END AS estado
                FROM reservas AS r
                LEFT JOIN gamemasters AS g ON g.id_gamemaster = r.id_gamemaster';
        $orden = 'r.fecha_inicio DESC, r.id_reserva DESC';
    } else {
        $sql = 'SELECT o.id_ocupacion AS id_registro, \'Ocupación\' AS tipo_registro,
                       o.num_jugadores, o.fecha_inicio, o.fecha_fin,
                       o.codigo_modulo_historico AS modulo,
                       o.nombre_sala_historico AS sala,
                       o.nombre_zona_historico AS zona,
                       o.tipo_modulo_historico AS tipo_modulo,
                       CASE
                           WHEN o.id_gamemaster IS NULL THEN \'Usuario eliminado\'
                           ELSE COALESCE(o.nombre_gamemaster_historico, g.nombre, \'Usuario eliminado\')
                       END AS gamemaster_nombre,
                       CASE
                           WHEN o.id_gamemaster IS NULL THEN \'\'
                           ELSE COALESCE(o.apellido_gamemaster_historico, g.apellido, \'\')
                       END AS gamemaster_apellido,
                       CASE WHEN o.fecha_fin IS NULL THEN \'En curso\' ELSE \'Completada\' END AS estado
                FROM ocupaciones AS o
                LEFT JOIN gamemasters AS g ON g.id_gamemaster = o.id_gamemaster';
        $orden = 'o.fecha_inicio DESC, o.id_ocupacion DESC';
    }

    $sql .= $condiciones['where'];
    $sql .= ' ORDER BY ' . $orden . '
              LIMIT :limite OFFSET :desplazamiento';

    $consulta = $conexion->prepare($sql);

    foreach ($condiciones['parametros'] as $nombre => $valor) {
        $consulta->bindValue(':' . $nombre, $valor);
    }

    $consulta->bindValue(':limite', $limite, PDO::PARAM_INT);
    $consulta->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
    $consulta->execute();

    return $consulta->fetchAll();
}
