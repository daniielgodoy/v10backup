<?php
// includes/logout.php
declare(strict_types=1);

require_once __DIR__ . '/auth_guard.php';

// Encerra a sessão (já limpa v10_keep + cookie da sessão)
destroy_session();

// Decide resposta:
// - JSON apenas quando for AJAX / Accept JSON / POST
// - Caso contrário: redirect para login
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
  && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

$wantsJson = $isAjax
  || (isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
  || ($method === 'POST');

if ($wantsJson) {
  header_remove('Content-Type');
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
  exit;
}

header('Location: ../login.php');
exit;
