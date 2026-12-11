<?php

// Busca puestos del inventario aplicando filtros opcionales acumulativos.
function obtenerPuestosGestion(
    PDO $conexion,
    ?string $tipo,
    ?string $estado,
    ?int $idModulo,
    bool $sinAsignar
) {
    $sql = '
        SELECT p.id_puesto, p.codigo, p.tipo, p.estado, p.id_modulo,
               m.codigo AS codigo_modulo, s.nombre AS sala, z.nombre AS zona,
               tm.nombre AS tipo_modulo, tm.capacidad AS capacidad_maxima
        FROM puestos_juego AS p
        LEFT JOIN modulos AS m ON m.id_modulo = p.id_modulo
        LEFT JOIN salas AS s ON s.id_sala = m.id_sala
        LEFT JOIN zonas AS z ON z.id_zona = s.id_zona
        LEFT JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo
        WHERE 1 = 1';
    $condiciones = [];
    $parametros = [];

    if ($tipo !== null) {
        $condiciones[] = 'p.tipo = :tipo';
        $parametros['tipo'] = $tipo;
    }
    if ($estado !== null) {
        $condiciones[] = 'p.estado = :estado';
        $parametros['estado'] = $estado;
    }
    if ($sinAsignar) {
        $condiciones[] = 'p.id_modulo IS NULL';
    } elseif ($idModulo !== null) {
        $condiciones[] = 'p.id_modulo = :id_modulo';
        $parametros['id_modulo'] = $idModulo;
    }
    if ($condiciones) {
        $sql .= ' AND ' . implode(' AND ', $condiciones);
    }
    $sql .= ' ORDER BY p.tipo, p.estado, p.codigo';

    $consulta = $conexion->prepare($sql);
    $consulta->execute($parametros);
    return $consulta->fetchAll();
}
