<?php

require_once __DIR__ . '/../config/sesion.php';

requerirRol(['gamemaster']);

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/usuario_activo.php';
require_once __DIR__ . '/../consultas/obtener_resumen_disponibilidad_activa.php';
require_once __DIR__ . '/../consultas/obtener_resumen_salas_activas.php';
require_once __DIR__ . '/../consultas/obtener_modulos_operativos.php';
require_once __DIR__ . '/../consultas/obtener_modulos_reservables.php';
require_once __DIR__ . '/../consultas/obtener_reservas_gamemaster.php';

if (!usuarioSesionActivo($conexion)) {
    cerrarSesionPorCuentaNoDisponible();
}

$idGamemaster = (int) $_SESSION['usuario']['id_gamemaster'];
$idSalaFiltro = filter_input(INPUT_GET, 'sala', FILTER_VALIDATE_INT);
$idZonaFiltro = filter_input(INPUT_GET, 'zona', FILTER_VALIDATE_INT);
$estadoFiltro = (string) ($_GET['estado'] ?? 'todos');
if (!in_array($estadoFiltro, ['todos', 'libres', 'ocupados', 'reservados'], true)) {
    $estadoFiltro = 'todos';
}

$salas = obtenerResumenSalasActivas($conexion);

$zonas = [];
$resumenZonas = [];
foreach ($salas as $sala) {
    $idZona = (int) $sala['id_zona'];
    $zonas[$idZona] = $sala['zona'];
    if (!isset($resumenZonas[$idZona])) {
        $resumenZonas[$idZona] = [
            'nombre' => $sala['zona'],
            'salas' => 0,
            'modulos_totales' => 0,
            'modulos_libres' => 0,
            'modulos_ocupados' => 0,
            'modulos_reservados' => 0,
            'capacidad_total' => 0,
        ];
    }
    $resumenZonas[$idZona]['salas']++;
    $resumenZonas[$idZona]['modulos_totales'] += (int) $sala['modulos_totales'];
    $resumenZonas[$idZona]['modulos_libres'] += (int) $sala['modulos_libres'];
    $resumenZonas[$idZona]['modulos_ocupados'] += (int) $sala['modulos_ocupados'];
    $resumenZonas[$idZona]['modulos_reservados'] += (int) $sala['modulos_reservados'];
    $resumenZonas[$idZona]['capacidad_total'] += (int) $sala['capacidad_total'];
}

$resumenDisponibilidad = obtenerResumenDisponibilidadActiva($conexion);
$modulosTotales = (int) $resumenDisponibilidad['modulos_totales'];
$modulosLibres = (int) $resumenDisponibilidad['modulos_libres'];
$modulosOcupados = (int) $resumenDisponibilidad['modulos_ocupados'];
$modulosReservados = (int) $resumenDisponibilidad['modulos_reservados'];
$idSalaConsulta = $idSalaFiltro !== false && $idSalaFiltro !== null && $idSalaFiltro > 0
    ? $idSalaFiltro
    : null;
$idZonaConsulta = $idZonaFiltro !== false && $idZonaFiltro !== null && $idZonaFiltro > 0
    ? $idZonaFiltro
    : null;
$modulos = obtenerModulosOperativos($conexion, $idSalaConsulta, $idZonaConsulta, $estadoFiltro);
$modulosReservables = obtenerModulosReservables($conexion);
$reservasGamemaster = obtenerReservasGamemaster($conexion, $idGamemaster);
$fechaMinimaReserva = date('Y-m-d');

$modulosPorZona = [];
foreach ($salas as $sala) {
    $idZona = (int) $sala['id_zona'];
    $nombreSala = $sala['nombre'];
    $modulosPorZona[$idZona]['nombre'] = $sala['zona'];
    $modulosPorZona[$idZona]['salas'][$nombreSala] = [];
}
foreach ($modulos as $modulo) {
    $idZona = (int) $modulo['id_zona'];
    $modulosPorZona[$idZona]['nombre'] = $modulo['zona'];
    $modulosPorZona[$idZona]['salas'][$modulo['sala']][] = $modulo;
}

$mensajes = [
    'ocupacion_ok' => ['correcto', 'Módulo ocupado correctamente.'],
    'liberacion_ok' => ['correcto', 'Módulo liberado correctamente.'],
    'capacidad' => ['error', 'El número de jugadores debe estar entre 1 y la capacidad del módulo.'],
    'modulo_ocupado' => ['error', 'Ese módulo ya está ocupado. Actualiza el panel para ver su estado.'],
    'ocupacion_no_encontrada' => ['error', 'No se encontró el módulo seleccionado.'],
    'no_es_responsable' => ['error', 'Solo el gamemaster que inició la ocupación puede liberar el módulo.'],
    'ocupacion_cerrada' => ['error', 'La ocupación ya se había liberado. Actualiza el panel.'],
    'reserva_inminente' => ['error', 'No puedes ocupar el módulo: hay una reserva en curso o que empieza en los próximos 15 minutos.'],
    'reserva_creada' => ['correcto', 'La reserva se creó correctamente.'],
    'reserva_cancelada' => ['correcto', 'La reserva se canceló correctamente.'],
    'reserva_datos_invalidos' => ['error', 'Revisa el módulo, la fecha, la hora, la duración y el número de jugadores.'],
    'reserva_fecha_pasada' => ['error', 'La fecha y hora de inicio deben ser futuras.'],
    'reserva_modulo_no_disponible' => ['error', 'El módulo no existe o no está operativo.'],
    'reserva_capacidad' => ['error', 'Los jugadores superan el número de puestos operativos del módulo.'],
    'reserva_solapada' => ['error', 'El módulo ya tiene una reserva activa que coincide con ese horario.'],
    'reserva_no_cancelable' => ['error', 'No se encontró una reserva activa tuya que todavía se pueda cancelar.'],
    'solicitud_invalida' => ['error', 'La solicitud no es válida o ha caducado. Recarga la página e inténtalo de nuevo.'],
    'error_bd' => ['error', 'No se pudo completar la operación. El error quedó registrado para su revisión.'],
];
$mensajeActual = $mensajes[(string) ($_GET['resultado'] ?? '')] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#050b1b">
    <title>Salas y ocupaciones | Mario DAW World</title>
    <link rel="icon" type="image/png" href="../logo/logo.png">
    <link rel="stylesheet" href="../estilos/css/estilos.css?v=20261211-reservas">
</head>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/header.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <p class="etiqueta">ESTADO EN TIEMPO REAL</p>
                <h1>Salas y módulos</h1>
                <p class="texto-secundario">Ocupa un módulo cuando llegue el grupo y libéralo cuando se marche.</p>
            </div>
        </header>

        <?php if ($mensajeActual !== null) { ?>
            <p class="aviso aviso-<?= $mensajeActual[0] ?>" role="status"><?= htmlspecialchars($mensajeActual[1], ENT_QUOTES, 'UTF-8') ?></p>
        <?php } ?>

        <section class="resumen" aria-label="Resumen de disponibilidad">
            <div class="dato-resumen"><span>Módulos en total</span><strong><?= $modulosTotales ?></strong></div>
            <div class="dato-resumen"><span>Libres</span><strong><?= $modulosLibres ?></strong></div>
            <div class="dato-resumen"><span>Ocupados</span><strong><?= $modulosOcupados ?></strong></div>
            <div class="dato-resumen"><span>Reservados</span><strong><?= $modulosReservados ?></strong></div>
        </section>

        <section class="bloque">
            <div class="titulo-seccion">
                <div><p class="etiqueta">PLANIFICACIÓN</p><h2>Reservar un módulo</h2></div>
            </div>
            <?php if (!$modulosReservables) { ?>
                <p class="sin-resultados">No hay módulos con puestos operativos disponibles para reservar.</p>
            <?php } else { ?>
                <form class="formulario-reserva" action="../procesos/reservar.php" method="post">
                    <div class="campo">
                        <label for="reserva-modulo">Módulo</label>
                        <select id="reserva-modulo" name="id_modulo" required>
                            <option value="" selected disabled>Selecciona un módulo</option>
                            <?php foreach ($modulosReservables as $moduloReservable) { ?>
                                <option value="<?= (int) $moduloReservable['id_modulo'] ?>">
                                    <?= htmlspecialchars($moduloReservable['zona'] . ' · ' . $moduloReservable['sala'] . ' · ' . $moduloReservable['codigo'] . ' · ' . $moduloReservable['capacidad'] . ' puestos', ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="reserva-fecha">Fecha</label>
                        <input id="reserva-fecha" name="fecha" type="date" min="<?= htmlspecialchars($fechaMinimaReserva, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="campo">
                        <label for="reserva-hora">Hora de inicio</label>
                        <input id="reserva-hora" name="hora_inicio" type="time" required>
                    </div>
                    <div class="campo">
                        <label for="reserva-duracion">Duración</label>
                        <select id="reserva-duracion" name="duracion" required>
                            <?php foreach ([30, 60, 90, 120, 180, 240, 300, 360, 420, 480] as $duracion) { ?>
                                <option value="<?= $duracion ?>" <?= $duracion === 120 ? 'selected' : '' ?>>
                                    <?= $duracion < 60 ? $duracion . ' min' : intdiv($duracion, 60) . ' h' . ($duracion % 60 ? ' 30 min' : '') ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="reserva-jugadores">Jugadores</label>
                        <input id="reserva-jugadores" name="num_jugadores" type="number" min="1" max="255" value="1" required>
                    </div>
                    <button class="boton boton-principal" type="submit">Crear reserva</button>
                </form>
                <p class="texto-secundario">Puedes elegir cualquier hora futura; la duración se selecciona en incrementos de 30 minutos. Las reservas futuras no interrumpen una ocupación abierta, pero sí se comprueba que no se solapen con otras reservas.</p>
            <?php } ?>
        </section>

        <section class="bloque">
            <div class="titulo-seccion">
                <div><p class="etiqueta">MIS RESERVAS</p><h2>Próximas y en curso</h2></div>
                <span class="texto-secundario"><?= count($reservasGamemaster) ?> reserva(s)</span>
            </div>
            <?php if (!$reservasGamemaster) { ?>
                <p class="sin-resultados">No tienes reservas próximas o en curso.</p>
            <?php } else { ?>
                <div class="tabla-desplazable">
                    <table class="tabla-datos">
                        <thead>
                            <tr><th scope="col">Estado</th><th scope="col">Zona y sala</th><th scope="col">Módulo</th><th scope="col">Inicio</th><th scope="col">Fin</th><th scope="col">Jugadores</th><th scope="col">Acción</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservasGamemaster as $reserva) { ?>
                                <tr>
                                    <td><?= htmlspecialchars($reserva['estado_derivado'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars(trim(($reserva['zona'] ?? '') . ' · ' . ($reserva['sala'] ?? ''), ' ·'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($reserva['codigo_modulo'] ?? 'Módulo eliminado', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($reserva['fecha_inicio'])) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($reserva['fecha_fin'])) ?></td>
                                    <td><?= (int) $reserva['num_jugadores'] ?></td>
                                    <td>
                                        <form class="formulario-estado" action="../procesos/cancelar_reserva.php" method="post" data-confirmacion="¿Quieres cancelar esta reserva?" onsubmit="return confirmarEnvio(this, event)">
                                            <input type="hidden" name="id_reserva" value="<?= (int) $reserva['id_reserva'] ?>">
                                            <button class="boton boton-peligro" type="submit">Cancelar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>

        <?php require __DIR__ . '/filtros/filtro_modulos.php'; ?>
        <p class="texto-secundario" data-conteo-modulos aria-live="polite"></p>

        <?php if (!$modulosPorZona) { ?>
            <p class="bloque sin-resultados">No hay módulos que coincidan con estos filtros.</p>
        <?php } else { ?>
            <div class="zonas-distribucion">
                <?php foreach ($modulosPorZona as $idZona => $datosZona) { ?>
                    <?php $resumenZona = $resumenZonas[$idZona]; ?>
                    <section class="zona-distribucion" data-zona-distribucion="<?= (int) $idZona ?>">
                        <header class="encabezado-zona">
                            <div>
                                <p class="etiqueta">DISTRIBUCIÓN DEL LOCAL</p>
                                <h2>Zona <?= htmlspecialchars($datosZona['nombre'], ENT_QUOTES, 'UTF-8') ?></h2>
                            </div>
                            <div class="resumen-zona">
                                <span><?= (int) $resumenZona['salas'] ?> salas</span>
                                <span><?= (int) $resumenZona['modulos_totales'] ?> módulos</span>
                                <span><?= (int) $resumenZona['modulos_libres'] ?> libres</span>
                                <span><?= (int) $resumenZona['modulos_ocupados'] ?> ocupados</span>
                                <span><?= (int) $resumenZona['modulos_reservados'] ?> reservados</span>
                            </div>
                        </header>
                        <div class="rejilla-salas">
                            <?php foreach ($datosZona['salas'] as $nombreSala => $listaModulos) { ?>
                                <?php
                                $datosSala = null;
                                foreach ($salas as $sala) {
                                    if ($sala['nombre'] === $nombreSala) {
                                        $datosSala = $sala;
                                        break;
                                    }
                                }
                                ?>
                                <section class="tarjeta-sala" aria-label="<?= htmlspecialchars($nombreSala, ENT_QUOTES, 'UTF-8') ?>" data-tarjeta-sala data-zona-sala="<?= (int) $idZona ?>">
                                    <header class="encabezado-sala">
                                        <h3><?= htmlspecialchars($nombreSala, ENT_QUOTES, 'UTF-8') ?></h3>
                                        <?php if ($datosSala !== null) { ?>
                                            <span class="texto-secundario">
                                                <?= (int) $datosSala['modulos_libres'] ?> libres ·
                                                <?= (int) $datosSala['modulos_ocupados'] ?> ocupados ·
                                                <?= (int) $datosSala['modulos_reservados'] ?> reservados ·
                                                capacidad <?= (int) $datosSala['capacidad_total'] ?>
                                            </span>
                                        <?php } ?>
                                    </header>
                                    <?php if ($datosSala !== null && $datosSala['imagen'] !== null) { ?>
                                        <img class="imagen-sala-panel" src="../<?= htmlspecialchars($datosSala['imagen'], ENT_QUOTES, 'UTF-8') ?>" alt="Imagen de <?= htmlspecialchars($nombreSala, ENT_QUOTES, 'UTF-8') ?>">
                                    <?php } ?>
                                    <div class="rejilla-modulos">
                                        <?php if (!$listaModulos) { ?>
                                            <p class="texto-secundario">Esta sala todavía no tiene módulos activos.</p>
                                        <?php } ?>
                                        <?php foreach ($listaModulos as $modulo) { ?>
                                <?php $estadoDisponibilidad = $modulo['estado_disponibilidad']; ?>
                                <?php $ocupado = $estadoDisponibilidad === 'ocupado'; ?>
                                <article class="tarjeta-modulo" data-modulo-sala="<?= (int) $modulo['id_sala'] ?>" data-modulo-zona="<?= (int) $idZona ?>" data-modulo-estado="<?= htmlspecialchars($estadoDisponibilidad, ENT_QUOTES, 'UTF-8') ?>">
                                    <div class="encabezado-sala">
                                        <h3>Módulo <?= htmlspecialchars($modulo['codigo'], ENT_QUOTES, 'UTF-8') ?></h3>
                                        <span class="estado estado-<?= htmlspecialchars($estadoDisponibilidad, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars(ucfirst($estadoDisponibilidad), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>
                                    <p class="texto-secundario">
                                        <?= htmlspecialchars($modulo['tipo_modulo'], ENT_QUOTES, 'UTF-8') ?>
                                        · <?= (int) $modulo['capacidad'] ?> puestos operativos
                                        de <?= (int) $modulo['capacidad_maxima'] ?> máximos
                                    </p>

                                    <?php if ($modulo['id_ocupacion'] !== null) { ?>
                                        <p>
                                            <?= (int) $modulo['num_jugadores'] ?> jugador(es)
                                            · desde <?= date('d/m/Y H:i', strtotime($modulo['fecha_inicio'])) ?>
                                        </p>
                                        <p class="texto-secundario">
                                            Responsable:
                                            <?= htmlspecialchars($modulo['responsable_nombre'] . ' ' . $modulo['responsable_apellido'], ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                        <?php if ((int) $modulo['responsable_id'] === $idGamemaster) { ?>
                                            <form class="formulario-salida" action="../procesos/liberar.php" method="post" data-confirmacion="¿Confirmas que el grupo ha salido y quieres liberar este módulo?" onsubmit="return confirmarEnvio(this, event)">
                                                <input type="hidden" name="id_ocupacion" value="<?= (int) $modulo['id_ocupacion'] ?>">
                                                <button class="boton boton-peligro" type="submit">Liberar módulo</button>
                                            </form>
                                        <?php } ?>
                                    <?php } elseif ($estadoDisponibilidad === 'ocupado') { ?>
                                        <p class="texto-secundario">Hay una reserva en curso hasta <?= date('d/m/Y H:i', strtotime($modulo['reserva_en_curso_fin'])) ?>.</p>
                                    <?php } elseif ($estadoDisponibilidad === 'reservado') { ?>
                                        <p class="texto-secundario">Próxima reserva: <?= date('d/m/Y H:i', strtotime($modulo['proxima_reserva_inicio'])) ?>.</p>
                                    <?php } ?>

                                    <?php if (!$ocupado && (int) $modulo['capacidad'] === 0) { ?>
                                        <p class="texto-secundario">Este módulo todavía no tiene puestos operativos asignados.</p>
                                    <?php } elseif (!$ocupado) { ?>
                                        <form class="formulario-ocupacion" action="../procesos/ocupar.php" method="post" novalidate data-validacion data-formulario-ocupacion data-confirmacion="¿Confirmas que el grupo ya está en el módulo?" onsubmit="return validarFormulario(this, event) && confirmarEnvio(this, event)" oninput="limpiarErrorCampo(event.target)" onchange="limpiarErrorCampo(event.target)">
                                            <input type="hidden" name="id_modulo" value="<?= (int) $modulo['id_modulo'] ?>">
                                            <div class="campo">
                                                <label for="jugadores-<?= (int) $modulo['id_modulo'] ?>">Jugadores</label>
                                                <input
                                                    id="jugadores-<?= (int) $modulo['id_modulo'] ?>"
                                                    name="num_jugadores"
                                                    type="number"
                                                    min="1"
                                                    max="<?= (int) $modulo['capacidad'] ?>"
                                                    value="1"
                                                >
                                            </div>
                                            <span class="texto-secundario">Máximo <?= (int) $modulo['capacidad'] ?> jugadores</span>
                                            <button class="boton boton-principal" type="submit">Ocupar módulo</button>
                                        </form>
                                    <?php } ?>
                                </article>
                                        <?php } ?>
                                    </div>
                                </section>
                            <?php } ?>
                        </div>
                    </section>
                <?php } ?>
            </div>
        <?php } ?>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
    <script src="../estilos/js/app.js?v=20261211-reservas" defer></script>
</body>
</html>
