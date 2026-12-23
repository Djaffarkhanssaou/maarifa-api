<?php

/*
 * Utilisé par « php artisan serve ». La page d'administration passe par Laravel, pour recevoir
 * les en-têtes de sécurité. Les fichiers cachés ne sont jamais envoyés.
 */
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

if (preg_match('#/\.#', $path)) {
    http_response_code(404);

    return true;
}
if (in_array(rtrim($path, '/'), ['/admin', '/admin/index.html'], true)) {
    $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = getcwd().'/index.php';
    unset($_SERVER['PATH_INFO']);
    require getcwd().'/index.php';

    return true;
}

return require __DIR__.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
