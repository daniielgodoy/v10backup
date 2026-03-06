<?php
// includes/gerar_pdf_os.php
// Sistema Híbrido: A4 (Grade/Escala) OU Térmica 80mm
// ARQUIVO: GERAÇÃO DA ORDEM DE SERVIÇO (ENTRADA)
// Usa a coluna 'print_type' do banco de dados.

declare(strict_types=1);
mb_internal_encoding('UTF-8');
header_remove('X-Powered-By');

require_once __DIR__ . '/mysqli.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

/* ── Sessão / contexto ── */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$tenant_id = isset($_SESSION['tenant_id']) ? (int)$_SESSION['tenant_id'] : null;
$shop_id   = isset($_SESSION['shop_id'])   ? (int)$_SESSION['shop_id']   : null;
$user_id   = isset($_SESSION['user_id'])   ? (int)$_SESSION['user_id']   : 0;

/* ── Helpers de schema ── */
function table_has_col(mysqli $conn, string $table, string $col): bool {
    static $cache = [];
    $k = $table . '|' . $col;
    if (isset($cache[$k])) return $cache[$k];
    $q = $conn->prepare("
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = ?
        AND COLUMN_NAME = ?
      LIMIT 1
  ");
    $q->bind_param('ss', $table, $col);
    $q->execute();
    $q->store_result();
    $ok = $q->num_rows > 0;
    $q->close();
    return $cache[$k] = $ok;
}

function table_exists(mysqli $conn, string $table): bool {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];

    $sql = "
    SELECT 1
      FROM INFORMATION_SCHEMA.TABLES
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = ?
      LIMIT 1
  ";
    $q = $conn->prepare($sql);
    $q->bind_param('s', $table);
    $q->execute();
    $q->store_result();
    $ok = $q->num_rows > 0;
    $q->close();
    return $cache[$table] = $ok;
}

function first_existing_col(mysqli $conn, string $table, array $cands): ?string {
    foreach ($cands as $c) {
        if (table_has_col($conn, $table, $c)) return $c;
    }
    return null;
}

/* ── Normaliza/sanitiza caminho de logo vindo do banco ── */
function normalize_logo_src(?string $src, string $default = '../logo.png'): string {
    $src = trim((string)$src);
    if ($src === '') return $default;
    if (stripos($src, 'data:image/') === 0) return $src;
    if (preg_match('~^https?://~i', $src)) return $src;
    if ($src[0] === '/') return $src;
    if (!preg_match('~^[a-zA-Z0-9/_\.\-]+$~', $src)) return $default;
    if (str_starts_with($src, '../') || str_starts_with($src, './')) return $src;
    return '../' . ltrim($src, '/');
}

/**
 * Busca a logo e PREFERÊNCIAS (Focado em 'print_type' para OS)
 */
function get_print_prefs(mysqli $conn, ?int $tenant_id, ?int $shop_id, int $user_id = 0): array {
    $res = [
        'logo' => null,
        'address' => '',
        'phone' => '',
        'print_type' => 'A4' // Padrão
    ];

    $tryTable = function(string $table, array $colCands, string $whereSql, string $types, array $params) use ($conn): ?string {
        if (!table_exists($conn, $table)) return null;
        $col = first_existing_col($conn, $table, $colCands);
        if (!$col) return null;
        $sql = "SELECT NULLIF(TRIM(COALESCE($col,'')),'') FROM $table WHERE $whereSql LIMIT 1";
        $q = $conn->prepare($sql);
        $q->bind_param($types, ...$params);
        $q->execute();
        $q->bind_result($logo);
        $has = $q->fetch();
        $q->close();
        if ($has && !empty($logo)) return (string)$logo;
        return null;
    };

    $colCandsLogo = ['print_logo_url','logo_url','logo_path','logo_src','logo','logo_file','brand_logo','print_logo','avatar_url'];

    if ($tenant_id !== null && $shop_id !== null && table_exists($conn, 'shop_print_prefs')) {
        $hasLogo = table_has_col($conn, 'shop_print_prefs', 'print_logo_url');
        $hasAddr = table_has_col($conn, 'shop_print_prefs', 'print_address');
        $hasPhone = table_has_col($conn, 'shop_print_prefs', 'print_phone');
        $hasType = table_has_col($conn, 'shop_print_prefs', 'print_type');

        $selects = [];
        if($hasLogo) $selects[] = "print_logo_url"; else $selects[] = "''";
        if($hasAddr) $selects[] = "print_address"; else $selects[] = "''";
        if($hasPhone) $selects[] = "print_phone"; else $selects[] = "''";
        if($hasType) $selects[] = "print_type"; else $selects[] = "''";

        $sql = "SELECT " . implode(',', $selects) . " FROM shop_print_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1";
        $q = $conn->prepare($sql);
        $q->bind_param('ii', $tenant_id, $shop_id);
        $q->execute();
        $q->bind_result($dbLogo, $dbAddr, $dbPhone, $dbType);
        if ($q->fetch()) {
            if ($dbLogo) $res['logo'] = $dbLogo;
            if ($dbAddr) $res['address'] = $dbAddr;
            if ($dbPhone) $res['phone'] = $dbPhone;
            // AQUI: Lê apenas print_type, ignorando print_type_warranty
            if ($dbType && in_array($dbType, ['A4', 'TERMICA_80'])) $res['print_type'] = $dbType;
        }
        $q->close();
    }

    if (!$res['logo']) {
         if ($tenant_id) {
             foreach(['tenants','empresas'] as $t) {
                 $l = $tryTable($t, $colCandsLogo, 'id=?', 'i', [$tenant_id]);
                 if($l) { $res['logo'] = $l; break; }
             }
         }
    }

    $GLOBALS['PRINT_ADDRESS'] = $res['address'];
    $GLOBALS['PRINT_PHONE']   = $res['phone'];

    return $res;
}

/* ── Entrada ── */
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { http_response_code(400); echo 'ID inválido.'; exit; }

/* ── WHERE dinâmico ── */
$where  = "os.id = ?";
$types  = "i";
$params = [$id];

if ($tenant_id !== null && table_has_col($conn, 'ordens_servico', 'tenant_id')) {
    $where .= " AND os.tenant_id = ?";
    $types .= "i";
    $params[] = $tenant_id;
}
if ($shop_id !== null && table_has_col($conn, 'ordens_servico', 'shop_id')) {
    $where .= " AND os.shop_id = ?";
    $types .= "i";
    $params[] = $shop_id;
}

/* ── Colunas Opcionais ── */
$assinSelect = "";
$assinatura_col = first_existing_col($conn, 'ordens_servico', ['assinatura_path','assinatura_url','assinatura_img','assinatura_cliente','assinatura','signature_path','signature_img','signature']);
if ($assinatura_col) $assinSelect = ", COALESCE(os.$assinatura_col,'') AS assinatura_src";

$techSigSelect = "";
$techSigCol = first_existing_col($conn, 'ordens_servico', ['assinatura_tecnico_path', 'tech_signature_path']);
if ($techSigCol) $techSigSelect = ", COALESCE(os.$techSigCol,'') AS assinatura_tecnico_src";

$payMomSelect = "";
$has_paymom = table_has_col($conn, 'ordens_servico', 'pagamento_momento');
if ($has_paymom) $payMomSelect = ", COALESCE(os.pagamento_momento,'') AS pagamento_momento";

/* ── Busca OS ── */
$sql = "
  SELECT
    os.id, os.nome, os.cpf, os.telefone,
    os.modelo, os.servico, os.status,
    os.data_entrada, os.hora_entrada, os.observacao,

    COALESCE(os.valor_pix,0)            AS valor_pix,
    COALESCE(os.valor_dinheiro,0)       AS valor_dinheiro,
    COALESCE(os.valor_credito,0)        AS valor_credito,
    COALESCE(os.valor_debito,0)         AS valor_debito,
    COALESCE(os.valor_dinheiro_pix,0)   AS valor_dinheiro_pix,
    COALESCE(os.valor_cartao,0)         AS valor_cartao,
    COALESCE(os.valor_total,0)          AS valor_total,

    COALESCE(os.senha_padrao,'')        AS senha_padrao,
    COALESCE(os.senha_escrita,'')       AS senha_escrita,
    COALESCE(os.pagamento_tipo,'')      AS pagamento_tipo,
    COALESCE(os.metodo_pagamento,'')    AS metodo_pagamento
    $assinSelect
    $techSigSelect
    $payMomSelect,

    COALESCE(cli.cep, '') AS cli_cep,
    COALESCE(cli.logradouro, '') AS cli_logradouro,
    COALESCE(cli.numero, '') AS cli_numero,
    COALESCE(cli.bairro, '') AS cli_bairro,
    COALESCE(cli.cidade, '') AS cli_cidade,
    COALESCE(cli.uf, '') AS cli_uf
  FROM ordens_servico os
  LEFT JOIN clientes cli
    ON REPLACE(REPLACE(REPLACE(os.cpf,'.',''),'-',''),' ','')
     = REPLACE(REPLACE(REPLACE(cli.cpf,'.',''),'-',''),' ','')
  WHERE $where
  LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$os = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$os) { http_response_code(404); echo 'OS não encontrada.'; exit; }

/* ── PREPARAÇÃO DE DADOS (Comum aos dois layouts) ── */
$h   = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$fmt = fn($n) => number_format((float)$n, 2, ',', '.');
$g   = fn($k) => isset($os[$k]) ? trim((string)$os[$k]) : '';

$dataBR = $g('data_entrada') ? date('d/m/Y', strtotime($g('data_entrada'))) : '';
$horaBR = $g('hora_entrada') ?: '';

// Valores
$valor_dinpix = (float)$os['valor_dinheiro_pix'];
$valor_cartao = (float)$os['valor_cartao'];
if ($valor_dinpix <= 0)  $valor_dinpix = (float)$os['valor_pix'] + (float)$os['valor_dinheiro'];
if ($valor_cartao <= 0)  $valor_cartao = (float)$os['valor_credito'] + (float)$os['valor_debito'];

// Status Pagamento
$map = ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ö'=>'o','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c'];
$pgtoEntrada  = false;
$pgtoRetirada = false;
$momento_raw = $has_paymom ? $g('pagamento_momento') : '';
if ($momento_raw !== '') {
    $m = mb_strtolower($momento_raw, 'UTF-8');
    $m = strtr($m, $map);
    $m = str_replace(' ', '', preg_replace('/[^a-z ]+/', ' ', $m));
    $pgtoEntrada  = in_array($m, ['entrada','naentrada'], true);
    $pgtoRetirada = in_array($m, ['retirada','naretirada'], true);
}
if (!$pgtoEntrada && !$pgtoRetirada) {
    // Fallback antigo
    $txt = (string)($os['pagamento_tipo'] ?? '') . ' ' . (string)($os['metodo_pagamento'] ?? '');
    $t = mb_strtolower(trim($txt), 'UTF-8');
    $t = strtr($t, $map);
    $temEntrada  = strpos($t, 'entrada') !== false;
    $temRetirada = strpos($t, 'retirada') !== false;
    if ($temEntrada && $temRetirada) {
        $pgtoEntrada = strrpos($t, 'entrada') > strrpos($t, 'retirada');
        $pgtoRetirada = !$pgtoEntrada;
    } else {
        $pgtoEntrada = $temEntrada;
        $pgtoRetirada = $temRetirada;
    }
    if (!$pgtoEntrada && !$pgtoRetirada && trim($txt) !== '') $pgtoRetirada = true;
}

// Configurações e Imagens
$prefs = get_print_prefs($conn, $tenant_id, $shop_id, $user_id);
$LOGO_SRC = normalize_logo_src($prefs['logo'], '');

// Busca Assinaturas
$ASSINATURA_SRC = '';
if (!empty($os['assinatura_src'] ?? '')) {
    $ASSINATURA_SRC = normalize_logo_src((string)$os['assinatura_src'], '');
} else {
    // Fallback file system
    $baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assinaturas' . DIRECTORY_SEPARATOR;
    $webBase = '../assinaturas/';
    $osId = (int)$os['id'];
    foreach (["os_{$osId}.png", "assinatura_os_{$osId}.png"] as $fn) {
        if (is_file($baseDir . $fn)) { $ASSINATURA_SRC = $webBase . $fn; break; }
    }
}
$ASSINATURA_TECNICO_SRC = '';
if (!empty($os['assinatura_tecnico_src'] ?? '')) {
    $ASSINATURA_TECNICO_SRC = normalize_logo_src((string)$os['assinatura_tecnico_src'], '');
}
$enableTechSig = 0;
if ($tenant_id && $shop_id && table_exists($conn, 'shop_ui_prefs')) {
    $q = $conn->prepare("SELECT enable_tech_signature FROM shop_ui_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $q->bind_result($ets);
    if($q->fetch()) $enableTechSig = (int)$ets;
    $q->close();
}


/* ── Lógica Global da Senha Padrão (Usada nos 2 layouts) ── */
$rawSenha = (string)$os['senha_padrao'];
$seq = preg_split('/[^1-9]+/', preg_replace('/\s+/', '', $rawSenha), -1, PREG_SPLIT_NO_EMPTY);
$ordem = [];
$idx = 1;
foreach ($seq as $token) {
  $len = strlen($token);
  for ($j = 0; $j < $len; $j++) {
    $p = (int)$token[$j];
    if ($p >= 1 && $p <= 9 && !isset($ordem[$p])) { $ordem[$p] = $idx++; }
  }
}

// Formatação específica para o cupom térmico (Ex: 1 - 5 - 9)
$sPadraoFmt = implode(' - ', str_split(preg_replace('/[^1-9]/', '', $rawSenha)));
$senha_escrita = $g('senha_escrita');


/* ─────────────────────────────────────────────────────────────────
   DECISÃO DE RENDERIZAÇÃO: TÉRMICA OU A4
   Usa 'print_type' (Configuração de Entrada)
   ───────────────────────────────────────────────────────────────── */
$printType = $prefs['print_type']; // 'A4' ou 'TERMICA_80'

if ($printType === 'TERMICA_80') {
    // =============================================================
    // LAYOUT TÉRMICO 80MM (BASEADO NA IMAGEM ENVIADA)
    // =============================================================
    ?>
    <!DOCTYPE html>
    <html lang="pt-br">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>OS #<?= $os['id'] ?></title>
        <style>
            @page {
                size: 80mm auto;
                margin: 0;
            }
            
            /* GARANTIA DE TUDO ABSOLUTAMENTE NEGRITO NA TÉRMICA */
            * { 
                font-weight: 900 !important; 
                color: #000 !important; 
            }

            body {
                width: 72mm; /* Reduzido para dar margem de segurança e não cortar a direita */
                margin: 0 auto;
                font-family: 'Courier New', Courier, monospace; 
                line-height: 1.3;
                padding: 2mm 1mm 5mm 1mm;
                box-sizing: border-box; /* Impede que o padding aumente a largura total */
            }
            
            .flex { display: flex; justify-content: space-between; align-items: flex-start; }
            .flex-baseline { display: flex; justify-content: space-between; align-items: baseline; }
            .col { flex: 1; }
            .text-right { text-align: right; }
            
            /* Linha tracejada (exatamente como na imagem) */
            .dashed { border-bottom: 2px dashed #000; margin: 6px 0; }
            
            /* Header */
            .logo { max-width: 32mm; max-height: 18mm; object-fit: contain; filter: grayscale(100%) contrast(200%); }
            .company-info { font-size: 11px; text-align: right; }

            /* Título e Data */
            .os-title { font-size: 24px; margin-top: 4px; }
            .os-date { font-size: 13px; }

            /* Textos Base (Label em cima, Valor embaixo) */
            .block { margin-bottom: 6px; }
            .label { font-size: 10px; text-transform: uppercase; margin-bottom: 1px; }
            .val { font-size: 14px; word-wrap: break-word; }

            /* Senhas na mesma linha */
            .inline-block { font-size: 14px; margin-bottom: 3px; }

            /* Status do Pagamento */
            .payment-checks { font-size: 11px; margin-top: 8px; }

            /* Assinaturas */
            .signatures { margin-top: 15px; }
            .sig-box { width: 45%; text-align: center; }
            .sig-img { height: 12mm; max-width: 100%; object-fit: contain; filter: grayscale(100%) brightness(0); display: block; margin: 0 auto; }
            .sig-line { border-top: 1px solid #000; margin-top: 2px; }
            .sig-label { font-size: 8px; margin-top: 2px; text-transform: uppercase; }

            /* Footer */
            .legal { font-size: 10px; text-align: justify; margin-top: 15px; line-height: 1.1; }
            
            @media print {
                body { width: 100%; background: #fff; }
                .noprint { display: none; }
            }
        </style>
    </head>
    <body onload="setTimeout(print, 100)">
        
        <div class="flex">
            <div>
                <?php if($LOGO_SRC): ?>
                    <img src="<?= $h($LOGO_SRC) ?>" class="logo">
                <?php else: ?>
                    <div style="font-size:16px;">SISTEMA</div>
                <?php endif; ?>
            </div>
            <div class="company-info">
                <?= $prefs['address'] ? nl2br($h($prefs['address'])) . '<br>' : '' ?>
                <?= $prefs['phone'] ? 'Tel: ' . $h($prefs['phone']) : '' ?>
            </div>
        </div>

        <div class="flex-baseline" style="margin-top: 2px;">
            <div class="os-title">OS #<?= $os['id'] ?></div>
            <div class="os-date"><?= $dataBR ?> - <?= $horaBR ?></div>
        </div>

        <div class="dashed"></div>

        <div class="block">
            <div class="label">CLIENTE:</div>
            <div class="val"><?= strtoupper($h($g('nome'))) ?></div>
        </div>
        
        <div class="flex block">
            <div class="col">
                <div class="label">CPF:</div>
                <div class="val"><?= $h($g('cpf')) ?></div>
            </div>
            <div class="col text-right">
                <div class="label">TELEFONE:</div>
                <div class="val"><?= $h($g('telefone')) ?></div>
            </div>
        </div>

        <div class="dashed"></div>

        <div class="flex block">
            <div class="col">
                <div class="label">MODELO:</div>
                <div class="val"><?= $h($g('modelo')) ?></div>
            </div>
            <div class="col text-right">
                <div class="label">SERVIÇO:</div>
                <div class="val"><?= $h($g('servico')) ?></div>
            </div>
        </div>

        <?php if ($sPadraoFmt !== '' || $senha_escrita !== ''): ?>
            <div class="block" style="margin-top: 6px;">
                <?php if ($sPadraoFmt !== ''): ?>
                    <div style="display: flex; align-items: center; margin-bottom: 2px;">
                        <div class="label" style="margin-bottom: 0; margin-right: 6px;">SENHA PADRÃO:</div>
                        <div class="val"><?= $h($sPadraoFmt) ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if ($senha_escrita !== ''): ?>
                    <div style="display: flex; align-items: center; margin-bottom: 2px;">
                        <div class="label" style="margin-bottom: 0; margin-right: 6px;">SENHA ESCRITA:</div>
                        <div class="val"><?= $h($senha_escrita) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="block" style="margin-top: 6px;">
            <div class="label">OBSERVAÇÕES:</div>
            <div class="val"><?= nl2br($h($g('observacao'))) ?></div>
        </div>

        <div class="dashed"></div>

        <div class="flex block">
            <div class="col">
                <div class="label">DINHEIRO/PIX:</div>
                <div class="val"><?= $fmt($valor_dinpix) ?></div>
            </div>
            <div class="col text-right">
                <div class="label">CARTÃO:</div>
                <div class="val"><?= $fmt($valor_cartao) ?></div>
            </div>
        </div>

        <div class="flex payment-checks">
            <div class="col">[<?= $pgtoEntrada ? 'X' : ' ' ?>] PAGO NA ENTRADA</div>
            <div class="col text-right">[<?= $pgtoRetirada ? 'X' : ' ' ?>] PAGO NA RETIRADA</div>
        </div>

        <div class="dashed" style="margin-top: 10px;"></div>

        <div class="flex signatures">
            <div class="sig-box">
                <?php if($ASSINATURA_SRC): ?>
                    <img src="<?= $h($ASSINATURA_SRC) ?>" class="sig-img">
                <?php else: ?>
                    <div style="height:12mm;"></div>
                <?php endif; ?>
                <div class="sig-line"></div>
                <div class="sig-label">CLIENTE</div>
            </div>

            <div class="sig-box">
                <?php if($ASSINATURA_TECNICO_SRC): ?>
                    <img src="<?= $h($ASSINATURA_TECNICO_SRC) ?>" class="sig-img">
                <?php else: ?>
                    <div style="height:12mm;"></div>
                <?php endif; ?>
                <div class="sig-line"></div>
                <div class="sig-label">TÉCNICO / ATENDENTE</div>
            </div>
        </div>

        <div class="legal">
            DECLARO estar de acordo com as condições acima.<br>
            Não nos responsabilizamos por chips e cartões de memória.<br>
            Aparelho não retirado em 30 dias poderá ser vendido para custear despesas (Art 1.275 CC).
        </div>
        
    </body>
    </html>
    <?php
    exit; // Encerra aqui para não rodar o código A4 abaixo
}

/* =================================================================
   LAYOUT A4 ORIGINAL (Mantido como fallback)
   ================================================================= */

/* ── Preferência per_page + layout_2 (H/V) ── */
$per_page    = 1;     // 1, 2 ou 4
$layout_mode = '';    // '', '2h' ou '2v'

// Overrides via GET (para testes: ?per_page=2&layout=2v)
$per_page_override = null;
if (isset($_GET['per_page'])) {
    $per_page_override = (int)$_GET['per_page'];
} elseif (isset($_GET['pp'])) {
    $per_page_override = (int)$_GET['pp'];
}

$layout_override = null;
if (isset($_GET['layout'])) {
    $layout_override = strtolower(trim((string)$_GET['layout'])); // '2h' ou '2v'
}

/* Valores vindos do banco */
$per_db      = null;
$layout_db   = null;
$prefs_found = false;

if (table_exists($conn, 'shop_print_prefs')) {

    $hasPer2    = table_has_col($conn, 'shop_print_prefs', 'per2_layout');
    $hasLayout2 = table_has_col($conn, 'shop_print_prefs', 'layout_2');
    $colLayout  = $hasPer2 ? 'per2_layout' : ($hasLayout2 ? 'layout_2' : null);

    // 1) tenant + shop
    if ($tenant_id !== null && $shop_id !== null && table_has_col($conn, 'shop_print_prefs', 'tenant_id') && table_has_col($conn, 'shop_print_prefs', 'shop_id')) {

        if ($colLayout !== null) {
            $sql = "
                SELECT 
                  COALESCE(per_page,1) AS per_page,
                  COALESCE($colLayout,'') AS per2_layout
                  FROM shop_print_prefs
                  WHERE tenant_id = ? AND shop_id = ?
                  LIMIT 1
            ";
            $q = $conn->prepare($sql);
            $q->bind_param('ii', $tenant_id, $shop_id);
            $q->execute();
            $q->bind_result($per_db, $layout_db);
            $prefs_found = (bool)$q->fetch();
            $q->close();
        } elseif (table_has_col($conn, 'shop_print_prefs', 'per_page')) {
            $sql = "
                SELECT COALESCE(per_page,1)
                  FROM shop_print_prefs
                  WHERE tenant_id = ? AND shop_id = ?
                  LIMIT 1
            ";
            $q = $conn->prepare($sql);
            $q->bind_param('ii', $tenant_id, $shop_id);
            $q->execute();
            $q->bind_result($per_db);
            $prefs_found = (bool)$q->fetch();
            $q->close();
        }
    }

    // 2) fallback: só tenant
    if (!$prefs_found && $tenant_id !== null && table_has_col($conn, 'shop_print_prefs', 'tenant_id')) {

        if ($colLayout !== null) {
            $sql = "
                SELECT 
                  COALESCE(per_page,1) AS per_page,
                  COALESCE($colLayout,'') AS per2_layout
                  FROM shop_print_prefs
                  WHERE tenant_id = ?
                  ORDER BY shop_id ASC
                  LIMIT 1
            ";
            $q = $conn->prepare($sql);
            $q->bind_param('i', $tenant_id);
            $q->execute();
            $q->bind_result($per_db, $layout_db);
            $prefs_found = (bool)$q->fetch();
            $q->close();
        } elseif (table_has_col($conn, 'shop_print_prefs', 'per_page')) {
            $sql = "
                SELECT COALESCE(per_page,1)
                  FROM shop_print_prefs
                  WHERE tenant_id = ?
                  ORDER BY shop_id ASC
                  LIMIT 1
            ";
            $q = $conn->prepare($sql);
            $q->bind_param('i', $tenant_id);
            $q->execute();
            $q->bind_result($per_db);
            $prefs_found = (bool)$q->fetch();
            $q->close();
        }
    }

    // 3) fallback global: qualquer linha
    if (!$prefs_found && table_has_col($conn, 'shop_print_prefs', 'per_page')) {

        // Define uma coluna segura para ORDER BY, se existir
        $orderBy = '';
        if (table_has_col($conn, 'shop_print_prefs', 'id')) {
            $orderBy = ' ORDER BY id ASC ';
        } elseif (table_has_col($conn, 'shop_print_prefs', 'shop_id')) {
            $orderBy = ' ORDER BY shop_id ASC ';
        }

        if ($colLayout !== null) {
            $sql = "
                SELECT 
                  COALESCE(per_page,1) AS per_page,
                  COALESCE($colLayout,'') AS per2_layout
                  FROM shop_print_prefs
                  $orderBy
                  LIMIT 1
            ";
            $q = $conn->prepare($sql);
            $q->execute();
            $q->bind_result($per_db, $layout_db);
            $prefs_found = (bool)$q->fetch();
            $q->close();
        } else {
            $sql = "
                SELECT COALESCE(per_page,1)
                  FROM shop_print_prefs
                  $orderBy
                  LIMIT 1
            ";
            $q = $conn->prepare($sql);
            $q->execute();
            $q->bind_result($per_db);
            $prefs_found = (bool)$q->fetch();
            $q->close();
        }
    }
}

/* Decide o per_page final */
if ($per_page_override !== null && $per_page_override > 0) {
    $per_page = $per_page_override;
} elseif ($prefs_found && $per_db !== null) {
    $per_page = (int)$per_db;
} else {
    $per_page = 1;
}

/* Normaliza */
if (!in_array($per_page, [1,2,4], true)) {
    $per_page = 1;
}

/* Decide o layout (2H/2V) só se for 2 por página */
if ($per_page === 2) {
    if ($layout_override !== null && in_array($layout_override, ['2h','2v'], true)) {
        $layout_mode = $layout_override;
    } else {
        $ld = strtoupper(trim((string)$layout_db));
        $layout_mode = ($ld && $ld[0] === 'V') ? '2v' : '2h';
    }
} else {
    $layout_mode = '';
}

/* Layout extra: 2 por página na vertical (mesmo tamanho da opção de 4) */
$is_two_vertical_same4 = ($per_page === 2 && $layout_mode === '2v');

/* ── Geometria da página (A4 em mm) ── */
$is_landscape_two = ($per_page === 2 && !$is_two_vertical_same4);

if ($is_landscape_two) {
  $PAGE_W = 297.0;
  $PAGE_H = 210.0;
} else {
  $PAGE_W = 210.0;
  $PAGE_H = 297.0;
}

/* Card base segue como A4 em pé: 210x297mm (será escalado) */
$CARD_W = 210.0;
$CARD_H = 297.0;

/* Seleciona linhas x colunas */
function best_grid(int $n): array {
  if ($n === 2) return [1, 2];
  if ($n === 4) return [2, 2];

  $cands = [];
  for ($rows = 1; $rows <= 6; $rows++) {
    for ($cols = 1; $cols <= 6; $cols++) {
      if ($rows * $cols >= $n) $cands[] = [$rows, $cols];
    }
  }
  usort($cands, function($a, $b){
    $A = $a[0]*$a[1]; $B = $b[0]*$b[1];
    if ($A !== $B) return $A <=> $B;
    if ($a[0] !== $b[0]) return ($b[0] <=> $a[0]);
    return 0;
  });
  return $cands[0] ?? [1,1];
}
[$ROWS, $COLS] = best_grid($per_page);
if ($is_two_vertical_same4) { $ROWS = 1; $COLS = 2; }

/* Escala ajustada em 4% (0.96) para deixar margens seguras na borda da impressora */
$slotW = $PAGE_W / $COLS;
$slotH = $PAGE_H / $ROWS;
$scale = min($slotW / $CARD_W, $slotH / $CARD_H) * 0.96;

if ($is_two_vertical_same4) {
  $slotW4 = $PAGE_W / 2.0;
  $slotH4 = $PAGE_H / 2.0;
  $scale  = min($slotW4 / $CARD_W, $slotH4 / $CARD_H) * 0.96;
}

/* ── DEBUG OPCIONAL ── */
$DEBUG_INFO = null;
if (isset($_GET['debug'])) {
  $DEBUG_INFO = [
    'tenant_id'         => $tenant_id,
    'shop_id'           => $shop_id,
    'print_type'        => $printType,
    'per_page'          => $per_page,
    'layout_mode'       => $layout_mode,
  ];
}

/* ── HTML do Card (uma vez) ── */
ob_start();
?>
<div class="card">
  <?php if ($LOGO_SRC !== ''): ?>
    <img class="logo" src="<?= $h($LOGO_SRC) ?>" alt="Logo">
  <?php endif; ?>

<div class="shop-info-header">
    <div class="header-inner">
        <?php if(!empty($GLOBALS['PRINT_ADDRESS'])): ?>
            <div class="header-line">
                <span class="icon">📍</span>
                <span class="text"><?= $h($GLOBALS['PRINT_ADDRESS']) ?></span>
            </div>
        <?php endif; ?>
        <?php if(!empty($GLOBALS['PRINT_PHONE'])): ?>
            <div class="header-line">
                <span class="icon">📞</span>
                <span class="text"><?= $h($GLOBALS['PRINT_PHONE']) ?></span>
            </div>
        <?php endif; ?>
    </div>
</div>

  <h1>Ordem de Serviço <span>#<?= (int)$os['id']; ?></span></h1>

  <div class="sub">
    Fica neste ato o cliente responsável civil e criminalmente pela procedência do aparelho.<br>
    Não nos responsabilizamos por cartões ou chips deixados no aparelho.
  </div>

  <div class="grid-3">
    <div class="field"><div class="lbl">Nome:</div><div class="val"><?= $h($g('nome')); ?></div></div>
    <div class="field"><div class="lbl">Telefone:</div><div class="val"><?= $h($g('telefone')); ?></div></div>
    <div class="field"><div class="lbl">CPF:</div><div class="val"><?= $h($g('cpf')); ?></div></div>
  </div>

  <div class="grid-2 mt8">
    <div class="field"><div class="lbl">CEP:</div><div class="val"><?= $h($g('cli_cep')); ?></div></div>
    <div class="field"><div class="lbl">Logradouro:</div><div class="val"><?= $h($g('cli_logradouro')); ?></div></div>
  </div>

  <div class="grid-2">
    <div class="field"><div class="lbl">Número:</div><div class="val"><?= $h($g('cli_numero')); ?></div></div>
    <div class="field"><div class="lbl">Bairro:</div><div class="val"><?= $h($g('cli_bairro')); ?></div></div>
  </div>

  <div class="grid-2">
    <div class="field"><div class="lbl">Cidade:</div><div class="val"><?= $h($g('cli_cidade')); ?></div></div>
    <div class="field"><div class="lbl">UF:</div><div class="val"><?= $h($g('cli_uf')); ?></div></div>
  </div>

  <div class="grid-8">
    <div class="field"><div class="lbl">Modelo do aparelho:</div><div class="val"><?= $h($g('modelo')); ?></div></div>
    <div class="field"><div class="lbl">Serviço prestado:</div><div class="val"><?= $h($g('servico')); ?></div></div>
  </div>

  <div class="grid-8">
    <div class="field"><div class="lbl">Data de entrada:</div><div class="val"><?= $h($dataBR); ?></div></div>
    <div class="field"><div class="lbl">Hora de entrada:</div><div class="val"><?= $h($horaBR); ?></div></div>
  </div>

  <div class="field mt8">
    <div class="lbl">Observações:</div>
    <div class="val long"><?= nl2br($h($g('observacao'))); ?></div>
  </div>

  <div class="pay">
    <div class="field">
      <div class="lbl"><span class="tick"></span> Valor Dinheiro / Pix (R$)</div>
      <div class="val"><?= $fmt($valor_dinpix); ?></div>
    </div>
    <div class="field">
      <div class="lbl">💳 Valor Cartão (R$)</div>
      <div class="val"><?= $fmt($valor_cartao); ?></div>
    </div>
  </div>

  <div class="senha-row">
    <div class="field">
      <div class="lbl">Senha padrão:</div>
      <div class="padlock">
        <?php for ($i=1; $i<=9; $i++): ?>
          <div class="dot"><?= isset($ordem[$i]) ? '<span class="ball">'.(int)$ordem[$i].'</span>' : '' ?></div>
        <?php endfor; ?>
      </div>
    </div>
    <div class="field">
      <div class="lbl">Senha escrita (se houver)</div>
      <div class="val"><?= $h($senha_escrita); ?></div>
    </div>
    <div class="checks">
      <span class="check<?= $pgtoRetirada ? ' on' : '' ?>"></span><span class="checklbl">Pagamento na retirada</span>
      <span class="check<?= $pgtoEntrada  ? ' on' : '' ?>"></span><span class="checklbl">Pagamento na entrada</span>
    </div>
  </div>

  <div class="warn">Aparelho só será liberado mediante apresentação desta ordem de serviço.</div>
  <div class="notice">
    Caso o aparelho não seja retirado em até 30 (trinta) dias após a conclusão do serviço, será cobrada multa de 1% (um por cento) ao dia sobre o valor total do serviço, conforme o Artigo 408 do Código Civil Brasileiro.
  </div>

  <?php if ($enableTechSig): ?>
    <div class="assin-row">
        <div class="assin-col">
            <?php if ($ASSINATURA_SRC !== ''): ?>
                <div class="assin-img-wrap">
                    <img src="<?= $h($ASSINATURA_SRC) ?>" alt="Assinatura do cliente" class="assin-img">
                </div>
            <?php else: ?>
                <div class="assin-img-wrap assin-empty"></div>
            <?php endif; ?>
            <div class="assin-line"></div>
            <small>Assinatura do Cliente</small>
        </div>

        <div class="assin-col">
            <?php if ($ASSINATURA_TECNICO_SRC !== ''): ?>
                <div class="assin-img-wrap">
                    <img src="<?= $h($ASSINATURA_TECNICO_SRC) ?>" alt="Assinatura do técnico" class="assin-img">
                </div>
            <?php else: ?>
                <div class="assin-img-wrap assin-empty"></div>
            <?php endif; ?>
            <div class="assin-line"></div>
            <small>Assinatura do Atendente</small>
        </div>
    </div>
  <?php else: ?>
    <div class="assin">
        <?php if ($ASSINATURA_SRC !== ''): ?>
        <div class="assin-img-wrap">
            <img src="<?= $h($ASSINATURA_SRC) ?>" alt="Assinatura do cliente" class="assin-img">
        </div>
        <?php else: ?>
        <div class="assin-img-wrap assin-empty"></div>
        <?php endif; ?>

        <div class="assin-line"></div>
        <small>Assinatura do cliente</small>
    </div>
  <?php endif; ?>

</div>
<?php
$CARD_HTML = ob_get_clean();

/* ── Página com grid ── */
ob_start();
?>
<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<title>OS #<?= (int)$os['id']; ?> — A4</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{
    --extra-down: 8mm;
  }

  @page { size: <?= $is_landscape_two ? 'A4 landscape' : 'A4' ?>; margin: 0; }
  * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; text-align: left;}
  html, body { width: <?= $PAGE_W ?>mm; height: <?= $PAGE_H ?>mm; margin:0; padding:0; background:#fff; }

  .sheet { position: relative; width: <?= $PAGE_W ?>mm; height: <?= $PAGE_H ?>mm; overflow: hidden; }
  .slot {
    position: absolute; overflow: hidden;
    width: <?= $slotW ?>mm; height: <?= $slotH ?>mm;
  }
<?php
  $css = [];
  $i = 0;
  for ($r=0; $r<$ROWS; $r++) {
    for ($c=0; $c<$COLS; $c++) {
      $i++;
      $left = $c * $slotW;
      $top  = $r * $slotH;
      $css[] = ".slot.s$i{ left: {$left}mm; top: {$top}mm; }";
    }
  }
  echo "  " . implode("\n  ", $css);
?>

  .fit {
    position: absolute; left: 50%; top: 50%;
    transform-origin: center center;
    transform: translate(-50%, -50%) scale(<?= number_format($scale, 6, '.', '') ?>);
    width: <?= $CARD_W ?>mm; height: <?= $CARD_H ?>mm;
  }

  .card {
    position: relative;
    width: <?= $CARD_W ?>mm; height: <?= $CARD_H ?>mm;
    padding: 12mm 12mm 10mm;
    background:#fff; color:#0f172a;
    font-family: system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial,sans-serif;
  }

  .card .logo{
    position: absolute;
    top: 7mm;
    left: 7mm;
    width: 40mm;
    max-height: 18mm;
    height: auto;
    object-fit: contain;
    opacity: 0.95;
    filter: drop-shadow(0 0.8mm 0.8mm rgba(0,0,0,0.10));
  }

  .card h1 {
    border:1px solid #cfd9ff;
    margin:0 auto 10px;
    text-align:center;
    width: 50%;
    border-radius:100px;
    background: #cfd9ff;
    font-size: 25px;
    font-weight: 800;
  }

  .badge{
    display:inline-block; padding:7px 14px; border-radius:12px;
    background:#e6edff; color:#243ea6; font-weight:700; font-size:14px;
    border:1px solid #cfd9ff; margin:0 auto 10px; display:block; text-align:center; width: 30%;
  }

  h1{
    font-size:25px;
    font-weight:800;
    text-align:center;
    margin:4px 0 6px;
  }

  .sub{
    text-align:center;
    font-size:13.5px;
    color:#475569;
    line-height:1.4;
    margin-bottom:12px;
  }

  .grid-3{ display:grid; grid-template-columns:1fr 1fr 1fr; gap:9px; }
  .grid-2{ display:grid; grid-template-columns:1fr 1fr; gap:9px; }
  .grid-8{ display:grid; grid-template-columns:1fr 1fr; gap:9px; }

  .grid-8 .val{ background:#daefdc; }
  .grid-2 .val{ background:#dcffff; }
  .grid-3 .val{ background:#f3cfce; }
  .pay    .val{ background:#FFFFC5; }
  .val.long{ min-height:90px; background:#daefdc; }

  .mt8{ margin-top:9px; }
  .field{ display:flex; flex-direction:column; gap:4px; }
  .lbl{ font-size:12px; color:#2e3a4b; }
  .val{
    border:1px solid #cfd7e6; padding:11px 12px;
    border-radius:10px; font-size:13.5px; color:#0b1220; min-height:38px;
    display:flex; align-items:center;
  }

  .pay{
    display:grid; grid-template-columns:1fr 1fr;
    gap:9px; margin-top:9px;
  }
  .pay .lbl{ display:flex; align-items:center; gap:6px; }
  .tick{ width:13px; height:13px; border-radius:3px; background:#16a34a; display:inline-block; }

  .senha-row{
    display:grid; grid-template-columns:135px 1fr auto;
    gap:11px; align-items:end; margin-top:9px;
  }
  .padlock{
    width:135px; height:135px;
    border:1px solid #cfd7e6; background:#eef2f7; border-radius:10px;
    display:grid; grid-template-columns:repeat(3,1fr); grid-template-rows:repeat(3,1fr);
    gap:10px; padding:10px;
    min-width:135px; min-height:135px;
  }
  .dot{
    border:1px dashed #94a3b8; border-radius:8px;
    position:relative; display:flex; align-items:center; justify-content:center;
  }
  .ball{
    width:22px; height:22px; border-radius:50%;
    background:#0f172a; color:#fff; font-size:13px;
    display:flex; align-items:center; justify-content:center; font-weight:700;
  }

  .checks{
    display:flex; align-items:center;
    gap:14px; margin-bottom:6px; white-space:nowrap;
  }
  .check{
    width:15px; height:15px;
    border:1px solid #94a3b8; border-radius:4px;
    display:inline-block; position:relative; background:#fff;
  }
  .check.on{ background:#2c4de2; border-color:#2c4de2; }
  .check.on::after{
    content:""; position:absolute; left:3px; top:1px; width:6px; height:10px;
    border:2px solid #0f172a; border-top:none; border-left:none; transform:rotate(45deg);
  }
  .checklbl{
    font-size:13px;
    color:#0f172a;
    display:flex; align-items:center; gap:8px;
  }

  .warn{
    margin-top:11px;
    text-align:center;
    color:#b91c1c;
    font-weight:700;
    font-size:13px;
  }
  .notice{
    margin-top:7px;
    color:#64748b;
    font-size:12px;
    text-align:center;
    line-height:1.4;
  }

  /* ASSINATURA LEGACY */
  .assin{
    margin-top: 8mm;
    text-align: center;
    color: #0f172a;
  }
  .assin-img-wrap{
    display: flex;
    align-items: flex-end;
    justify-content: center;
    height: 18mm;
    margin: 0 auto 0.01mm;
  }
  .assin-img-wrap.assin-empty{ opacity: 0; }
  .assin-img{
    max-width: 60mm;
    max-height: 16mm;
    object-fit: contain;
    transform: translateY(-1.2mm);
    -webkit-filter: grayscale(100%) brightness(0) contrast(120%);
    filter: grayscale(100%) brightness(0) contrast(120%);
  }
  .assin-line{
    width: 65%;
    margin: 0 auto 5px;
    border-top: 1px solid #94a3b8;
    height: 0.6mm;
  }
  .assin small{
    display: block;
    margin-top: 2px;
    color: #64748b;
    font-size: 12px;
  }

  /* ASSINATURA DUPLA */
  .assin-row {
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      margin-top: 8mm;
      gap: 10mm;
  }
  .assin-col {
      flex: 1;
      text-align: center;
      color: #0f172a;
  }
  .assin-col .assin-line {
      width: 90%;
      margin: 0 auto 5px;
      border-top: 1px solid #94a3b8;
      height: 0.6mm;
  }
  .assin-col small {
      display: block;
      margin-top: 2px;
      color: #64748b;
      font-size: 11px;
      text-align: center;
  }

  #dbg{
    font:11px/1.4 system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial,sans-serif;
    color:#555;
    padding:4px 8px;
    border-bottom:1px dashed #ddd;
    background:#fafafa;
  }

  @media print {
    #dbg{ display:none; }
    html, body { background:#fff; }
  }
  .shop-info-header {
    position: absolute;
    right: 12mm; 
    width: auto;
    display: flex;
    justify-content: flex-end;
  }
  .header-inner {
    display: flex;
    flex-direction: column;
    gap: 1.5mm; 
    text-align: right;
  }
  .header-line {
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .header-line .icon {
    font-size: 12px;
    color: #e91e63;
    order: 1; 
  }
  .header-line .text {
    font-size: 11.5px;
    color: #334155;
    font-weight: 600;
    white-space: nowrap;
    order: 1;
  }
</style>
</head>
<body>
<?php if ($DEBUG_INFO !== null): ?>
  <div id="dbg">
    DEBUG:
    <code><?= htmlspecialchars(json_encode($DEBUG_INFO, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8') ?></code>
  </div>
<?php endif; ?>

  <div class="sheet">
    <?php
      $slots = $ROWS * $COLS;
      $count = min($per_page, $slots);
      for ($i=1; $i<=$count; $i++):
    ?>
      <div class="slot s<?= $i ?>">
        <div class="fit">
          <?= $CARD_HTML ?>
        </div>
      </div>
    <?php endfor; ?>
  </div>

<?php if (isset($_GET['print'])): ?>
<script>
  addEventListener('load', ()=> setTimeout(()=>{ try{ print(); }catch(e){} }, 60));
</script>
<?php endif; ?>
</body>
</html>
<?php
$html = ob_get_clean();

/* ── Salvar (?save=1) ── */
if (isset($_GET['save'])) {
  $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'pedidos';
  if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
  if (!(is_dir($dir) && is_writable($dir))) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok'=>false, 'msg'=>'Diretório /pedidos não é gravável.']);
    exit;
  }
  $fname = sprintf('os_%06d_%s.html', (int)$os['id'], date('Ymd_His'));
  file_put_contents($dir . DIRECTORY_SEPARATOR . $fname, $html);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok'=>true,'file'=>$fname,'url'=>'/os/pedidos/'.$fname]);
  exit;
}

/* ── Exibir ── */
header('Content-Type: text/html; charset=utf-8');
echo $html;