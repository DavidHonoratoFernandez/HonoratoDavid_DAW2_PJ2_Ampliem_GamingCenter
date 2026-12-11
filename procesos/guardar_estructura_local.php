<?php

require_once __DIR__ . '/../config/sesion.php';

requerirRol(['admin', 'gamemaster']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index/gestion_estructura_local.php');
    exit;
}

$entidadRecibida = $_POST['entidad'] ?? '';
$entidad = is_string($entidadRecibida) ? $entidadRecibida : '';
$id = filter_var($_POST['id'] ?? '0', FILTER_VALIDATE_INT);
$nombreRecibido = $_POST['nombre'] ?? '';
$codigoRecibido = $_POST['codigo'] ?? '';
$nombre = is_string($nombreRecibido) ? trim($nombreRecibido) : '';
$codigo = is_string($codigoRecibido) ? strtoupper(trim($codigoRecibido)) : '';
$capacidad = filter_var($_POST['capacidad'] ?? null, FILTER_VALIDATE_INT);
$idZona = filter_var($_POST['id_zona'] ?? null, FILTER_VALIDATE_INT);
$idSala = filter_var($_POST['id_sala'] ?? null, FILTER_VALIDATE_INT);
$idTipoModulo = filter_var($_POST['id_tipo_modulo'] ?? null, FILTER_VALIDATE_INT);

$volver = '../index/gestion_estructura_local.php';
$nombreValido = $nombre !== ''
    && preg_match('//u', $nombre) === 1
    && mb_strlen($nombre, 'UTF-8') <= 50
    && preg_match('/[\x00-\x1F\x7F]/u', $nombre) === 0;

if (
    $id === false
    || $id < 0
    || !in_array($entidad, ['zona', 'sala', 'tipo_modulo', 'modulo'], true)
    || ($entidad === 'zona' && !$nombreValido)
    || ($entidad === 'sala' && (!$nombreValido || $idZona === false || $idZona < 1))
    || ($entidad === 'tipo_modulo' && (
        !$nombreValido
        || mb_strlen($nombre, 'UTF-8') > 40
        || $capacidad === false
        || $capacidad < 1
        || $capacidad > 255
    ))
    || ($entidad === 'modulo' && (
        $codigo === ''
        || strlen($codigo) > 10
        || !preg_match('/^[A-Z0-9][A-Z0-9._-]*$/', $codigo)
        || $idSala === false
        || $idSala < 1
        || $idTipoModulo === false
        || $idTipoModulo < 1
    ))
) {
    header('Location: ' . $volver . '?resultado=datos_invalidos');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/usuario_activo.php';
require_once __DIR__ . '/../config/imagenes_salas.php';

if (!usuarioSesionActivo($conexion)) {
    cerrarSesionPorCuentaNoDisponible();
}

$tamanoMaximoImagen = 5 * 1024 * 1024;
$archivoImagenPreparado = null;
$resultadoCargaImagen = null;
$archivoImagen = $_FILES['imagen'] ?? null;

if ($entidad === 'sala' && $archivoImagen !== null) {
    if (!is_array($archivoImagen) || !array_key_exists('error', $archivoImagen)) {
        $resultadoCargaImagen = 'imagen_error';
    } else {
        $valorErrorCarga = $archivoImagen['error'];
        $errorCarga = is_int($valorErrorCarga) || is_string($valorErrorCarga)
            ? filter_var($valorErrorCarga, FILTER_VALIDATE_INT)
            : false;
        if ($errorCarga === false) {
            $resultadoCargaImagen = 'imagen_error';
        } elseif ($errorCarga === UPLOAD_ERR_INI_SIZE || $errorCarga === UPLOAD_ERR_FORM_SIZE) {
            $resultadoCargaImagen = 'imagen_tamano_excedido';
        } elseif ($errorCarga === UPLOAD_ERR_PARTIAL) {
            $resultadoCargaImagen = 'imagen_incompleta';
        } elseif ($errorCarga === UPLOAD_ERR_NO_TMP_DIR) {
            $resultadoCargaImagen = 'imagen_temporal_no_disponible';
        } elseif ($errorCarga === UPLOAD_ERR_CANT_WRITE) {
            $resultadoCargaImagen = 'imagen_no_guardada';
        } elseif ($errorCarga === UPLOAD_ERR_EXTENSION) {
            $resultadoCargaImagen = 'imagen_bloqueada';
        } elseif ($errorCarga !== UPLOAD_ERR_OK && $errorCarga !== UPLOAD_ERR_NO_FILE) {
            $resultadoCargaImagen = 'imagen_error';
        } elseif ($errorCarga === UPLOAD_ERR_OK) {
            $nombreTemporal = $archivoImagen['tmp_name'] ?? null;
            $valorTamano = $archivoImagen['size'] ?? null;
            $tamanoImagen = is_int($valorTamano) || is_string($valorTamano)
                ? filter_var($valorTamano, FILTER_VALIDATE_INT)
                : false;
            if (!is_string($nombreTemporal) || $nombreTemporal === '' || !is_uploaded_file($nombreTemporal)) {
                $resultadoCargaImagen = 'imagen_error';
            } elseif ($tamanoImagen === false || $tamanoImagen < 1) {
                $resultadoCargaImagen = 'imagen_error';
            } elseif ($tamanoImagen > $tamanoMaximoImagen) {
                $resultadoCargaImagen = 'imagen_tamano_excedido';
            } elseif (!function_exists('finfo_open') || !function_exists('finfo_file')) {
                error_log('La extensión Fileinfo de PHP es necesaria para validar imágenes de sala.');
                $resultadoCargaImagen = 'error_imagen';
            } else {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                if ($finfo === false) {
                    error_log('No se pudo iniciar Fileinfo para validar una imagen de sala.');
                    $resultadoCargaImagen = 'error_imagen';
                } else {
                    $tipoImagen = finfo_file($finfo, $nombreTemporal);
                    finfo_close($finfo);
                    $extensionesPermitidas = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                    ];
                    if (!is_string($tipoImagen) || !isset($extensionesPermitidas[$tipoImagen])) {
                        $resultadoCargaImagen = 'imagen_tipo_no_permitido';
                    } else {
                        $archivoImagenPreparado = [
                            'temporal' => $nombreTemporal,
                            'extension' => $extensionesPermitidas[$tipoImagen],
                        ];
                    }
                }
            }
        }
    }

    if ($resultadoCargaImagen !== null) {
        header('Location: ' . $volver . '?resultado=' . $resultadoCargaImagen);
        exit;
    }
    if ($id === 0 && $archivoImagenPreparado === null) {
        header('Location: ' . $volver . '?resultado=imagen_requerida');
        exit;
    }
} elseif ($entidad === 'sala' && $id === 0) {
    header('Location: ' . $volver . '?resultado=imagen_requerida');
    exit;
}

$imagenNueva = null;
$imagenAnterior = null;
try {
    $conexion->beginTransaction();

    if ($id > 0) {
        $destinos = [
            'zona' => ['zonas', 'id_zona'],
            'sala' => ['salas', 'id_sala'],
            'tipo_modulo' => ['tipos_modulo', 'id_tipo_modulo'],
            'modulo' => ['modulos', 'id_modulo'],
        ];
        if ($entidad === 'sala') {
            $consultaElemento = $conexion->prepare('SELECT id_sala, imagen FROM salas WHERE id_sala = :id');
        } else {
            [$tabla, $columnaId] = $destinos[$entidad];
            $consultaElemento = $conexion->prepare(
                "SELECT {$columnaId} FROM {$tabla} WHERE {$columnaId} = :id"
            );
        }
        $consultaElemento->execute(['id' => $id]);
        $elemento = $consultaElemento->fetch();
        if (!$elemento) {
            $conexion->rollBack();
            header('Location: ' . $volver . '?resultado=no_encontrado' );
            exit;
        }
        if ($entidad === 'sala') {
            $imagenAnterior = $elemento['imagen'];
        }
    }

    if ($entidad === 'zona') {
        if ($id > 0) {
            $consulta = $conexion->prepare('UPDATE zonas SET nombre = :nombre WHERE id_zona = :id_zona');
            $consulta->execute(['nombre' => $nombre, 'id_zona' => $id]);
        } else {
            $consulta = $conexion->prepare('INSERT INTO zonas (nombre) VALUES (:nombre)');
            $consulta->execute(['nombre' => $nombre]);
        }
    } elseif ($entidad === 'sala') {
        $consultaZona = $conexion->prepare('SELECT id_zona FROM zonas WHERE id_zona = :id_zona AND activo = 1');
        $consultaZona->execute(['id_zona' => $idZona]);
        if (!$consultaZona->fetch()) {
            $conexion->rollBack();
            header('Location: ' . $volver . '?resultado=zona_no_disponible' );
            exit;
        }

        if ($id > 0) {
            $consultaOcupacion = $conexion->prepare(
                'SELECT o.id_ocupacion
                 FROM ocupaciones AS o
                 INNER JOIN modulos AS m ON m.id_modulo = o.id_modulo
                 WHERE m.id_sala = :id_sala
                   AND o.fecha_fin IS NULL
                   AND m.activo = 1
                 LIMIT 1'
            );
            $consultaOcupacion->execute(['id_sala' => $id]);
            if ($consultaOcupacion->fetch()) {
                $salaActual = $conexion->prepare('SELECT id_zona FROM salas WHERE id_sala = :id_sala');
                $salaActual->execute(['id_sala' => $id]);
                if ((int) $salaActual->fetchColumn() !== $idZona) {
                    $conexion->rollBack();
                    header('Location: ' . $volver . '?resultado=tiene_ocupaciones_abiertas' );
                    exit;
                }
            }
            if ($archivoImagenPreparado !== null) {
                $imagenNueva = guardarImagenSala($archivoImagenPreparado, $conexion, $volver);
                $consulta = $conexion->prepare(
                    'UPDATE salas SET nombre = :nombre, id_zona = :id_zona, imagen = :imagen WHERE id_sala = :id_sala'
                );
                $consulta->execute([
                    'nombre' => $nombre,
                    'id_zona' => $idZona,
                    'imagen' => $imagenNueva,
                    'id_sala' => $id,
                ]);
            } else {
                $consulta = $conexion->prepare('UPDATE salas SET nombre = :nombre, id_zona = :id_zona WHERE id_sala = :id_sala');
                $consulta->execute(['nombre' => $nombre, 'id_zona' => $idZona, 'id_sala' => $id]);
            }
        } else {
            if ($archivoImagenPreparado !== null) {
                $imagenNueva = guardarImagenSala($archivoImagenPreparado, $conexion, $volver);
            }
            $consulta = $conexion->prepare('INSERT INTO salas (nombre, id_zona, imagen) VALUES (:nombre, :id_zona, :imagen)');
            $consulta->execute(['nombre' => $nombre, 'id_zona' => $idZona, 'imagen' => $imagenNueva]);
        }
    } elseif ($entidad === 'tipo_modulo') {
        if ($id > 0) {
            $consultaTipo = $conexion->prepare(
                'SELECT id_tipo_modulo FROM tipos_modulo WHERE id_tipo_modulo = :id_tipo_modulo'
            );
            $consultaTipo->execute(['id_tipo_modulo' => $id]);
            if (!$consultaTipo->fetch()) {
                $conexion->rollBack();
                header('Location: ' . $volver . '?resultado=no_encontrado' );
                exit;
            }

            $consultaPuestos = $conexion->prepare(
                'SELECT m.id_modulo
                 FROM modulos AS m
                 WHERE m.id_tipo_modulo = :id_tipo_modulo
                   AND (
                       SELECT COUNT(*)
                       FROM puestos_juego AS p
                       WHERE p.id_modulo = m.id_modulo
                   ) > :capacidad
                 LIMIT 1'
            );
            $consultaPuestos->execute(['id_tipo_modulo' => $id, 'capacidad' => $capacidad]);
            if ($consultaPuestos->fetch()) {
                $conexion->rollBack();
                header('Location: ' . $volver . '?resultado=puestos_superan_maximo');
                exit;
            }

            $actualizarTipo = $conexion->prepare(
                'UPDATE tipos_modulo SET nombre = :nombre, capacidad = :capacidad WHERE id_tipo_modulo = :id_tipo_modulo'
            );
            $actualizarTipo->execute(['nombre' => $nombre, 'capacidad' => $capacidad, 'id_tipo_modulo' => $id]);

        } else {
            $consulta = $conexion->prepare(
                'INSERT INTO tipos_modulo (nombre, capacidad) VALUES (:nombre, :capacidad)'
            );
            $consulta->execute(['nombre' => $nombre, 'capacidad' => $capacidad]);
        }
    } elseif ($entidad === 'modulo') {
        $consultaDestino = $conexion->prepare(
            'SELECT m.id_tipo_modulo
             FROM salas AS s
             INNER JOIN zonas AS z ON z.id_zona = s.id_zona
             INNER JOIN tipos_modulo AS m ON m.id_tipo_modulo = :id_tipo_modulo
             WHERE s.id_sala = :id_sala AND s.activo = 1
               AND z.activo = 1 AND m.activo = 1'
        );
        $consultaDestino->execute(['id_sala' => $idSala, 'id_tipo_modulo' => $idTipoModulo]);
        if (!$consultaDestino->fetch()) {
            $conexion->rollBack();
            header('Location: ' . $volver . '?resultado=destino_no_disponible' );
            exit;
        }

        if ($id > 0) {
            $ocupacionAbierta = $conexion->prepare(
                'SELECT id_ocupacion
                 FROM ocupaciones
                 WHERE id_modulo = :id_modulo AND fecha_fin IS NULL
                 LIMIT 1'
            );
            $ocupacionAbierta->execute(['id_modulo' => $id]);
            if ($ocupacionAbierta->fetch()) {
                $conexion->rollBack();
                header('Location: ' . $volver . '?resultado=tiene_ocupaciones_abiertas' );
                exit;
            }
            $consulta = $conexion->prepare(
                'UPDATE modulos
                 SET codigo = :codigo, id_sala = :id_sala, id_tipo_modulo = :id_tipo_modulo
                 WHERE id_modulo = :id_modulo'
            );
            $consulta->execute([
                'codigo' => $codigo,
                'id_sala' => $idSala,
                'id_tipo_modulo' => $idTipoModulo,
                'id_modulo' => $id,
            ]);
        } else {
            $consulta = $conexion->prepare(
                'INSERT INTO modulos (codigo, id_sala, id_tipo_modulo)
                 VALUES (:codigo, :id_sala, :id_tipo_modulo)'
            );
            $consulta->execute([
                'codigo' => $codigo,
                'id_sala' => $idSala,
                'id_tipo_modulo' => $idTipoModulo,
            ]);
        }
    } else {
        $conexion->rollBack();
        header('Location: ' . $volver . '?resultado=datos_invalidos' );
        exit;
    }

    $conexion->commit();
    if ($imagenNueva !== null && $imagenAnterior !== $imagenNueva) {
        eliminarImagenSala(is_string($imagenAnterior) ? $imagenAnterior : null);
    }
    header('Location: ' . $volver . '?resultado=guardado' );
    exit;
} catch (PDOException $error) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    eliminarImagenSala($imagenNueva);
    error_log('Error al guardar la estructura del local: ' . $error->getMessage());
    $resultado = $error->getCode() === '23000' ? 'duplicado' : 'error_bd';
    header('Location: ' . $volver . '?resultado=' . $resultado );
    exit;
}

// Guarda en uploads/salas una imagen previamente validada y devuelve su ruta relativa.
function guardarImagenSala(array $archivo, PDO $conexion, string $volver)
{
    $directorio = __DIR__ . '/../uploads/salas';
    if (!is_dir($directorio) || !is_writable($directorio)) {
        $conexion->rollBack();
        error_log('El directorio de imágenes de salas no existe o no permite escritura.');
        header('Location: ' . $volver . '?resultado=error_imagen');
        exit;
    }

    try {
        $nombreArchivo = bin2hex(random_bytes(16)) . '.' . $archivo['extension'];
    } catch (Exception $error) {
        $conexion->rollBack();
        error_log('No se pudo generar un nombre aleatorio para una imagen de sala: ' . $error->getMessage());
        header('Location: ' . $volver . '?resultado=error_imagen');
        exit;
    }

    $rutaRelativa = 'uploads/salas/' . $nombreArchivo;
    if (!move_uploaded_file($archivo['temporal'], $directorio . DIRECTORY_SEPARATOR . $nombreArchivo)) {
        $conexion->rollBack();
        error_log('No se pudo mover una imagen subida al directorio de salas.');
        header('Location: ' . $volver . '?resultado=imagen_no_guardada');
        exit;
    }

    return $rutaRelativa;
}
