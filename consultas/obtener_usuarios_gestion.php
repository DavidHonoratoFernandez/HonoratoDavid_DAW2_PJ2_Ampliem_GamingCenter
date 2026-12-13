<?php

// Busca usuarios mediante filtros acumulativos de rol, nombre de usuario y datos personales.
function obtenerUsuariosGestion(
    PDO $conexion,
    ?int $idRol,
    string $usuario,
    string $nombre,
    string $apellido
) {
    $condiciones = [];
    $parametros = [];

    if ($idRol !== null) {
        $condiciones[] = 'u.id_rol = :id_rol';
        $parametros['id_rol'] = $idRol;
    }

    foreach ([
        'usuario' => ['u.username', $usuario],
        'nombre' => ['u.nombre', $nombre],
        'apellido' => ['u.apellido', $apellido],
    ] as $filtro => [$columna, $valor]) {
        if ($valor !== '') {
            $condiciones[] = $columna . ' LIKE :' . $filtro;
            $parametros[$filtro] = '%' . $valor . '%';
        }
    }

    $where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';
    $consulta = $conexion->prepare(
        "SELECT u.id_gamemaster, u.id_rol, u.username, u.nombre, u.apellido, r.nombre AS rol,
                (SELECT COUNT(*)
                 FROM ocupaciones AS o
                 WHERE o.id_gamemaster = u.id_gamemaster AND o.fecha_fin IS NULL) AS ocupaciones_abiertas,
                (SELECT COUNT(*)
                 FROM reservas AS rs
                 WHERE rs.id_gamemaster = u.id_gamemaster
                   AND rs.estado = 'activa' AND rs.fecha_fin > NOW()) AS reservas_pendientes
         FROM gamemasters AS u
         INNER JOIN roles AS r ON r.id_rol = u.id_rol
         {$where}
         ORDER BY r.nombre, u.username"
    );
    $consulta->execute($parametros);

    return $consulta->fetchAll();
}
