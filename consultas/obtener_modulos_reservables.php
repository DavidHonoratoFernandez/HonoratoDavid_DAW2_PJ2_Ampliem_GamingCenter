<?php

// Lista módulos activos que tienen al menos un puesto operativo asignado.
function obtenerModulosReservables(PDO $conexion)
{
    return $conexion->query(
        'SELECT m.id_modulo, m.codigo, s.nombre AS sala, z.nombre AS zona,
                tm.nombre AS tipo_modulo,
                (SELECT COUNT(*)
                 FROM puestos_juego AS p
                 WHERE p.id_modulo = m.id_modulo AND p.estado = \'operativo\') AS capacidad
         FROM modulos AS m
         INNER JOIN salas AS s ON s.id_sala = m.id_sala AND s.activo = 1
         INNER JOIN zonas AS z ON z.id_zona = s.id_zona AND z.activo = 1
         INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo AND tm.activo = 1
         WHERE m.activo = 1
           AND EXISTS (
               SELECT 1 FROM puestos_juego AS p
               WHERE p.id_modulo = m.id_modulo AND p.estado = \'operativo\'
           )
         ORDER BY z.nombre, s.nombre, m.codigo'
    )->fetchAll();
}
