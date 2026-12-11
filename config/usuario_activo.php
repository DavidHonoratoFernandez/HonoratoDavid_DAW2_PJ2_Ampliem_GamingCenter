<?php

require_once __DIR__ . '/sesion.php';

// Comprueba que la cuenta de la sesión todavía exista en la base de datos.
function usuarioSesionActivo(PDO $conexion)
{
    if (!usuarioTieneSesion()) {
        return false;
    }

    $consulta = $conexion->prepare('SELECT 1 FROM gamemasters WHERE id_gamemaster = ?');
    $consulta->execute([$_SESSION['usuario']['id_gamemaster']]);

    return $consulta->fetchColumn() !== false;
}