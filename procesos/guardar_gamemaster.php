<?php

require_once __DIR__ . '/../config/sesion.php';

requerirRol(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index/gestion_gamemasters.php');
    exit;
}

$id = filter_var($_POST['id'] ?? '0', FILTER_VALIDATE_INT);
$idRol = filter_var($_POST['id_rol'] ?? null, FILTER_VALIDATE_INT);
$usuarioRecibido = $_POST['username'] ?? '';
$nombreRecibido = $_POST['nombre'] ?? '';
$apellidoRecibido = $_POST['apellido'] ?? '';
$contrasenaRecibida = $_POST['password'] ?? '';
$usuario = is_string($usuarioRecibido) ? trim($usuarioRecibido) : '';
$nombre = is_string($nombreRecibido) ? trim($nombreRecibido) : '';
$apellido = is_string($apellidoRecibido) ? trim($apellidoRecibido) : '';
$contrasena = is_string($contrasenaRecibida) ? $contrasenaRecibida : '';
$volver = '../index/gestion_gamemasters.php';

$nombreValido = $nombre !== ''
    && preg_match('//u', $nombre) === 1
    && mb_strlen($nombre, 'UTF-8') <= 50
    && preg_match('/[\x00-\x1F\x7F]/u', $nombre) === 0;
$apellidoValido = $apellido !== ''
    && preg_match('//u', $apellido) === 1
    && mb_strlen($apellido, 'UTF-8') <= 80
    && preg_match('/[\x00-\x1F\x7F]/u', $apellido) === 0;
$datosValidos = preg_match('/^[A-Za-z0-9._-]{3,30}$/', $usuario) === 1
    && $nombreValido
    && $apellidoValido;

if (
    $id === false
    || $id === null
    || $id < 0
    || $idRol === false
    || $idRol === null
    || $idRol < 1
    || !$datosValidos
    || !is_string($contrasenaRecibida)
) {
    header('Location: ' . $volver . '?resultado=datos_invalidos');
    exit;
}

$contrasenaValida = $id === 0
    ? mb_strlen($contrasena, 'UTF-8') >= 9 && strlen($contrasena) <= 72
    : $contrasena === '' || (mb_strlen($contrasena, 'UTF-8') >= 9 && strlen($contrasena) <= 72);
if (!$contrasenaValida) {
    header('Location: ' . $volver . '?resultado=datos_invalidos');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/usuario_activo.php';

if (!usuarioSesionActivo($conexion)) {
    cerrarSesionPorCuentaNoDisponible();
}

try {
    $conexion->beginTransaction();

    $consultaRolAdmin = $conexion->prepare("SELECT id_rol FROM roles WHERE nombre = 'admin'");
    $consultaRolAdmin->execute();
    $idRolAdmin = $consultaRolAdmin->fetchColumn();
    if ($idRolAdmin === false) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=rol_invalido');
        exit;
    }

    $consultaRol = $conexion->prepare('SELECT id_rol FROM roles WHERE id_rol = :id_rol');
    $consultaRol->execute(['id_rol' => $idRol]);
    if ($consultaRol->fetchColumn() === false) {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=rol_invalido');
        exit;
    }

    if ($id > 0) {
        $consultaCuenta = $conexion->prepare(
            'SELECT id_rol FROM gamemasters WHERE id_gamemaster = :id'
        );
        $consultaCuenta->execute(['id' => $id]);
        $idRolActual = $consultaCuenta->fetchColumn();
        if ($idRolActual === false) {
            $conexion->rollBack();
            header('Location: ' . $volver . '?resultado=no_encontrado');
            exit;
        }

        if ((int) $idRolActual === (int) $idRolAdmin && (int) $idRol !== (int) $idRolAdmin) {
            $consultaAdmins = $conexion->prepare('SELECT COUNT(*) FROM gamemasters WHERE id_rol = :id_rol');
            $consultaAdmins->execute(['id_rol' => $idRolAdmin]);
            if ((int) $consultaAdmins->fetchColumn() <= 1) {
                $conexion->rollBack();
                header('Location: ' . $volver . '?resultado=ultimo_admin');
                exit;
            }
        }

        $sql = 'UPDATE gamemasters
                SET username = :username, nombre = :nombre, apellido = :apellido, id_rol = :id_rol';
        $parametros = [
            'username' => $usuario,
            'nombre' => $nombre,
            'apellido' => $apellido,
            'id_rol' => $idRol,
            'id' => $id,
        ];
        if ($contrasena !== '') {
            $sql .= ', password = :password';
            $parametros['password'] = password_hash($contrasena, PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id_gamemaster = :id';
        $actualizar = $conexion->prepare($sql);
        $actualizar->execute($parametros);
    } else {
        $insertar = $conexion->prepare(
            'INSERT INTO gamemasters (username, password, nombre, apellido, id_rol)
             VALUES (:username, :password, :nombre, :apellido, :id_rol)'
        );
        $insertar->execute([
            'username' => $usuario,
            'password' => password_hash($contrasena, PASSWORD_DEFAULT),
            'nombre' => $nombre,
            'apellido' => $apellido,
            'id_rol' => $idRol,
        ]);
    }

    $conexion->commit();
    header('Location: ' . $volver . '?resultado=guardado');
    exit;
} catch (PDOException $error) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    error_log('Error al guardar un usuario: ' . $error->getMessage());
    $resultado = $error->getCode() === '23000' ? 'duplicado' : 'error_bd';
    header('Location: ' . $volver . '?resultado=' . $resultado);
    exit;
}
