<?php
// includes/env.php
declare(strict_types=1);

/**
 * Carrega o autoload do Composer (Dotenv, Stripe, etc)
 * Base path = raiz do projeto (C:\xampp\htdocs\os)
 */
$basePath = dirname(__DIR__);
$autoload = $basePath . '/vendor/autoload.php';

if (is_file($autoload)) {
    require_once $autoload;
}

/**
 * Usa vlucas/phpdotenv para carregar o .env UMA única vez
 */
if (!function_exists('load_env_once')) {
    function load_env_once(): void {
        static $loaded = false;
        if ($loaded) {
            return;
        }

        $basePath = dirname(__DIR__);
        $envFile  = $basePath . '/.env';

        if (is_file($envFile)) {
            if (class_exists(\Dotenv\Dotenv::class)) {
                $dotenv = \Dotenv\Dotenv::createImmutable($basePath);
                $dotenv->safeLoad(); // não explode se faltar alguma variável
            }
        }

        $loaded = true;
    }
}

/**
 * Helper genérico env() — pega variáveis do .env
 */
if (!function_exists('env')) {
    function env(string $key, ?string $default = null): ?string {
        load_env_once();

        $val = $_ENV[$key]     ?? null;
        if ($val === null) $val = $_SERVER[$key] ?? null;
        if ($val === null) $val = getenv($key);

        if ($val === false || $val === null || $val === '') {
            return $default;
        }
        return $val;
    }
}

/**
 * Compat: mp_env() pra não quebrar arquivos antigos (mp_http.php, mp_whoami.php)
 */
if (!function_exists('mp_env')) {
    function mp_env(string $key, ?string $default = null): ?string {
        return env($key, $default);
    }
}
