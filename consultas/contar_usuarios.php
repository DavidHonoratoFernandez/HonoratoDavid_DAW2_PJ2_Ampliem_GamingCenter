<?php

// Devuelve el número de cuentas registradas.
function contarUsuarios(PDO $conexion)
{
    return (int) $conexion->query(
        'SELECT COUNT(*) FROM gamemasters'
    )->fetchColumn();
}
