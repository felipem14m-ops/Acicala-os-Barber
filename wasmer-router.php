<?php

// Router para el servidor embebido de PHP en Wasmer Edge.
// Sirve los archivos reales de public/ y manda todo lo demás a Laravel
// (incluidas rutas con extensión como /storage/barbers/foto.jpg).

$publicPath = __DIR__.'/public';
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');

if ($uri !== '/' && is_file($publicPath.$uri)) {
    return false;
}

require_once $publicPath.'/index.php';
