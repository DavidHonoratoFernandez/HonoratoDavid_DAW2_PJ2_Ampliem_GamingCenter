<?php

require_once __DIR__ . '/config/sesion.php';

iniciarSesion();

$rol = usuarioTieneSesion() ? $_SESSION['usuario']['rol'] : '';
header('Location: index/' . basename(rutaInicioPorRol($rol)));
exit;