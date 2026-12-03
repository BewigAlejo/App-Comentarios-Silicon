<?php

/**
 * Configuración de la aplicación.
 *
 * Las credenciales se obtienen exclusivamente del entorno del proceso PHP.
 * No se cargan archivos .env ni se incluyen valores por defecto privilegiados.
 */

function app_config_env(string $name): ?string
{
    $value = getenv($name);

    if ($value === false && isset($_SERVER[$name])) {
        $value = (string) $_SERVER[$name];
    }

    if ($value === false && isset($_ENV[$name])) {
        $value = (string) $_ENV[$name];
    }

    return $value === false ? null : $value;
}

function app_config_required(string $name): string
{
    $value = app_config_env($name);

    if ($value === null || $value === '') {
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, 'Configuración de base de datos incompleta: falta ' . $name . PHP_EOL);
            exit(1);
        }

        error_log('Configuración de base de datos incompleta: falta ' . $name);
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Configuración de base de datos incompleta']);
        exit;
    }

    return $value;
}

function app_config_optional(string $name, string $default = ''): string
{
    $value = app_config_env($name);

    return $value === null ? $default : $value;
}

define('DB_HOST', app_config_required('DB_HOST'));
define('DB_NAME', app_config_required('DB_NAME'));
define('DB_USER', app_config_required('DB_USER'));
define('DB_PASS', app_config_optional('DB_PASS'));
