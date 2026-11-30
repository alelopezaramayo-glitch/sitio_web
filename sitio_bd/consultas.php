<?php
/**
 * consultas.php — Panel de consultas: CRUD en vivo sobre la tabla `consultas`.
 *   READ   : lista las consultas (INNER JOIN con paises), con filtro por estado.
 *   UPDATE : marcar una consulta como atendida / pendiente.
 *   DELETE : eliminar una consulta.
 *   (CREATE ocurre en contacto.php.)
 * Panel de demostración local: no tiene inicio de sesión.
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/funciones.php';

$csrf = token_csrf();   // inicia la sesión antes de enviar HTML

$estadosValidos = ['', 'pendientes', 'atendidas'];

// --- Acciones por POST (actualizar / eliminar) y redirección (patrón Post/Redirect/Get) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = entrada_post('accion');
    $id     = entrada_post('id_consulta');
    $estado = entrada_post('estado');
    $auto   = entrada_post('auto') === '1';
    if (!in_array($estado, $estadosValidos, true)) {
        $estado = '';
    }

    if (!token_csrf_valido()) {
        $_SESSION['flash'] = ['tipo' => 'error', 'texto' => 'La sesión del formulario expiró. Volvé a intentarlo.'];
    } elseif (!ctype_digit($id) || (int) $id < 1 || !in_array($accion, ['atendida', 'pendiente', 'eliminar'], true)) {
        $_SESSION['flash'] = ['tipo' => 'error', 'texto' => 'La acción solicitada no es válida.'];
    } else {
        try {
            if ($accion === 'eliminar') {
                $st = db()->prepare('DELETE FROM consultas WHERE id_consulta = :id');
                $st->execute([':id' => (int) $id]);
                $texto = $st->rowCount() > 0 ? "Consulta #$id eliminada de la base de datos." : "La consulta #$id no existe.";
            } else {
                $st = db()->prepare('UPDATE consultas SET atendida = :valor WHERE id_consulta = :id');
                $st->execute([':valor' => $accion === 'atendida' ? 1 : 0, ':id' => (int) $id]);
                $texto = $st->rowCount() > 0
                    ? "Consulta #$id marcada como " . ($accion === 'atendida' ? 'atendida' : 'pendiente') . '.'
                    : "La consulta #$id no existe.";
            }
            $_SESSION['flash'] = ['tipo' => 'ok', 'texto' => $texto];
        } catch (PDOException $e) {
            $_SESSION['flash'] = ['tipo' => 'error', 'texto' => mensaje_error_bd($e)];
        }
    }

    $query = array_filter(['estado' => $estado, 'auto' => $auto ? '1' : ''], static fn ($v) => $v !== '');
    header('Location: consultas.php' . ($query ? '?' . http_build_query($query) : ''));
    exit;
}

// --- Lectura (GET) ---
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$estado = entrada_get('estado');
if (!in_array($estado, $estadosValidos, true)) {
    $estado = '';
}
$auto = entrada_get('auto') === '1';

$consultas = [];
$total     = ['pendientes' => 0, 'atendidas' => 0];
$errorBd   = '';

$sql = 'SELECT q.id_consulta, q.nombre, q.email, q.edad, pa.nombre AS pais, q.motivo, q.atendida, q.created_at
FROM consultas q
INNER JOIN paises pa ON pa.id_pais = q.id_pais';
if ($estado === 'pendientes') {
    $sql .= "\nWHERE q.atendida = 0";
} elseif ($estado === 'atendidas') {
    $sql .= "\nWHERE q.atendida = 1";
}
$sql .= "\nORDER BY q.id_consulta DESC";

try {
    $consultas = db()->query($sql)->fetchAll();
    foreach (db()->query('SELECT atendida, COUNT(*) AS cantidad FROM consultas GROUP BY atendida') as $fila) {
        $total[(int) $fila['atendida'] === 1 ? 'atendidas' : 'pendientes'] = (int) $fila['cantidad'];
    }
} catch (PDOException $e) {
    $errorBd = mensaje_error_bd($e);
}

$titulo_pagina        = 'Consultas';
$encabezado_subtitulo = 'Panel de consultas recibidas por el formulario de contacto.';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>
<main id="contenido-principal">
<section class="content-card" aria-labelledby="titulo-consultas">
<h2 id="titulo-consultas">Consultas recibidas</h2>
<p>Los datos se leen en vivo de la tabla <code>consultas</code> de la base <strong>mi_sitio_web</strong>. Cada acción de esta página ejecuta una sentencia SQL real: <code>SELECT</code> al listar, <code>UPDATE</code> al marcar y <code>DELETE</code> al eliminar.</p>

<?php if ($flash): ?>
<div class="alert <?= $flash['tipo'] === 'ok' ? 'alert-ok' : 'alert-error' ?>" role="<?= $flash['tipo'] === 'ok' ? 'status' : 'alert' ?>">
<p><?= e($flash['texto']) ?></p>
</div>
<?php endif; ?>

<?php if ($errorBd !== ''): ?>
<div class="alert alert-error" role="alert"><p><?= e($errorBd) ?></p></div>
<?php else: ?>

<p class="panel-resumen">
<strong>Total:</strong> <?= $total['pendientes'] + $total['atendidas'] ?>
· <strong>Pendientes:</strong> <?= $total['pendientes'] ?>
· <strong>Atendidas:</strong> <?= $total['atendidas'] ?>
</p>

<nav class="panel-filtros" aria-label="Filtrar consultas">
<a class="button-link<?= $estado === '' ? ' is-current' : '' ?>" href="consultas.php<?= $auto ? '?auto=1' : '' ?>">Todas</a>
<a class="button-link<?= $estado === 'pendientes' ? ' is-current' : '' ?>" href="consultas.php?estado=pendientes<?= $auto ? '&amp;auto=1' : '' ?>">Pendientes</a>
<a class="button-link<?= $estado === 'atendidas' ? ' is-current' : '' ?>" href="consultas.php?estado=atendidas<?= $auto ? '&amp;auto=1' : '' ?>">Atendidas</a>
<?php $paramsAuto = array_filter(['estado' => $estado, 'auto' => $auto ? '' : '1']); ?>
<a class="button-link" href="consultas.php<?= $paramsAuto ? '?' . e(http_build_query($paramsAuto)) : '' ?>"><?= $auto ? 'Detener actualización automática' : 'Actualizar solo cada 4 s' ?></a>
</nav>

<?php if (!$consultas): ?>
<p>No hay consultas para mostrar. Enviá una desde <a href="contacto.php">Contacto</a> y aparecerá acá.</p>
<?php else: ?>
<div class="table-wrap">
<table class="data-table">
<caption class="visually-hidden">Consultas recibidas</caption>
<thead>
<tr><th scope="col">N°</th><th scope="col">Fecha</th><th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Edad</th><th scope="col">País</th><th scope="col">Motivo</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr>
</thead>
<tbody>
<?php foreach ($consultas as $c): ?>
<tr>
<th scope="row">#<?= (int) $c['id_consulta'] ?></th>
<td><?= e((string) $c['created_at']) ?></td>
<td><?= e($c['nombre']) ?></td>
<td><?= e($c['email']) ?></td>
<td><?= (int) $c['edad'] ?></td>
<td><?= e($c['pais']) ?></td>
<td class="celda-motivo"><?= e($c['motivo']) ?></td>
<td><?= (int) $c['atendida'] === 1 ? '<span class="badge badge-ok">Atendida</span>' : '<span class="badge badge-pend">Pendiente</span>' ?></td>
<td class="celda-acciones">
<form action="consultas.php" method="post">
<input type="hidden" name="csrf" value="<?= e($csrf) ?>">
<input type="hidden" name="id_consulta" value="<?= (int) $c['id_consulta'] ?>">
<input type="hidden" name="estado" value="<?= e($estado) ?>">
<input type="hidden" name="auto" value="<?= $auto ? '1' : '' ?>">
<button type="submit" class="btn-small" name="accion" value="<?= (int) $c['atendida'] === 1 ? 'pendiente' : 'atendida' ?>"><?= (int) $c['atendida'] === 1 ? 'Marcar pendiente' : 'Marcar atendida' ?></button>
<button type="submit" class="btn-small btn-danger" name="accion" value="eliminar" onclick="return confirm('¿Eliminar la consulta #<?= (int) $c['id_consulta'] ?>?');">Eliminar</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endif; ?>

<details class="sql-box">
<summary>Consulta SQL que genera esta lista</summary>
<pre><code><?= e($sql) ?>;</code></pre>
</details>
<?php endif; ?>
</section>
</main>
<?php if ($auto): ?>
<script>setTimeout(function () { window.location.reload(); }, 4000);</script>
<?php endif; ?>
<?php
require_once __DIR__ . '/includes/footer.php';
