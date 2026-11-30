# Sitio con base de datos (demo en vivo)

El mismo sitio PHP de la Clase 5, ahora **conectado a MySQL** (base `mi_sitio_web` del TP6) con PDO y consultas preparadas.

| Página | Qué hace en la base de datos |
|---|---|
| `contacto.php` | **INSERT** en `consultas` (los países salen de `paises`) |
| `consultas.php` | **SELECT** (INNER JOIN con `paises`), **UPDATE** (atendida/pendiente) y **DELETE** |
| `buscar.php` | **SELECT** con INNER JOIN sobre `publicaciones`, `usuarios`, `categorias`, `estados_publicacion` y `publicacion_etiqueta` |

## Preparación (una sola vez)
1. Copiar la carpeta del repo a `C:\xampp\htdocs\sitio_web\` (queda `sitio_bd` adentro).
2. En XAMPP iniciar **Apache** y **MySQL**.
3. En phpMyAdmin importar `tp6/schema.sql` y luego `tp6/consultas.sql`.
4. Si no existe `sitio_bd/.env`, copiar `.env.example` como `.env` (XAMPP: usuario `root`, sin contraseña).
5. Abrir `http://localhost/sitio_web/sitio_bd/`.

## Guion para mostrarle al profe
1. Pantalla dividida: a la izquierda el sitio, a la derecha phpMyAdmin → `mi_sitio_web` → tabla `consultas` → **Examinar**.
2. En `contacto.php` enviar una consulta → en phpMyAdmin apretar **F5**: aparece la fila nueva (el sitio muestra su número `#N`).
3. En `consultas.php` activar «Actualizar solo cada 4 s», pulsar **Marcar atendida** → cambia la columna `atendida` de 0 a 1.
4. Pulsar **Eliminar** → la fila desaparece de la tabla.
5. En `buscar.php` buscar «HTML» → abrir «Consulta SQL ejecutada» para mostrar el INNER JOIN.
6. Seguridad: probar `' OR 1=1 --` en el buscador (no devuelve todo: es un parámetro, no SQL) y un `<script>` en el motivo (se guarda tal cual en la base pero se muestra escapado).
7. Extra: en la pestaña SQL de phpMyAdmin ejecutar `SELECT * FROM consultas ORDER BY id_consulta DESC;`.

## Notas
- El panel es solo para demostración local: no tiene inicio de sesión.
- Todas las consultas usan marcadores (`:nombre`/`?`), nunca se concatena texto del usuario en el SQL.
- Si aparece «No se pudo usar la base de datos», revisar que MySQL esté iniciado y que se hayan importado los dos `.sql`.
