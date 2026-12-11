<?php

// Obtiene las zonas y su estado para la gestión del local.
function obtenerZonasDelLocal(PDO $conexion)
{
    return $conexion->query(
        'SELECT id_zona, nombre, activo
         FROM zonas
         ORDER BY activo DESC, nombre'
    )->fetchAll();
}
