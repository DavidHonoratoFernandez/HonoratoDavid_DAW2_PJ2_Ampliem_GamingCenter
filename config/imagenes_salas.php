<?php

// Elimina una imagen de sala solo si su ruta coincide con el formato interno esperado.
function eliminarImagenSala(?string $ruta)
{
    if ($ruta === null || $ruta === '') {
        return;
    }

    if (!preg_match('~\Auploads/salas/[a-f0-9]{32}\.(?:jpg|png|webp)\z~D', $ruta)) {
        error_log('Se omitió la eliminación de una ruta de imagen de sala no reconocida.');
        return;
    }

    $directorio = realpath(__DIR__ . '/../uploads/salas');
    if ($directorio === false) {
        error_log('No se encontró el directorio de imágenes de salas al intentar eliminar una imagen.');
        return;
    }

    $archivo = $directorio . DIRECTORY_SEPARATOR . basename($ruta);
    if (is_file($archivo) && !unlink($archivo)) {
        error_log('No se pudo eliminar una imagen de sala: ' . $ruta);
    }
}
