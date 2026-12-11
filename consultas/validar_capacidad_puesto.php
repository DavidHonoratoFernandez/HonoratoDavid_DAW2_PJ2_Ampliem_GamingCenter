<?php

// Comprueba que retirar puestos no deje una ocupación o reserva sin capacidad suficiente.
function capacidadSuficienteTrasRetirarPuestos(
    PDO $conexion,
    int $idModulo,
    int $cantidadOperativaRetirada
) {
    $consultaCapacidad = $conexion->prepare(
        "SELECT COUNT(*)
         FROM puestos_juego
         WHERE id_modulo = :id_modulo AND estado = 'operativo'"
    );
    $consultaCapacidad->execute(['id_modulo' => $idModulo]);
    $capacidadRestante = max(
        0,
        (int) $consultaCapacidad->fetchColumn() - $cantidadOperativaRetirada
    );

    $consultaDemanda = $conexion->prepare(
        'SELECT 1
         FROM ocupaciones
         WHERE id_modulo = :id_modulo_ocupacion
           AND fecha_fin IS NULL
           AND num_jugadores > :capacidad_ocupacion
         UNION ALL
         SELECT 1
         FROM reservas
         WHERE id_modulo = :id_modulo_reserva
           AND estado = \'activa\'
           AND fecha_fin > NOW()
           AND num_jugadores > :capacidad_reserva
         LIMIT 1'
    );
    $consultaDemanda->execute([
        'id_modulo_ocupacion' => $idModulo,
        'capacidad_ocupacion' => $capacidadRestante,
        'id_modulo_reserva' => $idModulo,
        'capacidad_reserva' => $capacidadRestante,
    ]);

    return $consultaDemanda->fetchColumn() === false;
}
