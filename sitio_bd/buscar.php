<?php
/**
 * buscar.php — Buscador por GET que CONSULTA la base de datos (publicaciones del blog).
 * Los parámetros viajan en la URL (?q=...&categoria=...). Se sanitizan con filter_input + trim,
 * se validan, y la búsqueda usa una consulta preparada con INNER JOIN (anti inyección SQL).
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/funciones.php';

$consultado = array_key_exists('q', $_GET) || array_key_exists('categoria', $_GET);
$q          = entrada_get('q');
$categoria  = entrada_get('categoria');   // id de la categoría (texto)
$errores    = [];
$resultados = [];
$etiquetas  = [];
$categorias = [];
$sql        = '';
$parametros = [];

// Las categorías salen de la tabla `categorias` (id_categoria => nombre)
try {
    $categorias = db()->query('SELECT id_categoria, nombre FROM categorias ORDER BY nombre')->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    $errores[] = mensaje_error_bd($e);
}

if ($consultado && !$errores) {
    // Validación en servidor
    if ($q === '' && $categoria === '') {
        $errores[] = 'Escribí un término de búsqueda o elegí una categoría.';
    }
    if ($q !== '' && largo($q) < 2) {
        $errores[] = 'El término de búsqueda debe tener al menos 2 caracteres.';
    }
    if (largo($q) > 50) {
        $errores[] = 'El término de búsqueda no puede superar los 50 caracteres.';
    }
    if ($categoria !== '' && (!ctype_digit($categoria) || !array_key_exists((int) $categoria, $categorias))) {
        $errores[] = 'La categoría elegida no es válida.';
    }

    // Búsqueda: consulta preparada (el texto del usuario viaja como parámetro, nunca dentro del SQL)
    if (!$errores) {
        $sql = "SELECT p.id_publicacion, p.titulo, p.contenido, p.fecha_publicacion,
       u.nombre AS autor_nombre, u.apellido AS autor_apellido, c.nombre AS categoria
FROM publicaciones p
INNER JOIN usuarios u            ON u.id_usuario   = p.id_usuario
INNER JOIN categorias c          ON c.id_categoria = p.id_categoria
INNER JOIN estados_publicacion e ON e.id_estado    = p.id_estado
WHERE e.nombre = 'Publicado'";

        if ($q !== '') {
            // Se escapan % y _ para que se busquen como texto común dentro del LIKE
            $patron = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], $q) . '%';
            $sql .= "\n  AND (p.titulo LIKE :q1 ESCAPE '|' OR p.contenido LIKE :q2 ESCAPE '|')";
            $parametros[':q1'] = $patron;
            $parametros[':q2'] = $patron;
        }
        if ($categoria !== '') {
            $sql .= "\n  AND p.id_categoria = :categoria";
            $parametros[':categoria'] = (int) $categoria;
        }
        $sql .= "\nORDER BY p.fecha_publicacion DESC, p.id_publicacion DESC";

        try {
            $st = db()->prepare($sql);
            $st->execute($parametros);
            $resultados = $st->fetchAll();

            // Etiquetas de las publicaciones encontradas (tabla N:M publicacion_etiqueta)
            if ($resultados) {
                $ids = array_column($resultados, 'id_publicacion');
                $marcadores = implode(',', array_fill(0, count($ids), '?'));
                $stEt = db()->prepare(
                    "SELECT pe.id_publicacion, t.nombre
                     FROM publicacion_etiqueta pe
                     INNER JOIN etiquetas t ON t.id_etiqueta = pe.id_etiqueta
                     WHERE pe.id_publicacion IN ($marcadores)
                     ORDER BY t.nombre"
                );
                $stEt->execute($ids);
                foreach ($stEt->fetchAll() as $fila) {
                    $etiquetas[(int) $fila['id_publicacion']][] = $fila['nombre'];
                }
            }
        } catch (PDOException $e) {
            $errores[] = mensaje_error_bd($e);
        }
    }
}

$titulo_pagina        = 'Buscar';
$encabezado_subtitulo = 'Encontrá rápido el contenido que necesitás.';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>
<main id="contenido-principal">
<section class="content-card" aria-labelledby="titulo-buscar">
<h2 id="titulo-buscar">Buscar en el blog</h2>
<p>Escribí una palabra y, si querés, filtrá por categoría. La búsqueda se envía por <strong>GET</strong> y consulta las publicaciones guardadas en la base de datos.</p>

<form action="buscar.php" method="get" class="search-form" role="search" novalidate>
<p class="form-group">
<label for="q">Palabra a buscar</label>
<input id="q" name="q" type="search" maxlength="60" placeholder="Ej.: HTML" value="<?= e($q) ?>">
</p>
<p class="form-group">
<label for="categoria">Categoría</label>
<select id="categoria" name="categoria">
<option value="">Todas</option>
<?php foreach ($categorias as $idCat => $nombreCat): ?>
<option value="<?= (int) $idCat ?>"<?= $categoria === (string) $idCat ? ' selected' : '' ?>><?= e($nombreCat) ?></option>
<?php endforeach; ?>
</select>
</p>
<p class="form-group form-actions">
<button type="submit">Buscar</button>
<a class="button-link" href="buscar.php">Limpiar</a>
</p>
</form>

<?php if ($errores): ?>
<div class="alert alert-error" role="alert">
<p><strong>No se pudo realizar la búsqueda.</strong></p>
<ul>
<?php foreach ($errores as $mensaje): ?>
<li><?= e($mensaje) ?></li>
<?php endforeach; ?>
</ul>
</div>
<?php elseif ($consultado): ?>
<div class="alert alert-ok" role="status">
<p>
<?php if ($q !== ''): ?>Resultados para «<strong><?= e($q) ?></strong>»<?php else: ?>Resultados<?php endif; ?>
<?php if ($categoria !== ''): ?> en la categoría <strong><?= e($categorias[(int) $categoria]) ?></strong><?php endif; ?>:
<strong><?= count($resultados) ?></strong> encontrado<?= count($resultados) === 1 ? '' : 's' ?>.
</p>
</div>

<?php if ($resultados): ?>
<ul class="result-list">
<?php foreach ($resultados as $p): ?>
<li class="result-card">
<h3><?= e($p['titulo']) ?></h3>
<p><?= e($p['contenido']) ?></p>
<p class="result-meta">
Por <?= e($p['autor_nombre'] . ' ' . $p['autor_apellido']) ?> · Categoría: <?= e($p['categoria']) ?>
<?php if (!empty($p['fecha_publicacion'])): ?> · <?= e($p['fecha_publicacion']) ?><?php endif; ?>
<?php if (!empty($etiquetas[(int) $p['id_publicacion']])): ?> · Etiquetas: <?= e(implode(', ', $etiquetas[(int) $p['id_publicacion']])) ?><?php endif; ?>
</p>
</li>
<?php endforeach; ?>
</ul>
<?php else: ?>
<p>No encontramos publicaciones con esos criterios. Probá con otra palabra o quitá el filtro de categoría.</p>
<?php endif; ?>

<details class="sql-box">
<summary>Consulta SQL ejecutada</summary>
<pre><code><?= e($sql) ?>;

-- Parámetros: <?= e(json_encode($parametros, JSON_UNESCAPED_UNICODE)) ?></code></pre>
</details>
<?php endif; ?>
</section>
</main>
<?php
require_once __DIR__ . '/includes/footer.php';
