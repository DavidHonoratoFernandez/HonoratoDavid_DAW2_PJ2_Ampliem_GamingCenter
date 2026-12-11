<?php

// Devuelve las reservas activas futuras o en curso de un gamemaster.
function obtenerReservasGamemaster(PDO $conexion, int $idGamemaster)
{
    $consulta = $conexion->prepare(
        'SELECT r.id_reserva, r.fecha_inicio, r.fecha_fin, r.num_jugadores,
                COALESCE(m.codigo, r.codigo_modulo_historico) AS codigo_modulo,
                COALESCE(s.nombre, r.nombre_sala_historico) AS sala,
                COALESCE(z.nombre, r.nombre_zona_historico) AS zona,
                CASE WHEN r.fecha_inicio <= NOW() THEN \'En curso\' ELSE \'Pendiente\' END AS estado_derivado
         FROM reservas AS r
         LEFT JOIN modulos AS m ON m.id_modulo = r.id_modulo
         LEFT JOIN salas AS s ON s.id_sala = m.id_sala
         LEFT JOIN zonas AS z ON z.id_zona = s.id_zona
         WHERE r.id_gamemaster = :id_gamemaster
           AND r.estado = \'activa\'
           AND r.fecha_fin > NOW()
         ORDER BY r.fecha_inicio'
    );
    $consulta->execute(['id_gamemaster' => $idGamemaster]);
    return $consulta->fetchAll();
}
