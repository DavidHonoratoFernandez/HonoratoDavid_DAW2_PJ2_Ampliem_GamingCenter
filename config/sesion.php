<?php

function iniciarSesion(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function usuarioTieneSesion(): bool
{
    return isset($_SESSION['usuario']['id_gamemaster'], $_SESSION['usuario']['rol']);
}

function usuarioTieneRol(array $roles): bool
{
    return usuarioTieneSesion()
        && in_array($_SESSION['usuario']['rol'], $roles, true);
}

function requerirRol(array $roles): void
{
    iniciarSesion();

    if (!usuarioTieneSesion()) {
        redirigirLogin();
    }

    if (usuarioTieneRol($roles)) {
        return;
    }

    $rol = $_SESSION['usuario']['rol'];
    $paneles = [
        'admin' => '../index/administracion.php',
        'gamemaster' => '../index/panel_gamemaster.php',
        'mantenimiento' => '../index/gestion_puestos.php',
    ];
    header('Location: ' . (is_string($rol) ? ($paneles[$rol] ?? '../index/login.php') : '../index/login.php'));
    exit;
}

function redirigirLogin(): void
{
    header('Location: ../index/login.php');
    exit;
}

function cerrarSesion(): void
{
    $_SESSION = [];
    session_unset();
    session_destroy();
}

function cerrarSesionPorCuentaNoDisponible(): void
{
    cerrarSesion();
    header('Location: ../index/login.php?error=cuenta_no_disponible');
    exit;
}
