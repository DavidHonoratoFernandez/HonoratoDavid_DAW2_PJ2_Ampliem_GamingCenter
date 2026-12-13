<?php

// Busca puestos del inventario aplicando filtros opcionales acumulativos.
function obtenerPuestosGestion(
    PDO $conexion,
    ?string $tipo,
    ?string $estado,
    ?int $idModulo,
    bool $sinAsignar,
    ?string $disponibilidad,
    ?string $codigo
) {
    $sql = '
        SELECT puestos.*
        FROM (
            SELECT p.id_puesto, p.codigo, p.tipo, p.estado, p.id_modulo,
                   m.codigo AS codigo_modulo, s.nombre AS sala, z.nombre AS zona,
                   tm.nombre AS tipo_modulo, tm.capacidad AS capacidad_base,
                   CASE
                       WHEN p.estado = \'averiado\' THEN \'averiado\'
                       WHEN p.id_modulo IS NULL THEN \'sin_asignar\'
                       WHEN EXISTS (
                           SELECT 1
                           FROM ocupaciones AS o
                           WHERE o.id_modulo = p.id_modulo AND o.fecha_fin IS NULL
                       ) OR EXISTS (
                           SELECT 1
                           FROM reservas AS r
                           WHERE r.id_modulo = p.id_modulo
                             AND r.estado = \'activa\'
                             AND r.fecha_inicio <= NOW() AND r.fecha_fin > NOW()
                       ) THEN \'modulo_en_uso\'
                       WHEN EXISTS (
                           SELECT 1
                           FROM reservas AS r
                           WHERE r.id_modulo = p.id_modulo
                             AND r.estado = \'activa\'
                             AND r.fecha_inicio > NOW()
                             AND r.fecha_inicio <= DATE_ADD(NOW(), INTERVAL 60 MINUTE)
                             AND r.fecha_fin > NOW()
                       ) THEN \'proxima_reserva\'
                       ELSE \'modulo_libre\'
                   END AS disponibilidad
            FROM puestos_juego AS p
            LEFT JOIN modulos AS m ON m.id_modulo = p.id_modulo
            LEFT JOIN salas AS s ON s.id_sala = m.id_sala
            LEFT JOIN zonas AS z ON z.id_zona = s.id_zona
            LEFT JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo
        ) AS puestos
        WHERE 1 = 1';
    $condiciones = [];
    $parametros = [];

    if ($tipo !== null) {
        $condiciones[] = 'puestos.tipo = :tipo';
        $parametros['tipo'] = $tipo;
    }
    if ($estado !== null) {
        $condiciones[] = 'puestos.estado = :estado';
        $parametros['estado'] = $estado;
    }
    if ($sinAsignar) {
        $condiciones[] = 'puestos.id_modulo IS NULL';
    } elseif ($idModulo !== null) {
        $condiciones[] = 'puestos.id_modulo = :id_modulo';
        $parametros['id_modulo'] = $idModulo;
    }
    if ($disponibilidad !== null) {
        $condiciones[] = 'puestos.disponibilidad = :disponibilidad';
        $parametros['disponibilidad'] = $disponibilidad;
    }
    if ($codigo !== null) {
        $condiciones[] = 'puestos.codigo LIKE :codigo';
        $parametros['codigo'] = '%' . $codigo . '%';
    }
    if ($condiciones) {
        $sql .= ' AND ' . implode(' AND ', $condiciones);
    }
    $sql .= ' ORDER BY puestos.tipo, puestos.estado, puestos.codigo';

    $consulta = $conexion->prepare($sql);
    $consulta->execute($parametros);
    return $consulta->fetchAll();
}
