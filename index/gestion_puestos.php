<?php

require_once __DIR__ . '/../config/sesion.php';

requerirRol(['admin', 'gamemaster', 'mantenimiento']);

require_once __DIR__ . '/../config/limites.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/usuario_activo.php';
require_once __DIR__ . '/../consultas/obtener_puestos_gestion.php';

if (!usuarioSesionActivo($conexion)) {
    cerrarSesionPorCuentaNoDisponible();
}

$tiposValidos = ['PC', 'CONSOLA', 'SIMULADOR', 'VR'];
$estadosValidos = ['operativo', 'averiado'];
$tipoRecibido = $_GET['tipo'] ?? '';
$tipoFiltro = is_string($tipoRecibido) && in_array($tipoRecibido, $tiposValidos, true)
    ? $tipoRecibido
    : null;
$estadoRecibido = $_GET['estado'] ?? '';
$estadoFiltro = is_string($estadoRecibido) && in_array($estadoRecibido, $estadosValidos, true)
    ? $estadoRecibido
    : null;
$idModuloRecibido = filter_input(INPUT_GET, 'id_modulo', FILTER_VALIDATE_INT);
$idModuloFiltro = $idModuloRecibido !== false && $idModuloRecibido !== null && $idModuloRecibido > 0
    ? $idModuloRecibido
    : null;
$sinAsignar = ($_GET['sin_asignar'] ?? '') === '1';
if ($sinAsignar) {
    $idModuloFiltro = null;
}

$puestos = obtenerPuestosGestion($conexion, $tipoFiltro, $estadoFiltro, $idModuloFiltro, $sinAsignar);
$modulos = $conexion->query(
    'SELECT m.id_modulo, m.codigo, m.activo, s.nombre AS sala, z.nombre AS zona
     FROM modulos AS m
     INNER JOIN salas AS s ON s.id_sala = m.id_sala
     INNER JOIN zonas AS z ON z.id_zona = s.id_zona
     ORDER BY z.nombre, s.nombre, m.codigo'
)->fetchAll();

$mensajes = [
    'puesto_creado' => ['correcto', 'El puesto se añadió al inventario.'],
    'puesto_actualizado' => ['correcto', 'La asignación del puesto se actualizó.'],
    'puesto_eliminado' => ['correcto', 'El puesto se eliminó del inventario.'],
    'puesto_averiado' => ['correcto', 'El puesto quedó averiado y volvió al inventario.'],
    'puesto_reparado' => ['correcto', 'El puesto está operativo y disponible en el inventario.'],
    'datos_invalidos' => ['error', 'Revisa los datos del puesto.'],
    'duplicado' => ['error', 'Ya existe un puesto con ese código.'],
    'no_encontrado' => ['error', 'No se encontró el puesto solicitado.'],
    'puesto_asignado' => ['error', 'Primero quita el puesto del módulo antes de eliminarlo.'],
    'puesto_no_operativo' => ['error', 'Solo se pueden asignar puestos operativos.'],
    'puesto_modificado' => ['error', 'El puesto cambió durante la operación. Actualiza la página e inténtalo de nuevo.'],
    'estado_puesto_invalido' => ['error', 'El estado del puesto ya no permite esa operación. Actualiza la página.'],
    'modulo_no_disponible' => ['error', 'El módulo no existe o no está operativo.'],
    'limite_fisico' => ['error', 'El límite físico es de ' . MAX_PUESTOS_POR_MODULO . ' puestos por módulo.'],
    'demanda_puestos' => ['error', 'No se puede retirar ese puesto: la ocupación abierta o una reserva futura necesita esa capacidad.'],
    'error_bd' => ['error', 'No se pudo completar la operación. El error quedó registrado para su revisión.'],
];
$mensajeActual = $mensajes[(string) ($_GET['resultado'] ?? '')] ?? null;
$esAdmin = $_SESSION['usuario']['rol'] === 'admin';
$esGamemaster = $_SESSION['usuario']['rol'] === 'gamemaster';
$puedeAsignar = $esAdmin || $esGamemaster;
$puedeActualizarEstado = $esAdmin || $_SESSION['usuario']['rol'] === 'mantenimiento';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#050b1b">
    <title>Inventario de puestos | Mario DAW World</title>
    <link rel="icon" type="image/png" href="../logo/logo.png">
    <link rel="stylesheet" href="../estilos/css/estilos.css?v=20261210-filtros-izquierda">
</head>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/header.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <p class="etiqueta">INVENTARIO</p>
                <h1>Gestión de puestos</h1>
                <p class="texto-secundario">Asigna equipos operativos a módulos y registra reparaciones.</p>
            </div>
        </header>

        <?php if ($mensajeActual !== null) { ?>
            <p class="aviso aviso-<?= $mensajeActual[0] ?>" role="status"><?= htmlspecialchars($mensajeActual[1], ENT_QUOTES, 'UTF-8') ?></p>
        <?php } ?>

        <?php if ($esAdmin) { ?>
            <section class="bloque">
                <div class="titulo-seccion">
                    <div><p class="etiqueta">NUEVO EQUIPO</p><h2>Añadir puesto al inventario</h2></div>
                </div>
                <form class="formulario-gestion formulario-creacion" action="../procesos/guardar_puesto.php" method="post">
                    <input type="hidden" name="accion" value="crear">
                    <div class="campo">
                        <label for="codigo-puesto-nuevo">Código</label>
                        <input id="codigo-puesto-nuevo" name="codigo" maxlength="20" pattern="[A-Za-z0-9][A-Za-z0-9._-]{0,19}">
                    </div>
                    <div class="campo">
                        <label for="tipo-puesto-nuevo">Tipo</label>
                        <select id="tipo-puesto-nuevo" name="tipo">
                            <option value="" selected disabled>Selecciona un tipo</option>
                            <?php foreach ($tiposValidos as $tipo) { ?>
                                <option value="<?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <button class="boton boton-principal" type="submit">Añadir puesto</button>
                </form>
            </section>
        <?php } ?>

        <section class="bloque">
            <div class="titulo-seccion">
                <div><p class="etiqueta">EQUIPOS REGISTRADOS</p><h2>Puestos de juego</h2></div>
                <span class="texto-secundario"><?= count($puestos) ?> resultado(s)</span>
            </div>

            <form class="bloque filtros filtro-puestos" action="gestion_puestos.php" method="get">
                <div class="campo">
                    <label for="filtro-tipo-puesto">Tipo</label>
                    <select id="filtro-tipo-puesto" name="tipo">
                        <option value="">Todos</option>
                        <?php foreach ($tiposValidos as $tipo) { ?>
                            <option value="<?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>" <?= $tipoFiltro === $tipo ? 'selected' : '' ?>>
                                <?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="campo">
                    <label for="filtro-estado-puesto">Estado</label>
                    <select id="filtro-estado-puesto" name="estado">
                        <option value="">Todos</option>
                        <?php foreach ($estadosValidos as $estado) { ?>
                            <option value="<?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?>" <?= $estadoFiltro === $estado ? 'selected' : '' ?>>
                                <?= htmlspecialchars(ucfirst($estado), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="campo">
                    <label for="filtro-modulo-puesto">Módulo</label>
                    <select id="filtro-modulo-puesto" name="id_modulo" <?= $sinAsignar ? 'disabled' : '' ?>>
                        <option value="">Todos los módulos</option>
                        <?php foreach ($modulos as $modulo) { ?>
                            <option value="<?= (int) $modulo['id_modulo'] ?>" <?= $idModuloFiltro === (int) $modulo['id_modulo'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($modulo['zona'] . ' · ' . $modulo['sala'] . ' · ' . $modulo['codigo'], ENT_QUOTES, 'UTF-8') ?>
                                <?= (int) $modulo['activo'] === 1 ? '' : ' (archivado)' ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <label class="opcion-filtro">
                    <input type="checkbox" name="sin_asignar" value="1" <?= $sinAsignar ? 'checked' : '' ?>>
                    Solo sin asignar
                </label>
                <div class="acciones-filtro">
                    <button class="boton boton-filtrar" type="submit">Filtrar</button>
                    <a class="boton boton-limpiar" href="gestion_puestos.php">Limpiar filtros</a>
                </div>
            </form>

            <?php if (!$puestos) { ?>
                <p class="sin-resultados">No hay puestos que coincidan con los filtros.</p>
            <?php } else { ?>
                <div class="tabla-desplazable">
                    <table class="tabla-datos tabla-gestion tabla-puestos">
                        <thead>
                            <tr>
                                <th scope="col">Código</th>
                                <th scope="col">Tipo</th>
                                <th scope="col">Estado</th>
                                <th scope="col">Módulo</th>
                                <?php if ($puedeAsignar) { ?><th scope="col">Asignación</th><?php } ?>
                                <?php if ($puedeActualizarEstado) { ?><th scope="col">Acciones</th><?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($puestos as $puesto) { ?>
                                <?php
                                $idPuesto = (int) $puesto['id_puesto'];
                                $idModuloActual = $puesto['id_modulo'] === null ? null : (int) $puesto['id_modulo'];
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($puesto['codigo'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($puesto['tipo'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars(ucfirst($puesto['estado']), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <?php if ($idModuloActual === null) { ?>
                                            Inventario
                                        <?php } else { ?>
                                            <?= htmlspecialchars($puesto['zona'] . ' · ' . $puesto['sala'] . ' · ' . $puesto['codigo_modulo'], ENT_QUOTES, 'UTF-8') ?>
                                            <?php if ($puesto['capacidad_base'] !== null) { ?>
                                                <span class="texto-secundario">(base: <?= (int) $puesto['capacidad_base'] ?>)</span>
                                            <?php } ?>
                                        <?php } ?>
                                    </td>
                                    <?php if ($puedeAsignar) { ?>
                                        <td>
                                            <?php if ($puesto['estado'] === 'operativo') { ?>
                                                <form class="formulario-puesto" action="../procesos/guardar_puesto.php" method="post" data-puesto="<?= htmlspecialchars($puesto['codigo'], ENT_QUOTES, 'UTF-8') ?>" data-confirmacion="¿Confirmas cambiar la asignación del puesto <?= htmlspecialchars($puesto['codigo'], ENT_QUOTES, 'UTF-8') ?>?" onsubmit="var selector = this.elements.id_modulo; this.dataset.confirmacion = '¿Confirmas cambiar el puesto ' + this.dataset.puesto + ' al destino ' + selector.options[selector.selectedIndex].text + '?'; return confirmarEnvio(this, event)">
                                                    <input type="hidden" name="accion" value="asignar">
                                                    <input type="hidden" name="id_puesto" value="<?= $idPuesto ?>">
                                                    <label class="solo-lectura" for="modulo-puesto-<?= $idPuesto ?>">Asignar a módulo</label>
                                                    <select id="modulo-puesto-<?= $idPuesto ?>" name="id_modulo">
                                                        <option value="">Inventario / sin asignar</option>
                                                        <?php foreach ($modulos as $modulo) { ?>
                                                            <?php if ((int) $modulo['activo'] === 1 || (int) $modulo['id_modulo'] === $idModuloActual) { ?>
                                                                <option value="<?= (int) $modulo['id_modulo'] ?>" <?= (int) $modulo['id_modulo'] === $idModuloActual ? 'selected' : '' ?>>
                                                                    <?= htmlspecialchars($modulo['zona'] . ' · ' . $modulo['sala'] . ' · ' . $modulo['codigo'], ENT_QUOTES, 'UTF-8') ?>
                                                                    <?= (int) $modulo['activo'] === 1 ? '' : ' (archivado)' ?>
                                                                </option>
                                                            <?php } ?>
                                                        <?php } ?>
                                                    </select>
                                                    <button class="boton boton-secundario" type="submit">Guardar</button>
                                                </form>
                                            <?php } else { ?>
                                                No asignable hasta repararlo
                                            <?php } ?>
                                        </td>
                                    <?php } ?>
                                    <?php if ($puedeActualizarEstado) { ?>
                                    <td class="acciones-estructura-local">
                                        <?php if ($puesto['estado'] === 'operativo') { ?>
                                            <form class="formulario-estado" action="../procesos/actualizar_estado_puesto.php" method="post" data-confirmacion="El puesto volverá al inventario. ¿Confirmas que está averiado?" onsubmit="return confirmarEnvio(this, event)">
                                                <input type="hidden" name="id_puesto" value="<?= $idPuesto ?>">
                                                <input type="hidden" name="accion" value="averiar">
                                                <button class="boton boton-peligro" type="submit">Marcar averiado</button>
                                            </form>
                                        <?php } else { ?>
                                            <form class="formulario-estado" action="../procesos/actualizar_estado_puesto.php" method="post" data-confirmacion="El puesto reparado quedará operativo en el inventario. ¿Confirmas la reparación?" onsubmit="return confirmarEnvio(this, event)">
                                                <input type="hidden" name="id_puesto" value="<?= $idPuesto ?>">
                                                <input type="hidden" name="accion" value="reparar">
                                                <button class="boton boton-secundario" type="submit">Marcar reparado</button>
                                            </form>
                                        <?php } ?>
                                        <?php if ($esAdmin && $idModuloActual === null) { ?>
                                            <form class="formulario-estado" action="../procesos/guardar_puesto.php" method="post" data-confirmacion="Se eliminará este puesto del inventario. Esta acción no se puede deshacer." onsubmit="return confirmarEnvio(this, event)">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id_puesto" value="<?= $idPuesto ?>">
                                                <button class="boton boton-peligro" type="submit">Eliminar</button>
                                            </form>
                                        <?php } ?>
                                    </td>
                                    <?php } ?>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
    <script src="../estilos/js/app.js?v=20261210-inventario" defer></script>
</body>
</html>
