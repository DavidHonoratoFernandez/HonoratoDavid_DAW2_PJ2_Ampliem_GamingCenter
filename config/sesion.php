<?php

// Inicia la sesión solo cuando todavía no está activa.
function iniciarSesion()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

// Indica si la sesión contiene los datos básicos del usuario.
function usuarioTieneSesion()
{
    return isset($_SESSION['usuario']['id_gamemaster'], $_SESSION['usuario']['rol']);
}

// Comprueba si el usuario de la sesión tiene alguno de los roles permitidos.
function usuarioTieneRol(array $roles)
{
    return usuarioTieneSesion()
        && in_array($_SESSION['usuario']['rol'], $roles, true);
}

function rutaInicioPorRol($rol)
{
    $rutas = [
        'admin' => '../index/administracion.php',
        'gerente' => '../index/administracion.php',
        'gamemaster' => '../index/panel_gamemaster.php',
        'mantenimiento' => '../index/gestion_puestos.php',
    ];

    return is_string($rol) ? ($rutas[$rol] ?? '../index/login.php') : '../index/login.php';
}

// Exige sesión y rol permitido; redirige al destino adecuado si no se cumplen.
function requerirRol(array $roles)
{
    iniciarSesion();

    if (!usuarioTieneSesion()) {
        redirigirLogin();
    }

    if (usuarioTieneRol($roles)) {
        return;
    }

    header('Location: ' . rutaInicioPorRol($_SESSION['usuario']['rol']));
    exit;
}

// Envía al usuario a la pantalla de inicio de sesión.
function redirigirLogin()
{
    header('Location: ../index/login.php');
    exit;
}

// Vacía y destruye la sesión actual.
function cerrarSesion()
{
    $_SESSION = [];
    session_unset();
    session_destroy();
}

// Cierra la sesión cuando la cuenta ya no está disponible y muestra el motivo.
function cerrarSesionPorCuentaNoDisponible()
{
    cerrarSesion();
    header('Location: ../index/login.php?error=cuenta_no_disponible');
    exit;
}
