<?php

require_once __DIR__ . '/sesion.php';

function usuarioSesionActivo(PDO $conexion): bool
{
    if (!usuarioTieneSesion()) {
        return false;
    }

    $consulta = $conexion->prepare('SELECT 1 FROM gamemasters WHERE id_gamemaster = ?');
    $consulta->execute([$_SESSION['usuario']['id_gamemaster']]);

    return $consulta->fetchColumn() !== false;
}