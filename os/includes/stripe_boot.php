<?php
// includes/stripe_boot.php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/env.php'; // já existe (usa mp_env)

use Stripe\Stripe;

/**
 * Pega a secret key da Stripe do .env
 */
function stripe_secret_key(): string {
    $key = mp_env('STRIPE_SECRET_KEY');
    if (!$key) {
        throw new RuntimeException('STRIPE_SECRET_KEY não configurada no .env');
    }
    return $key;
}

/**
 * Pega a public key da Stripe do .env (caso queira usar no front depois)
 */
function stripe_public_key(): string {
    return (string)(mp_env('STRIPE_PUBLIC_KEY') ?? '');
}

/**
 * Pega o segredo do webhook da Stripe
 */
function stripe_webhook_secret(): string {
    return (string)(mp_env('STRIPE_WEBHOOK_SECRET') ?? '');
}

/**
 * Define a API key global da Stripe
 */
function stripe_init(): void {
    Stripe::setApiKey(stripe_secret_key());
}
