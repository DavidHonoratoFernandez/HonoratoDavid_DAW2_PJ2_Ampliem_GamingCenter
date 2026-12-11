<?php

// Cuenta módulos activos como libres, ocupados o reservados según su actividad actual.
function obtenerResumenDisponibilidadActiva(PDO $conexion)
{
    return $conexion->query(
        'SELECT COUNT(*) AS modulos_totales,
                COALESCE(SUM(disponibilidad.estado = \'libre\'), 0) AS modulos_libres,
                COALESCE(SUM(disponibilidad.estado = \'ocupado\'), 0) AS modulos_ocupados,
                COALESCE(SUM(disponibilidad.estado = \'reservado\'), 0) AS modulos_reservados
         FROM (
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
             INNER JOIN salas AS s ON s.id_sala = m.id_sala AND s.activo = 1
             INNER JOIN zonas AS z ON z.id_zona = s.id_zona AND z.activo = 1
             INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo AND tm.activo = 1
             WHERE m.activo = 1
         ) AS disponibilidad'
    )->fetch();
}
