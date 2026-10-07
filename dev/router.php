<?php
// Router para el servidor embebido de PHP. Emula las reglas del .htaccess de producción:
// si el archivo existe se sirve tal cual, si no, todo pasa por index.php (Bitdix).
// Solo para desarrollo local: en staging y producción manda el .htaccess de Apache.

$ruta = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$archivo = realpath(__DIR__ . '/..' . $ruta);

if ($ruta !== '/' && $archivo !== false && is_file($archivo)) {
    return false;
}

chdir(__DIR__ . '/..');
require 'index.php';
