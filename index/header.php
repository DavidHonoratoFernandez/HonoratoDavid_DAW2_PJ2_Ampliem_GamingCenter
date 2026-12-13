<?php
$rolUsuario = $_SESSION['usuario']['rol'];
$paginaActual = basename($_SERVER['SCRIPT_NAME']);
$enlacesPorRol = [
    'admin' => [
        'administracion.php' => 'Resumen',
        'historial.php' => 'Historial',
        'gestion_estructura_local.php' => 'Gestión del local',
        'gestion_gamemasters.php' => 'Usuarios',
        'gestion_puestos.php' => 'Puestos',
    ],
    'gerente' => [
        'administracion.php' => 'Resumen',
        'historial.php' => 'Historial',
    ],
    'gamemaster' => [
        'panel_gamemaster.php' => 'Salas',
        'gestion_puestos.php' => 'Puestos',
        'historial.php' => 'Historial',
    ],
    'mantenimiento' => [
        'gestion_puestos.php' => 'Puestos',
    ],
];
$etiquetasRoles = [
    'admin' => 'Administración',
    'gerente' => 'Gerente',
    'gamemaster' => 'Gamemaster',
    'mantenimiento' => 'Mantenimiento',
];
$enlacesNavegacion = $enlacesPorRol[$rolUsuario] ?? [];
$etiquetaRol = $etiquetasRoles[$rolUsuario] ?? 'Usuario';
$nombreUsuario = htmlspecialchars(
    $_SESSION['usuario']['nombre'] . ' ' . $_SESSION['usuario']['apellido'],
    ENT_QUOTES,
    'UTF-8'
);
?>
<header class="barra-superior">
    <a class="marca" href="../index.php" aria-label="Mario DAW World, inicio">
        <img class="marca-imagen" src="../logo/logo.png" alt="Mario DAW World">
    </a>
    <nav class="navegacion" aria-label="Navegación principal">
        <?php foreach ($enlacesNavegacion as $archivo => $etiqueta) { ?>
            <a href="<?= htmlspecialchars($archivo, ENT_QUOTES, 'UTF-8') ?>" <?= $paginaActual === $archivo ? 'aria-current="page"' : '' ?>>
                <?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php } ?>
        <span class="usuario-activo"><?= $nombreUsuario ?> · <?= htmlspecialchars($etiquetaRol, ENT_QUOTES, 'UTF-8') ?></span>
        <form action="../procesos/logout.php" method="post">
            <button class="boton boton-secundario" type="submit">Cerrar sesión</button>
        </form>
    </nav>
</header>
