<?php

require_once __DIR__ . '/construir_condiciones_historial.php';

// Cuenta cuántos registros coinciden con los filtros del historial.
function contarRegistrosHistorial(
    PDO $conexion,
    string $tipo,
    ?int $idZona,
    ?int $idSala,
    ?int $idModulo,
    ?int $idGamemaster,
    bool $gamemasterEliminado,
    string $estado,
    string $fechaDesde,
    string $fechaHasta,
    bool $errorFiltros
) {
    $condiciones = construirCondicionesHistorial(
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

    $tabla = $tipo === 'reservas' ? 'reservas AS r' : 'ocupaciones AS o';
    $sql = 'SELECT COUNT(*) FROM ' . $tabla;

    $sql .= $condiciones['where'];

    $consulta = $conexion->prepare($sql);
    $consulta->execute($condiciones['parametros']);

    return (int) $consulta->fetchColumn();
}
