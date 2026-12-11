<?php

// Resume capacidad y disponibilidad de módulos por cada sala activa.
function obtenerResumenSalasActivas(PDO $conexion)
{
    return $conexion->query(
        'SELECT s.id_sala, s.id_zona, s.nombre, s.imagen,
                z.nombre AS nombre_zona, z.nombre AS zona,
                COUNT(m.id_modulo) AS modulos_totales,
                COALESCE(SUM(CASE WHEN tm.id_tipo_modulo IS NOT NULL THEN (
                    SELECT COUNT(*)
                    FROM puestos_juego AS p
                    WHERE p.id_modulo = m.id_modulo AND p.estado = \'operativo\'
                ) ELSE 0 END), 0) AS capacidad_total,
                COALESCE(SUM(CASE
                    WHEN disponibilidad.estado = \'libre\' THEN 1
                    ELSE 0
                END), 0) AS modulos_libres,
                COALESCE(SUM(CASE
                    WHEN disponibilidad.estado = \'ocupado\' THEN 1
                    ELSE 0
                END), 0) AS modulos_ocupados,
                COALESCE(SUM(CASE
                    WHEN disponibilidad.estado = \'reservado\' THEN 1
                    ELSE 0
                END), 0) AS modulos_reservados
         FROM salas AS s
         INNER JOIN zonas AS z ON z.id_zona = s.id_zona AND z.activo = 1
         LEFT JOIN modulos AS m ON m.id_sala = s.id_sala AND m.activo = 1
         LEFT JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo AND tm.activo = 1
         LEFT JOIN (
             SELECT m.id_modulo,
                    CASE
                        WHEN EXISTS (
                            SELECT 1 FROM ocupaciones AS o
                            WHERE o.id_modulo = m.id_modulo AND o.fecha_fin IS NULL
                        ) OR EXISTS (
                            SELECT 1 FROM reservas AS r
                            WHERE r.id_modulo = m.id_modulo AND r.estado = \'activa\'
                              AND r.fecha_inicio <= NOW() AND r.fecha_fin > NOW()
                        ) THEN \'ocupado\'
                        WHEN EXISTS (
                            SELECT 1 FROM reservas AS r
                            WHERE r.id_modulo = m.id_modulo AND r.estado = \'activa\'
                              AND r.fecha_inicio > NOW() AND r.fecha_fin > NOW()
                        ) THEN \'reservado\'
                        ELSE \'libre\'
                    END AS estado
             FROM modulos AS m
         ) AS disponibilidad ON disponibilidad.id_modulo = m.id_modulo
         WHERE s.activo = 1
         GROUP BY s.id_sala, s.id_zona, s.nombre, s.imagen, z.nombre
         ORDER BY s.id_sala'
    )->fetchAll();
}
