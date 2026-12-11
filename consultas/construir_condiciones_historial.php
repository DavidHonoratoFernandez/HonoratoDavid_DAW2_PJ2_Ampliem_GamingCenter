<?php

// Construye filtros PDO acumulativos para el historial seleccionado.
function construirCondicionesHistorial(
    string $tipo,
    ?int $idZonaFiltro,
    ?int $idSalaFiltro,
    ?int $idModuloFiltro,
    ?int $idGamemasterFiltro,
    bool $gamemasterEliminado,
    string $estadoFiltro,
    string $fechaInicio,
    string $fechaFin,
    bool $hayErroresEnFiltros
) {
    if ($hayErroresEnFiltros) {
        return [
            'where' => '',
            'parametros' => [],
        ];
    }

    $condiciones = [];
    $parametros = [];
    $alias = $tipo === 'reservas' ? 'r' : 'o';

    if ($idZonaFiltro !== null) {
        $condiciones[] = $alias . '.id_zona_historico = :id_zona';
        $parametros['id_zona'] = $idZonaFiltro;
    }

    if ($idSalaFiltro !== null) {
        $condiciones[] = $alias . '.id_sala_historico = :id_sala';
        $parametros['id_sala'] = $idSalaFiltro;
    }

    if ($idModuloFiltro !== null) {
        $condiciones[] = $alias . '.id_modulo = :id_modulo';
        $parametros['id_modulo'] = $idModuloFiltro;
    }

    if ($gamemasterEliminado) {
        $condiciones[] = $alias . '.id_gamemaster IS NULL';
    } elseif ($idGamemasterFiltro !== null) {
        $condiciones[] = $alias . '.id_gamemaster = :id_gamemaster';
        $parametros['id_gamemaster'] = $idGamemasterFiltro;
    }

    if ($estadoFiltro !== '') {
        if ($tipo === 'reservas') {
            $condicionesEstado = [
                'pendiente' => "r.estado = 'activa' AND r.fecha_inicio > NOW()",
                'en_curso' => "r.estado = 'activa' AND r.fecha_inicio <= NOW() AND r.fecha_fin > NOW()",
                'completada' => "r.estado = 'activa' AND r.fecha_fin <= NOW()",
                'cancelada' => "r.estado = 'cancelada'",
            ];
        } else {
            $condicionesEstado = [
                'en_curso' => 'o.fecha_fin IS NULL',
                'completada' => 'o.fecha_fin IS NOT NULL',
            ];
        }
        if (isset($condicionesEstado[$estadoFiltro])) {
            $condiciones[] = '(' . $condicionesEstado[$estadoFiltro] . ')';
        }
    }

    if ($fechaInicio !== '') {
        $condiciones[] = $alias . '.fecha_inicio >= :fecha_inicio';
        $parametros['fecha_inicio'] = $fechaInicio . ' 00:00:00';
    }

    if ($fechaFin !== '') {
        $condiciones[] = $alias . '.fecha_inicio < DATE_ADD(:fecha_fin, INTERVAL 1 DAY)';
        $parametros['fecha_fin'] = $fechaFin;
    }

    $where = '';
    if (count($condiciones) > 0) {
        $where = ' WHERE ' . implode(' AND ', $condiciones);
    }

    return [
        'where' => $where,
        'parametros' => $parametros,
    ];
}
