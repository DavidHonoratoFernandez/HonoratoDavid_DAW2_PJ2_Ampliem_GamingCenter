<?php

require_once __DIR__ . '/../config/sesion.php';

requerirRol(['admin', 'gerente', 'gamemaster']);

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/usuario_activo.php';
require_once __DIR__ . '/../consultas/obtener_zonas_del_local.php';
require_once __DIR__ . '/../consultas/obtener_salas_para_historial.php';
require_once __DIR__ . '/../consultas/obtener_modulos_para_historial.php';
require_once __DIR__ . '/../consultas/contar_registros_historial.php';
require_once __DIR__ . '/../consultas/obtener_registros_historial.php';

if (!usuarioSesionActivo($conexion)) {
    cerrarSesionPorCuentaNoDisponible();
}

$idSala = filter_input(INPUT_GET, 'sala', FILTER_VALIDATE_INT);
$idZona = filter_input(INPUT_GET, 'zona', FILTER_VALIDATE_INT);
$idModulo = filter_input(INPUT_GET, 'modulo', FILTER_VALIDATE_INT);
$tipoRecibido = $_GET['tipo'] ?? 'ocupaciones';
$tipo = is_string($tipoRecibido) && in_array($tipoRecibido, ['ocupaciones', 'reservas'], true)
    ? $tipoRecibido
    : 'ocupaciones';
$gamemasterRecibido = $_GET['gamemaster'] ?? '';
$gamemasterEliminado = $gamemasterRecibido === 'eliminado';
$idGamemaster = is_string($gamemasterRecibido) && ctype_digit($gamemasterRecibido)
    ? (int) $gamemasterRecibido
    : null;
$estadoRecibido = $_GET['estado'] ?? '';
$estadosValidos = $tipo === 'reservas'
    ? ['pendiente', 'en_curso', 'completada', 'cancelada']
    : ['en_curso', 'completada'];
$estado = is_string($estadoRecibido) && in_array($estadoRecibido, $estadosValidos, true)
    ? $estadoRecibido
    : '';
$fechaDesde = trim((string) ($_GET['desde'] ?? ''));
$fechaHasta = trim((string) ($_GET['hasta'] ?? ''));
$pagina = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT);
$pagina = $pagina !== false && $pagina !== null && $pagina > 0 ? $pagina : 1;
$errorFiltros = false;

foreach (['desde' => $fechaDesde, 'hasta' => $fechaHasta] as $nombre => $fecha) {
    if ($fecha !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !checkdate((int) substr($fecha, 5, 2), (int) substr($fecha, 8, 2), (int) substr($fecha, 0, 4)))) {
        $errorFiltros = true;
    }
}

if ($idSala === false || $idSala < 1) {
    $idSala = null;
}
if ($idZona === false || $idZona === null || $idZona < 1) {
    $idZona = null;
}
if ($idModulo === false || $idModulo < 1) {
    $idModulo = null;
}
if ($idGamemaster !== null && $idGamemaster < 1) {
    $idGamemaster = null;
}
if ($fechaDesde !== '' && $fechaHasta !== '' && $fechaDesde > $fechaHasta) {
    $errorFiltros = true;
}

$zonasArchivadas = obtenerZonasDelLocal($conexion);
$zonas = [];
foreach ($zonasArchivadas as $zona) {
    $zonas[(int) $zona['id_zona']] = $zona['nombre'];
}
$salas = obtenerSalasParaHistorial($conexion);
$modulos = obtenerModulosParaHistorial($conexion);
$gamemasters = $conexion->query(
    'SELECT id_gamemaster, username, nombre, apellido
     FROM gamemasters
     ORDER BY nombre, apellido, username'
)->fetchAll();
$totalRegistros = contarRegistrosHistorial(
    $conexion,
    $tipo,
    $idZona,
    $idSala,
    $idModulo,
    $idGamemaster,
    $gamemasterEliminado,
    $estado,
    $fechaDesde,
    $fechaHasta,
    $errorFiltros
);
$registrosPorPagina = 50;
$totalPaginas = max(1, (int) ceil($totalRegistros / $registrosPorPagina));
$pagina = min($pagina, $totalPaginas);
$desplazamiento = ($pagina - 1) * $registrosPorPagina;

$registros = obtenerRegistrosHistorial(
    $conexion,
    $tipo,
    $idZona,
    $idSala,
    $idModulo,
    $idGamemaster,
    $gamemasterEliminado,
    $estado,
    $fechaDesde,
    $fechaHasta,
    $errorFiltros,
    $registrosPorPagina,
    $desplazamiento
);

$parametrosPagina = [];
$parametrosPagina['tipo'] = $tipo;
if ($idSala !== null) {
    $parametrosPagina['sala'] = $idSala;
}
if ($idZona !== null) {
    $parametrosPagina['zona'] = $idZona;
}
if ($idModulo !== null) {
    $parametrosPagina['modulo'] = $idModulo;
}
if ($gamemasterEliminado) {
    $parametrosPagina['gamemaster'] = 'eliminado';
} elseif ($idGamemaster !== null) {
    $parametrosPagina['gamemaster'] = $idGamemaster;
}
if ($estado !== '') {
    $parametrosPagina['estado'] = $estado;
}
if ($fechaDesde !== '') {
    $parametrosPagina['desde'] = $fechaDesde;
}
if ($fechaHasta !== '') {
    $parametrosPagina['hasta'] = $fechaHasta;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#050b1b">
    <title>Historial de actividad | Mario DAW World</title>
    <link rel="icon" type="image/png" href="../logo/logo.png">
    <link rel="stylesheet" href="../estilos/css/estilos.css?v=20261213-tablas-adaptables">
</head>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/header.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <p class="etiqueta">CONSULTA DE ACTIVIDAD</p>
                <h1>Historial de actividad</h1>
                <p class="texto-secundario">Consulta ocupaciones y reservas, incluso si se eliminó el usuario o el módulo.</p>
            </div>
        </header>

        <?php if ($errorFiltros) { ?>
            <p class="aviso aviso-error" role="alert">Revisa el formato de las fechas y asegúrate de que la fecha inicial no sea posterior a la final.</p>
        <?php } ?>

        <?php require __DIR__ . '/filtros/filtro_historial.php'; ?>

        <p class="texto-secundario"><?= $totalRegistros ?> resultado(s). Se muestran 50 por página.</p>

        <?php if (!$registros) { ?>
            <p class="bloque sin-resultados">No hay registros para los filtros seleccionados.</p>
        <?php } else { ?>
            <div class="tabla-desplazable">
                <table class="tabla-datos">
                    <thead>
                        <tr>
                            <th scope="col">Fecha de entrada</th>
                            <th scope="col">Fecha de salida / fin</th>
                            <th scope="col">Registro</th>
                            <th scope="col">Estado</th>
                            <th scope="col">Zona</th>
                            <th scope="col">Sala</th>
                            <th scope="col">Módulo</th>
                            <th scope="col">Tipo</th>
                            <th scope="col">Jugadores</th>
                            <th scope="col">Gamemaster</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($registros as $registro) { ?>
                            <tr>
                                <td><?= date('d/m/Y H:i', strtotime($registro['fecha_inicio'])) ?></td>
                                <td><?= $registro['fecha_fin'] === null ? 'En curso' : date('d/m/Y H:i', strtotime($registro['fecha_fin'])) ?></td>
                                <td><?= htmlspecialchars($registro['tipo_registro'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($registro['estado'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>Zona <?= htmlspecialchars($registro['zona'] ?? 'No disponible', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($registro['sala'] ?? 'No disponible', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($registro['modulo'] ?? 'Módulo eliminado', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($registro['tipo_modulo'] ?? 'No disponible', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int) $registro['num_jugadores'] ?></td>
                                <td><?= htmlspecialchars(trim($registro['gamemaster_nombre'] . ' ' . $registro['gamemaster_apellido']), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <?php if ($totalPaginas > 1) { ?>
                <nav class="navegacion" aria-label="Paginación del historial">
                    <?php if ($pagina > 1) { ?>
                        <a href="?<?= htmlspecialchars(http_build_query($parametrosPagina + ['pagina' => $pagina - 1]), ENT_QUOTES, 'UTF-8') ?>">Anterior</a>
                    <?php } ?>
                    <span class="usuario-activo">Página <?= $pagina ?> de <?= $totalPaginas ?></span>
                    <?php if ($pagina < $totalPaginas) { ?>
                        <a href="?<?= htmlspecialchars(http_build_query($parametrosPagina + ['pagina' => $pagina + 1]), ENT_QUOTES, 'UTF-8') ?>">Siguiente</a>
                    <?php } ?>
                </nav>
            <?php } ?>
        <?php } ?>
    </main>
    <script src="../estilos/js/app.js?v=20261112-filtros" defer></script>
</body>
</html>
