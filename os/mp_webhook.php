<?php
// includes/mp_webhook.php
declare(strict_types=1);

require_once __DIR__ . '/mysqli.php';
require_once __DIR__ . '/mp_http.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

function get_header(string $name): string {
    $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    return $_SERVER[$key] ?? '';
}

/**
 * Valida assinatura MP (x-signature).
 * MP envia: "ts=...,v1=hash"
 * O manifest usado é do padrão recente:
 * "id:<data.id>;request-id:<x-request-id>;ts:<ts>;"
 */
function validate_mp_signature(string $secret): bool {
    $sig = get_header('x-signature');
    $reqId = get_header('x-request-id');
    if ($sig === '' || $reqId === '') return false;

    $parts = [];
    foreach (explode(',', $sig) as $p) {
        [$k,$v] = array_map('trim', explode('=', $p, 2));
        $parts[$k] = $v;
    }
    $ts = $parts['ts'] ?? '';
    $v1 = $parts['v1'] ?? '';
    if ($ts === '' || $v1 === '') return false;

    $dataId = $_GET['data.id'] ?? '';
    if ($dataId === '') return false;

    $manifest = "id:$dataId;request-id:$reqId;ts:$ts;";
    $expected = hash_hmac('sha256', $manifest, $secret);

    return hash_equals($expected, $v1);
}

// assinatura pode falhar em algumas épocas se MP mudar; loge e siga se precisar. :contentReference[oaicite:9]{index=9}
$secret = (string)env('MP_WEBHOOK_SECRET', '');
if ($secret !== '' && !validate_mp_signature($secret)) {
    http_response_code(401);
    echo "invalid signature";
    exit;
}

$type  = $_GET['type'] ?? $_GET['topic'] ?? '';
$dataId= $_GET['data.id'] ?? '';

$payload = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
if ($dataId === '' && isset($payload['data']['id'])) {
    $dataId = (string)$payload['data']['id'];
}

if ($type === 'subscription_preapproval' || $type === 'preapproval') {

    // 1) busca preapproval no MP
    $pre = mp_request("GET", "/preapproval/" . urlencode($dataId));
    $status = $pre['status'] ?? '';
    $extRef = $pre['external_reference'] ?? '';

    // extRef: "tenant:ID|sub:ID|inv:ID"
    preg_match('~tenant:(\d+)\|sub:(\d+)\|inv:(\d+)~', $extRef, $m);
    $tenantId = isset($m[1]) ? (int)$m[1] : 0;

    if ($tenantId <= 0) {
        http_response_code(200);
        echo "ok";
        exit;
    }

    if ($status === 'authorized') {
        // ativa local
        $periodEnd = date('Y-m-d H:i:s', strtotime('+30 days'));

        $conn->begin_transaction();

        $st = $conn->prepare("
            UPDATE tenant_subscriptions
               SET status='active',
                   started_at=COALESCE(started_at, NOW()),
                   current_period_start=COALESCE(current_period_start, NOW()),
                   current_period_end=?,
                   last_payment_at=NOW(),
                   gateway='mercadopago',
                   gateway_subscription_id=?,
                   gateway_last_status=?,
                   updated_at=NOW()
             WHERE tenant_id=? LIMIT 1
        ");
        $st->bind_param('sssi', $periodEnd, $dataId, $status, $tenantId);
        $st->execute(); $st->close();

        $st2 = $conn->prepare("
            UPDATE billing_invoices
               SET status='paid',
                   paid_at=NOW(),
                   gateway='mercadopago',
                   gateway_subscription_id=?,
                   updated_at=NOW()
             WHERE tenant_id=? AND status='pending'
             ORDER BY created_at DESC
             LIMIT 1
        ");
        $st2->bind_param('si', $dataId, $tenantId);
        $st2->execute(); $st2->close();

        $st3 = $conn->prepare("UPDATE tenants SET status='ativo' WHERE id=? LIMIT 1");
        $st3->bind_param('i', $tenantId);
        $st3->execute(); $st3->close();

        $st4 = $conn->prepare("UPDATE login SET is_active=1 WHERE tenant_id=? AND role='admin'");
        $st4->bind_param('i', $tenantId);
        $st4->execute(); $st4->close();

        $conn->commit();
    }

    if (in_array($status, ['cancelled','paused'], true)) {
        $st = $conn->prepare("
            UPDATE tenant_subscriptions
               SET status=?,
                   gateway_last_status=?,
                   updated_at=NOW()
             WHERE tenant_id=? LIMIT 1
        ");
        $st->bind_param('ssi', $status, $status, $tenantId);
        $st->execute(); $st->close();

        // aqui você decide política: desativar tenant no cancelamento, etc.
    }

    http_response_code(200);
    echo "ok";
    exit;
}

// outros tópicos
http_response_code(200);
echo "ok";
