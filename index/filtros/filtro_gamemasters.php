<?php
$idRolFiltro = isset($idRolFiltro) && is_int($idRolFiltro) ? $idRolFiltro : null;
$usuarioFiltro = isset($usuarioFiltro) && is_string($usuarioFiltro) ? $usuarioFiltro : '';
$nombreFiltro = isset($nombreFiltro) && is_string($nombreFiltro) ? $nombreFiltro : '';
$apellidoFiltro = isset($apellidoFiltro) && is_string($apellidoFiltro) ? $apellidoFiltro : '';
$roles = isset($roles) && is_array($roles) ? $roles : [];
?>
<form class="bloque filtros filtro-gamemasters" action="gestion_gamemasters.php" method="get">
    <div class="campo">
        <label for="rol-filtro-usuarios">Rol</label>
        <select id="rol-filtro-usuarios" name="rol">
            <option value="">Todos los roles</option>
            <?php foreach ($roles as $rol): ?>
                <option value="<?= (int) $rol['id_rol'] ?>" <?= $idRolFiltro === (int) $rol['id_rol'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($rol['nombre'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="usuario-filtro-usuarios">Usuario</label>
        <input
            id="usuario-filtro-usuarios"
            name="usuario"
            type="search"
            maxlength="30"
            value="<?= htmlspecialchars($usuarioFiltro, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="Nombre de usuario"
        >
    </div>
    <div class="campo">
        <label for="nombre-filtro-usuarios">Nombre</label>
        <input
            id="nombre-filtro-usuarios"
            name="nombre"
            type="search"
            maxlength="50"
            value="<?= htmlspecialchars($nombreFiltro, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="Nombre"
        >
    </div>
    <div class="campo">
        <label for="apellido-filtro-usuarios">Apellido</label>
        <input
            id="apellido-filtro-usuarios"
            name="apellido"
            type="search"
            maxlength="80"
            value="<?= htmlspecialchars($apellidoFiltro, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="Apellido"
        >
    </div>
    <div class="acciones-filtro">
        <button class="boton boton-filtrar" type="submit">Filtrar</button>
        <button class="boton boton-limpiar" type="button" onclick="limpiarFiltroFormulario(this.form)">Limpiar filtros</button>
    </div>
</form>
