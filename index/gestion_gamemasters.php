<?php

require_once __DIR__ . '/../config/sesion.php';

requerirRol(['admin']);

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/usuario_activo.php';
require_once __DIR__ . '/../consultas/obtener_usuarios_gestion.php';

if (!usuarioSesionActivo($conexion)) {
    cerrarSesionPorCuentaNoDisponible();
}

$roles = $conexion->query('SELECT id_rol, nombre FROM roles ORDER BY nombre')->fetchAll();
// Prepara los IDs válidos para comprobar el filtro de rol recibido.
$idsRoles = array_map(static fn (array $rol) => (int) $rol['id_rol'], $roles);
$idRolRecibido = filter_var($_GET['rol'] ?? null, FILTER_VALIDATE_INT);
$idRolFiltro = $idRolRecibido !== false && $idRolRecibido !== null
    && in_array($idRolRecibido, $idsRoles, true)
    ? $idRolRecibido
    : null;
$usuarioRecibido = $_GET['usuario'] ?? '';
$usuarioFiltro = is_string($usuarioRecibido)
    ? trim(mb_substr($usuarioRecibido, 0, 30, 'UTF-8'))
    : '';
$nombreRecibido = $_GET['nombre'] ?? '';
$nombreFiltro = is_string($nombreRecibido)
    ? trim(mb_substr($nombreRecibido, 0, 50, 'UTF-8'))
    : '';
$apellidoRecibido = $_GET['apellido'] ?? '';
$apellidoFiltro = is_string($apellidoRecibido)
    ? trim(mb_substr($apellidoRecibido, 0, 80, 'UTF-8'))
    : '';

$usuarios = obtenerUsuariosGestion($conexion, $idRolFiltro, $usuarioFiltro, $nombreFiltro, $apellidoFiltro);

$mensajes = [
    'guardado' => ['correcto', 'El usuario se guardó correctamente.'],
    'no_autoeliminar' => ['error', 'No puedes eliminar tu propia cuenta.'],
    'ultimo_admin' => ['error', 'No puedes eliminar ni cambiar el rol del último administrador.'],
    'datos_invalidos' => ['error', 'Revisa el usuario, el nombre, los apellidos, el rol y la contraseña.'],
    'duplicado' => ['error', 'Ese nombre de usuario ya está registrado.'],
    'no_encontrado' => ['error', 'No se encontró el usuario.'],
    'rol_invalido' => ['error', 'El rol seleccionado no existe.'],
    'solicitud_invalida' => ['error', 'La solicitud no es válida o ha caducado. Recarga la página.'],
    'error_bd' => ['error', 'No se pudo completar el cambio. El error quedó registrado para su revisión.'],
];
$resultadoRecibido = $_GET['resultado'] ?? '';
$resultado = is_string($resultadoRecibido) ? $resultadoRecibido : '';
if ($resultado === 'usuario_eliminado') {
    $ocupacionesCerradas = filter_var($_GET['cerradas'] ?? null, FILTER_VALIDATE_INT);
    $reservasCanceladas = filter_var($_GET['canceladas'] ?? null, FILTER_VALIDATE_INT);
    if (
        $ocupacionesCerradas !== false && $ocupacionesCerradas !== null && $ocupacionesCerradas >= 0
        && $reservasCanceladas !== false && $reservasCanceladas !== null && $reservasCanceladas >= 0
    ) {
        $mensajes['usuario_eliminado'] = [
            'correcto',
            'Usuario eliminado. Se cerraron ' . $ocupacionesCerradas
                . ' ocupaciones abiertas y se cancelaron ' . $reservasCanceladas
                . ' reservas pendientes.',
        ];
    } else {
        $mensajes['usuario_eliminado'] = [
            'error',
            'No se pudieron validar los contadores de la eliminación.',
        ];
    }
}
$mensajeActual = $mensajes[$resultado] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#050b1b">
    <title>Gestión de usuarios | Mario DAW World</title>
    <link rel="icon" type="image/png" href="../logo/logo.png">
    <link rel="stylesheet" href="../estilos/css/estilos.css?v=20261213-tablas-adaptables">
</head>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/header.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <p class="etiqueta">CUENTAS Y ACCESOS</p>
                <h1>Gestión de usuarios</h1>
                <p class="texto-secundario">Crea usuarios, asigna roles, modifica sus datos y restablece contraseñas.</p>
            </div>
        </header>

        <?php if ($mensajeActual !== null) { ?>
            <p class="aviso aviso-<?= $mensajeActual[0] ?>" role="status"><?= htmlspecialchars($mensajeActual[1], ENT_QUOTES, 'UTF-8') ?></p>
        <?php } ?>

        <section class="bloque">
            <div class="titulo-seccion">
                <div><p class="etiqueta">NUEVO ACCESO</p><h2>Crear usuario</h2></div>
            </div>
            <form class="formulario-gestion formulario-creacion formulario-creacion-usuarios" action="../procesos/guardar_gamemaster.php" method="post" novalidate data-validacion onsubmit="return validarFormulario(this, event)" oninput="limpiarErrorCampo(event.target)" onchange="limpiarErrorCampo(event.target)">
                <div class="campo">
                    <label for="nuevo-username">Usuario</label>
                    <input id="nuevo-username" name="username" minlength="3" maxlength="30" pattern="[A-Za-z0-9._\-]{3,30}" autocomplete="off">
                </div>
                <div class="campo">
                    <label for="nuevo-id-rol">Rol</label>
                    <select id="nuevo-id-rol" name="id_rol">
                        <option value="" selected disabled>Selecciona un rol</option>
                        <?php foreach ($roles as $rol) { ?>
                            <option value="<?= (int) $rol['id_rol'] ?>"><?= htmlspecialchars($rol['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="campo">
                    <label for="nuevo-nombre">Nombre</label>
                    <input id="nuevo-nombre" name="nombre" maxlength="50">
                </div>
                <div class="campo">
                    <label for="nuevo-apellido">Apellidos</label>
                    <input id="nuevo-apellido" name="apellido" maxlength="80">
                </div>
                <div class="campo">
                    <label for="nueva-contrasena">Contraseña inicial</label>
                    <input id="nueva-contrasena" name="password" type="password" minlength="9" maxlength="72" autocomplete="new-password">
                </div>
                <button class="boton boton-principal" type="submit">Crear usuario</button>
            </form>
            <p class="texto-secundario">La contraseña requiere al menos 9 caracteres. El usuario admite letras, números, punto, guion y guion bajo. Al eliminar un usuario, su historial se conserva.</p>
        </section>

        <section class="bloque">
            <div class="titulo-seccion">
                <div><p class="etiqueta">CUENTAS REGISTRADAS</p><h2>Usuarios</h2></div>
                <span class="texto-secundario"><?= count($usuarios) ?> resultado(s)</span>
            </div>
            <?php require __DIR__ . '/filtros/filtro_gamemasters.php'; ?>
            <?php if (!$usuarios) { ?>
                <p class="sin-resultados"><?= $idRolFiltro !== null || $usuarioFiltro !== '' || $nombreFiltro !== '' || $apellidoFiltro !== '' ? 'No hay usuarios que coincidan con los filtros.' : 'Todavía no hay usuarios.' ?></p>
            <?php } else { ?>
                <div class="tabla-desplazable">
                    <table class="tabla-datos tabla-gestion tabla-gamemasters">
                        <thead>
                            <tr>
                                <th scope="col">Usuario</th>
                                <th scope="col">Rol</th>
                                <th scope="col">Ocupaciones abiertas</th>
                                <th scope="col">Reservas pendientes</th>
                                <th scope="col">Nombre</th>
                                <th scope="col">Apellidos</th>
                                <th scope="col">Nueva contraseña</th>
                                <th scope="col">Guardar</th>
                                <th scope="col">Eliminar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $usuario) { ?>
                                <?php $idUsuario = (int) $usuario['id_gamemaster']; ?>
                                <tr>
                                    <td data-label="Usuario">
                                        <form id="editar-usuario-<?= $idUsuario ?>" action="../procesos/guardar_gamemaster.php" method="post" novalidate data-validacion data-validacion-gestion data-confirmacion="¿Confirmas que quieres guardar los cambios de este usuario?" onsubmit="return validarFormulario(this, event) && confirmarEnvio(this, event)" oninput="limpiarErrorCampo(event.target)" onchange="limpiarErrorCampo(event.target)">
                                            <input type="hidden" name="id" value="<?= $idUsuario ?>">
                                        </form>
                                        <label class="solo-lectura" for="username-<?= $idUsuario ?>">Usuario</label>
                                        <input form="editar-usuario-<?= $idUsuario ?>" id="username-<?= $idUsuario ?>" name="username" value="<?= htmlspecialchars($usuario['username'], ENT_QUOTES, 'UTF-8') ?>" minlength="3" maxlength="30" pattern="[A-Za-z0-9._\-]{3,30}" autocomplete="off" oninput="limpiarErrorCampo(this)" onchange="limpiarErrorCampo(this)">
                                    </td>
                                    <td data-label="Rol">
                                        <label class="solo-lectura" for="rol-<?= $idUsuario ?>">Rol</label>
                                        <select form="editar-usuario-<?= $idUsuario ?>" id="rol-<?= $idUsuario ?>" name="id_rol">
                                            <?php foreach ($roles as $rol) { ?>
                                                <option value="<?= (int) $rol['id_rol'] ?>" <?= (int) $usuario['id_rol'] === (int) $rol['id_rol'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($rol['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </td>
                                    <td data-label="Ocupaciones abiertas"><?= (int) $usuario['ocupaciones_abiertas'] ?></td>
                                    <td data-label="Reservas pendientes"><?= (int) $usuario['reservas_pendientes'] ?></td>
                                    <td data-label="Nombre">
                                        <label class="solo-lectura" for="nombre-<?= $idUsuario ?>">Nombre</label>
                                        <input form="editar-usuario-<?= $idUsuario ?>" id="nombre-<?= $idUsuario ?>" name="nombre" value="<?= htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8') ?>" maxlength="50" oninput="limpiarErrorCampo(this)" onchange="limpiarErrorCampo(this)">
                                    </td>
                                    <td data-label="Apellidos">
                                        <label class="solo-lectura" for="apellido-<?= $idUsuario ?>">Apellidos</label>
                                        <input form="editar-usuario-<?= $idUsuario ?>" id="apellido-<?= $idUsuario ?>" name="apellido" value="<?= htmlspecialchars($usuario['apellido'], ENT_QUOTES, 'UTF-8') ?>" maxlength="80" oninput="limpiarErrorCampo(this)" onchange="limpiarErrorCampo(this)">
                                    </td>
                                    <td data-label="Nueva contraseña">
                                        <label class="solo-lectura" for="password-<?= $idUsuario ?>">Nueva contraseña (opcional)</label>
                                        <input form="editar-usuario-<?= $idUsuario ?>" id="password-<?= $idUsuario ?>" name="password" type="password" minlength="9" maxlength="72" autocomplete="new-password" placeholder="Sin cambios" oninput="limpiarErrorCampo(this)" onchange="limpiarErrorCampo(this)">
                                    </td>
                                    <td data-label="Guardar">
                                        <button class="boton boton-secundario" form="editar-usuario-<?= $idUsuario ?>" type="submit">Guardar</button>
                                    </td>
                                    <td data-label="Eliminar">
                                        <?php if ($idUsuario === (int) $_SESSION['usuario']['id_gamemaster']) { ?>
                                            <button class="boton boton-secundario" type="button" disabled>Tu cuenta</button>
                                        <?php } else { ?>
                                            <form class="formulario-estado" action="../procesos/eliminar_usuario.php" method="post" data-confirmacion="Se cerrarán <?= (int) $usuario['ocupaciones_abiertas'] ?> ocupaciones abiertas y se cancelarán <?= (int) $usuario['reservas_pendientes'] ?> reservas pendientes. El historial se conservará. ¿Eliminar este usuario?" onsubmit="return confirmarEnvio(this, event)">
                                                <input type="hidden" name="id" value="<?= $idUsuario ?>">
                                                <button class="boton boton-peligro" type="submit">Eliminar</button>
                                            </form>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
    <script src="../estilos/js/app.js?v=20261210-password-min9" defer></script>
</body>
</html>
