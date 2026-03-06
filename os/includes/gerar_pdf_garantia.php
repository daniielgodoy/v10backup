<?php
// includes/gerar_pdf_garantia.php
// Sistema Híbrido: A4 (Grade/Escala) OU Termo de Garantia Térmico 80mm
// - Suporte total a Assinaturas (Cliente/Técnico)
// - Configuração "Tudo em Negrito" para térmica
// - ATUALIZADO: Suporte a print_type_warranty (Separação OS/Garantia)

declare(strict_types=1);
mb_internal_encoding('UTF-8');
header_remove('X-Powered-By');
date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/mysqli.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

/* ==== Sessão / contexto ==== */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$tenant_id = isset($_SESSION['tenant_id']) ? (int)$_SESSION['tenant_id'] : null;
$shop_id   = isset($_SESSION['shop_id'])   ? (int)$_SESSION['shop_id']   : null;
$user_id   = isset($_SESSION['user_id'])   ? (int)$_SESSION['user_id']   : 0;

/* ==== Helpers de schema ==== */
function gw_table_has_col(mysqli $conn, string $table, string $col): bool {
    static $cache = [];
    $k = $table . '|' . $col;
    if (isset($cache[$k])) return $cache[$k];

    $q = $conn->prepare("
        SELECT 1
          FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = ?
           AND COLUMN_NAME  = ?
         LIMIT 1
    ");
    $q->bind_param('ss', $table, $col);
    $q->execute();
    $q->store_result();
    $ok = $q->num_rows > 0;
    $q->close();

    return $cache[$k] = $ok;
}

function gw_table_exists(mysqli $conn, string $table): bool {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];

    $q = $conn->prepare("
        SELECT 1
          FROM INFORMATION_SCHEMA.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = ?
         LIMIT 1
    ");
    $q->bind_param('s', $table);
    $q->execute();
    $q->store_result();
    $ok = $q->num_rows > 0;
    $q->close();

    return $cache[$table] = $ok;
}

function gw_first_existing_col(mysqli $conn, string $table, array $cands): ?string {
    foreach ($cands as $c) {
        if (gw_table_has_col($conn, $table, $c)) return $c;
    }
    return null;
}

// ==== Coluna de garantia no schema da OS ====
$garantiaCol = gw_first_existing_col($conn, 'ordens_servico', [
    'garantia_path',
    'garantia_pdf_path',
    'garantia_html_path',
    'termo_garantia_path',
    'garantia_url'
]);

/* ============================================================
   🔒 ASSINATURA DA GARANTIA (isolada)
   ============================================================ */
// 1. Assinatura Cliente
$assinaturaGarantiaCands = [
    'garantia_assinatura_dataurl',
    'assinatura_garantia_dataurl',
    'garantia_assinatura_base64',
    'assinatura_garantia_base64',
    'garantia_assinatura_path',
    'assinatura_garantia_path',
    'garantia_assinatura_url',
    'assinatura_garantia_url',
];

$assinaturaGarantiaCols = [];
foreach ($assinaturaGarantiaCands as $c) {
    if (gw_table_has_col($conn, 'ordens_servico', $c)) {
        $assinaturaGarantiaCols[] = $c;
    }
}

// 2. Assinatura Técnico (Nova)
$assinaturaTechCands = [
    'assinatura_garantia_tecnico_path',
    'garantia_assinatura_tecnico_path'
];
$techSigCol = gw_first_existing_col($conn, 'ordens_servico', $assinaturaTechCands);


/* ==== Logo ==== */
function gw_normalize_logo_src(?string $src, string $default = '../logo.png'): string {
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
 * Busca Preferências de Impressão (Logo, Endereço, Fone, Tipo de Impressão)
 * ATUALIZADO: Busca print_type_warranty também
 */
function gw_get_print_prefs(mysqli $conn, ?int $tenant_id, ?int $shop_id, int $user_id = 0): array {
    $res = [
        'logo' => null,
        'address' => '',
        'phone' => '',
        'print_type' => 'A4', // Padrão
        'print_type_warranty' => 'A4' // Novo Padrão
    ];

    $colCandsLogo = ['print_logo_url','logo_url','logo_path','logo_src','logo','logo_file','brand_logo','print_logo','avatar_url'];

    // Helper genérico
    $tryTable = function(string $table, array $colCands, string $whereSql, string $types, array $params) use ($conn): ?string {
        if (!gw_table_exists($conn, $table)) return null;
        $col = gw_first_existing_col($conn, $table, $colCands);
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

    // 1. Busca em shop_print_prefs
    if ($tenant_id !== null && $shop_id !== null && gw_table_exists($conn, 'shop_print_prefs')) {
        $hasLogo  = gw_table_has_col($conn, 'shop_print_prefs', 'print_logo_url');
        $hasAddr  = gw_table_has_col($conn, 'shop_print_prefs', 'print_address');
        $hasPhone = gw_table_has_col($conn, 'shop_print_prefs', 'print_phone');
        $hasType  = gw_table_has_col($conn, 'shop_print_prefs', 'print_type');
        $hasTypeW = gw_table_has_col($conn, 'shop_print_prefs', 'print_type_warranty'); // Nova coluna

        $selects = [];
        $selects[] = $hasLogo ? "print_logo_url" : "''";
        $selects[] = $hasAddr ? "print_address" : "''";
        $selects[] = $hasPhone ? "print_phone" : "''";
        $selects[] = $hasType ? "print_type" : "''";
        $selects[] = $hasTypeW ? "print_type_warranty" : "''"; // Adicionado ao select

        $sql = "SELECT " . implode(',', $selects) . " FROM shop_print_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1";
        $q = $conn->prepare($sql);
        $q->bind_param('ii', $tenant_id, $shop_id);
        $q->execute();
        
        // Adicionado $dbTypeW ao bind
        $q->bind_result($dbLogo, $dbAddr, $dbPhone, $dbType, $dbTypeW);
        
        if ($q->fetch()) {
            if ($dbLogo) $res['logo'] = $dbLogo;
            if ($dbAddr) $res['address'] = $dbAddr;
            if ($dbPhone) $res['phone'] = $dbPhone;
            if ($dbType && in_array($dbType, ['A4', 'TERMICA_80'])) $res['print_type'] = $dbType;
            if ($dbTypeW && in_array($dbTypeW, ['A4', 'TERMICA_80'])) $res['print_type_warranty'] = $dbTypeW;
        }
        $q->close();
    }

    // Fallbacks para Logo
    if (!$res['logo']) {
         if ($tenant_id) {
             foreach(['tenants','empresas'] as $t) {
                 $l = $tryTable($t, $colCandsLogo, 'id=?', 'i', [$tenant_id]);
                 if($l) { $res['logo'] = $l; break; }
             }
         }
    }

    return $res;
}

/* ==== Normalização da assinatura ==== */
function gw_normalize_signature_src(?string $raw): string {
    $raw = trim((string)$raw);
    if ($raw === '') return '';
    if (stripos($raw, 'data:image/') === 0) return $raw;
    if (preg_match('~^https?://~i', $raw)) return $raw;
    if ($raw !== '' && $raw[0] === '/') return $raw;
    $b64ish = preg_match('~^[A-Za-z0-9+/=\r\n]+$~', $raw);
    if ($b64ish && strlen($raw) > 80) return 'data:image/png;base64,' . $raw;
    if (!preg_match('~^[a-zA-Z0-9/_\.\-]+$~', $raw)) return '';
    if (str_starts_with($raw, '../') || str_starts_with($raw, './')) return $raw;
    return '../' . ltrim($raw, '/');
}

/* ==== Termo de garantia (DB) ==== */
function gw_ensure_shop_warranty_table(mysqli $conn): void {
    $conn->query("
        CREATE TABLE IF NOT EXISTS `shop_warranty_terms` (
          `tenant_id`       INT NOT NULL,
          `shop_id`         INT NOT NULL,
          `enabled`         TINYINT(1) NOT NULL DEFAULT 1,
          `ask_on_complete` TINYINT(1) NOT NULL DEFAULT 1,
          `dias`            INT NOT NULL DEFAULT 90,
          `body`            TEXT NULL,
          `updated_at`      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`tenant_id`,`shop_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function gw_ensure_shop_warranty_row(mysqli $conn, int $tenant_id, int $shop_id): void {
    gw_ensure_shop_warranty_table($conn);
    $q = $conn->prepare("SELECT 1 FROM shop_warranty_terms WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $q->store_result();
    $exists = $q->num_rows > 0;
    $q->close();

    if ($exists) return;

    $default = "TERMO DE GARANTIA\n";
    $st = $conn->prepare("INSERT INTO shop_warranty_terms (tenant_id, shop_id, enabled, ask_on_complete, dias, body) VALUES (?,?,1,1,90,?)");
    $st->bind_param('iis', $tenant_id, $shop_id, $default);
    $st->execute();
    $st->close();
}

function gw_get_warranty(mysqli $conn, ?int $tenant_id, ?int $shop_id): array {
    $t = (int)($tenant_id ?? 0);
    $s = (int)($shop_id   ?? 0);
    gw_ensure_shop_warranty_row($conn, $t, $s);

    $q = $conn->prepare("SELECT COALESCE(enabled,1), COALESCE(ask_on_complete,1), COALESCE(dias,90), COALESCE(body,'') FROM shop_warranty_terms WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $q->bind_param('ii', $t, $s);
    $q->execute();
    $q->bind_result($en,$ask,$dias,$body);
    $q->fetch();
    $q->close();

    return [
        'enabled'         => (int)($en   ?? 1),
        'ask_on_complete' => (int)($ask  ?? 1),
        'dias'            => (int)($dias ?? 90),
        'body'            => (string)($body ?? ''),
    ];
}

// Numeral extenso
function gw_num_extenso_pt(int $n): string {
    return (string)$n; 
}

/* ==== Entrada ==== */
$id = 0;
if (isset($_GET['id'])) $id = (int)$_GET['id'];
elseif (isset($_GET['os_id'])) $id = (int)$_GET['os_id'];

if ($id <= 0) { http_response_code(400); echo 'ID da OS inválido.'; exit; }

/* ==== Busca OS ==== */
$where  = "os.id = ?";
$types  = "i";
$params = [$id];

if ($tenant_id !== null && gw_table_has_col($conn, 'ordens_servico', 'tenant_id')) {
    $where .= " AND os.tenant_id = ?";
    $types .= "i";
    $params[] = $tenant_id;
}
if ($shop_id !== null && gw_table_has_col($conn, 'ordens_servico', 'shop_id')) {
    $where .= " AND os.shop_id = ?";
    $types .= "i";
    $params[] = $shop_id;
}

$metodoPgSelect = gw_table_has_col($conn, 'ordens_servico', 'metodo_pagamento') ? ", COALESCE(os.metodo_pagamento,'') AS metodo_pagamento" : ", '' AS metodo_pagamento";
$dataConcSelect = gw_table_has_col($conn, 'ordens_servico', 'data_conclusao') ? ", COALESCE(os.data_conclusao,'') AS data_conclusao" : ", '' AS data_conclusao";
$horaConcSelect = gw_table_has_col($conn, 'ordens_servico', 'hora_conclusao') ? ", COALESCE(os.hora_conclusao,'') AS hora_conclusao" : ", '' AS hora_conclusao";

$assinSelect = ", '' AS assinatura_raw";
if (!empty($assinaturaGarantiaCols)) {
    $exprs = [];
    foreach ($assinaturaGarantiaCols as $c) $exprs[] = "NULLIF(TRIM(os.`$c`),'')";
    $assinSelect = ", COALESCE(" . implode(', ', $exprs) . ", '') AS assinatura_raw";
}

$techSigSelect = $techSigCol ? ", COALESCE(NULLIF(TRIM(os.`$techSigCol`),''), '') AS assinatura_tecnico_raw" : ", '' AS assinatura_tecnico_raw";
$tecnicoSelect = gw_table_has_col($conn, 'ordens_servico', 'tecnico_id') ? ", COALESCE(t.nome, '') AS nome_tecnico" : ", '' AS nome_tecnico";
$tecnicoJoin   = gw_table_has_col($conn, 'ordens_servico', 'tecnico_id') ? "LEFT JOIN tecnicos t ON os.tecnico_id = t.id" : "";

$sql = "
  SELECT
    os.id,
    COALESCE(os.nome,'')      AS nome,
    COALESCE(os.cpf,'')       AS cpf,
    COALESCE(os.telefone,'')  AS telefone,
    COALESCE(os.modelo,'')    AS modelo,
    COALESCE(os.servico,'')   AS servico,
    COALESCE(os.status,'')    AS status,
    COALESCE(os.data_entrada,'') AS data_entrada,
    COALESCE(os.hora_entrada,'') AS hora_entrada,
    COALESCE(os.observacao,'')   AS observacao,

    COALESCE(os.valor_pix,0)           AS valor_pix,
    COALESCE(os.valor_dinheiro,0)      AS valor_dinheiro,
    COALESCE(os.valor_credito,0)       AS valor_credito,
    COALESCE(os.valor_debito,0)        AS valor_debito,
    COALESCE(os.valor_dinheiro_pix,0)  AS valor_dinheiro_pix,
    COALESCE(os.valor_cartao,0)        AS valor_cartao,
    COALESCE(os.valor_total,0)         AS valor_total
    $metodoPgSelect
    $dataConcSelect
    $horaConcSelect
    $assinSelect
    $techSigSelect
    $tecnicoSelect
  FROM ordens_servico os
  LEFT JOIN clientes cli ON REPLACE(REPLACE(REPLACE(os.cpf,'.',''),'-',''),' ','') = REPLACE(REPLACE(REPLACE(cli.cpf,'.',''),'-',''),' ','')
  $tecnicoJoin
  WHERE $where
  LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$os = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$os) { http_response_code(404); echo 'OS não encontrada.'; exit; }

/* ==== PREPARAÇÃO DE DADOS ==== */
$h   = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$fmt = fn($n) => number_format((float)$n, 2, ',', '.');
$g   = fn($k) => isset($os[$k]) ? trim((string)$os[$k]) : '';

$nomeCli     = $g('nome');
$modelo      = $g('modelo');
$telefone    = $g('telefone');
$cpf         = $g('cpf');
$nomeTecnico = $g('nome_tecnico');

// Assinaturas
$ASSIN_SRC = gw_normalize_signature_src($g('assinatura_raw'));
$ASSIN_TECH_SRC = gw_normalize_signature_src($g('assinatura_tecnico_raw'));

// Valores
$valor_total = (float)($os['valor_total'] ?? 0);
$vpix = (float)$os['valor_pix']; $vdin = (float)$os['valor_dinheiro'];
$vcred = (float)$os['valor_credito']; $vdeb = (float)$os['valor_debito'];

// Lógica de valores para a A4 (Original)
$pgParts = [];
if ($vpix > 0) $pgParts[] = 'R$ ' . $fmt($vpix) . ' (Pix)';
if ($vdin > 0) $pgParts[] = 'R$ ' . $fmt($vdin) . ' (Dinheiro)';
if ($vcred > 0) $pgParts[] = 'R$ ' . $fmt($vcred) . ' (Crédito)';
if ($vdeb > 0) $pgParts[] = 'R$ ' . $fmt($vdeb) . ' (Débito)';
$valorPagoLinha = !empty($pgParts) ? implode(' + ', $pgParts) : ('R$ ' . $fmt($valor_total));

// Lógica de valores exclusiva para TÉRMICA no padrão "(Din)+(Déb)"
$pgLabels = [];
$pgVals = [];
if ($vdin > 0)  { $pgLabels[] = '(Din)'; $pgVals[] = 'R$ ' . $fmt($vdin); }
if ($vpix > 0)  { $pgLabels[] = '(Pix)'; $pgVals[] = 'R$ ' . $fmt($vpix); }
if ($vcred > 0) { $pgLabels[] = '(Cré)'; $pgVals[] = 'R$ ' . $fmt($vcred); }
if ($vdeb > 0)  { $pgLabels[] = '(Déb)'; $pgVals[] = 'R$ ' . $fmt($vdeb); }

$strLabels = !empty($pgLabels) ? implode('+', $pgLabels) : '';
$strVals   = !empty($pgVals) ? implode(' + ', $pgVals) : '';

if (empty($strLabels)) {
    $strLabels = '(Outro)';
    $strVals   = 'R$ ' . $fmt($valor_total);
}

// Datas
$formatarHora = function($dataStr, $horaStr) {
    if (empty($dataStr) || $dataStr === '0000-00-00') return '';
    $ts = strtotime($dataStr);
    $hf = (!empty($horaStr) && $horaStr !== '00:00:00') ? date('H:i', strtotime($horaStr)) : (date('H:i', $ts) !== '00:00' ? date('H:i', $ts) : '');
    return $hf ? date('d/m/Y', $ts) . ' ' . $hf : date('d/m/Y', $ts);
};
$strEntrada = $formatarHora($os['data_entrada'], $os['hora_entrada'] ?? '') ?: date('d/m/Y H:i');
$strConclusao = $formatarHora($os['data_conclusao'], $os['hora_conclusao'] ?? '') ?: date('d/m/Y H:i');

// Prazo Garantia
$warranty = gw_get_warranty($conn, $tenant_id, $shop_id);
$diasGarantia = (int)($warranty['dias'] ?? 90);
if ($diasGarantia <= 0) $diasGarantia = 90;

// Configs Impressão
$prefs = gw_get_print_prefs($conn, $tenant_id, $shop_id, $user_id);
$LOGO_SRC = $prefs['logo'] ? gw_normalize_logo_src($prefs['logo'], '') : '';

// Habilitar assinatura técnico
$enableTechSig = 0;
if ($tenant_id && $shop_id && gw_table_exists($conn, 'shop_ui_prefs')) {
    $q = $conn->prepare("SELECT enable_tech_signature FROM shop_ui_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $q->bind_result($ets);
    if($q->fetch()) $enableTechSig = (int)$ets;
    $q->close();
}

/* ─────────────────────────────────────────────────────────────────
   DECISÃO DE RENDERIZAÇÃO: TÉRMICA OU A4
   Agora usamos print_type_warranty (Saída)
   ───────────────────────────────────────────────────────────────── */
$printType = $prefs['print_type_warranty'];

if ($printType === 'TERMICA_80') {
    // =============================================================
    // LAYOUT TÉRMICO 80MM (FULL BOLD + COMPACTO) - GARANTIA
    // =============================================================
    ?>
    <!DOCTYPE html>
    <html lang="pt-br">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Garantia #<?= $os['id'] ?></title>
        <style>
            @page {
                size: 80mm auto;
                margin: 0;
            }
            
            /* GARANTIA DE TUDO ABSOLUTAMENTE NEGRITO NA TÉRMICA */
            * { 
                font-weight: 900 !important; 
                color: #000 !important; 
                box-sizing: border-box; /* Evita que o padding estoure a largura total da página */
            }

            body {
                /* Largura reduzida para 74mm para caber com folga na área real de impressão (geralmente 72mm-76mm) */
                width: 74mm; 
                margin: 0;
                font-family: 'Courier New', Courier, monospace;
                font-size: 11px;
                background: #fff;
                line-height: 1.2; 
                /* Mais margem na direita (4mm) para afastar do corte, empurrando o conteúdo sutilmente para a esquerda */
                padding: 2mm 4mm 5mm 1mm; 
            }
            
            .flex { display: flex; justify-content: space-between; align-items: flex-start; }
            .flex-baseline { display: flex; justify-content: space-between; align-items: baseline; }
            .col { flex: 1; }
            .text-center { text-align: center; }
            .text-right { text-align: right; }
            .uppercase { text-transform: uppercase; }
            
            /* Linhas Sólidas no padrão do novo layout */
            .solid-line { 
                border-bottom: 2px solid #000; 
                margin: 4px 0; 
                display: block; width: 100%;
            }
            
            .thick-line { 
                border-bottom: 2px solid #000; 
                margin: 6px 0; 
                display: block; width: 100%;
            }
            
            /* Header */
            .logo { max-width: 32mm; max-height: 18mm; object-fit: contain; filter: grayscale(100%) contrast(200%); }
            .company-info { font-size: 11px; text-align: right; }

            /* Título e Data */
            .doc-title { font-size: 20px; text-align: center; margin: 4px 0; }
            
            /* Textos Base agrupados com Flex */
            .block { margin-bottom: 4px; }
            .label { font-size: 10px; text-transform: uppercase; margin-bottom: 1px; }
            .val { font-size: 13px; word-wrap: break-word; } 
            
            /* Texto da Garantia */
            .warranty-text { font-size: 10px; text-align: justify; margin-bottom: 3px; }
            .warranty-list { padding-left: 0; margin: 0; list-style: none; font-size: 10px; }
            .warranty-list li { margin-bottom: 2px; }
            .warranty-title { font-size: 11px; margin-top: 6px; margin-bottom: 3px; text-transform: uppercase; }

            /* Assinaturas */
            .signatures { margin-top: 25px; }
            .sig-box { width: 48%; text-align: center; }
            .sig-img { 
                height: 12mm; 
                max-width: 100%; object-fit: contain; 
                filter: grayscale(100%) brightness(0); 
                display: block; margin: 0 auto;
            }
            .sig-line { border-top: 2px solid #000; margin-top: 2px; }
            .sig-label { font-size: 10px; margin-top: 2px; text-transform: uppercase; }

            /* Rodapé do Técnico */
            .tech-footer {
                font-size: 12px;
                margin-top: 15px;
                text-transform: uppercase;
            }

            @media print {
                body { background: #fff; }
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
                    <div style="font-size:16px;">GARANTIA</div>
                <?php endif; ?>
            </div>
            <div class="company-info">
                <?= $prefs['address'] ? nl2br($h($prefs['address'])) . '<br>' : '' ?>
                <?= $prefs['phone'] ? 'Tel: ' . $h($prefs['phone']) : '' ?>
                        <?php if ($nomeTecnico !== ''): ?>
        <div class="tech-footer">
            TÉCNICO: <?= $h($nomeTecnico) ?>
        </div>
        <?php endif; ?>
            </div>
            
        </div>

        <div class="solid-line" style="margin-top: 8px;"></div>
        
        
        <div class="doc-title">TERMO DE GARANTIA</div>

        <div class="flex block" style="font-size: 13px;">
            <div>OS #<?= $os['id'] ?></div>
            <div>DATA: <?= $strConclusao ?></div>
        </div>

        <div class="solid-line"></div>

        <div class="flex block">
            <div class="col">
                <div class="label">CLIENTE:</div>
                <div class="val uppercase"><?= $h($nomeCli) ?></div>
            </div>
            <div class="col text-right">
                <div class="label">CPF:</div>
                <div class="val"><?= $h($cpf) ?></div>
            </div>
        </div>

        <div class="solid-line"></div>

        <div class="flex block">
            <div class="col">
                <div class="label">MODELO:</div>
                <div class="val"><?= $h($modelo) ?></div>
            </div>
            <div class="col text-right">
                <div class="label">SERVIÇO:</div>
                <div class="val"><?= $h($g('servico')) ?></div>
            </div>
        </div>

        <div class="solid-line"></div>

        <div class="flex block">
            <div class="col">
                <div class="label">VALOR PAGO:</div>
                <div class="val" style="margin-top: 3px;">R$ <?= $fmt($valor_total) ?></div>
            </div>
            <div class="col text-right">
                <div class="val" style="font-size: 11px; margin-bottom: 2px;"><?= $h($strLabels) ?></div>
                <div class="val"><?= $h($strVals) ?></div>
            </div>
        </div>

        <div class="thick-line"></div>

        <div class="warranty-text">
            Garantia de <?= $diasGarantia ?> dias corridos (Lei 8.078/90) sobre defeitos de fabricação da peça substituída.
        </div>

        <div class="warranty-title">2. A GARANTIA NÃO COBRE:</div>
        <ul class="warranty-list">
            <li>1. Queda, impacto ou amassado.</li>
            <li>2. Tela quebrada após troca.</li>
            <li>3. Troca de vidro (apenas mão de obra).</li>
            <li>4. Umidade, água ou oxidação.</li>
            <li>5. Poeira ou sujeira interna.</li>
            <li>6. Abertura por terceiros.</li>
            <li>7. Mau uso ou acessórios ruins.</li>
            <li>8. Software ou sistema.</li>
            <li>9. Selo de garantia violado.</li>
            <li>10. Tentativa de reparo próprio.</li>
            <li>11. Danos por pressão/calor.</li>
        </ul>

        <div class="warranty-text" style="margin-top:4px;">
            O cliente deve apresentar este termo. A análise tem prazo de até 30 dias. Garantia intransferível.
        </div>

        <div class="flex signatures">
            <div class="sig-box">
                <?php if($ASSIN_SRC): ?>
                    <img src="<?= $h($ASSIN_SRC) ?>" class="sig-img">
                <?php else: ?>
                    <div style="height:12mm;"></div>
                <?php endif; ?>
                <div class="sig-line"></div>
                <div class="sig-label">CLIENTE</div>
            </div>

            <?php if ($enableTechSig || $ASSIN_TECH_SRC): ?>
            <div class="sig-box">
                <?php if($ASSIN_TECH_SRC): ?>
                    <img src="<?= $h($ASSIN_TECH_SRC) ?>" class="sig-img">
                <?php else: ?>
                    <div style="height:12mm;"></div>
                <?php endif; ?>
                <div class="sig-line"></div>
                <div class="sig-label">TÉCNICO / ATENDENTE</div>
            </div>
            <?php endif; ?>
        </div>
        

        
        <div class="text-center" style="font-size:9px; margin-top:5px; color:#fff !important;">.</div>
        
    </body>
    </html>
    <?php
    exit;
}

/* =================================================================
   LAYOUT A4 ORIGINAL (Fallback)
   ================================================================= */
$per_page    = 1;
$layout_mode = '';
$per_page_override = isset($_GET['per_page']) ? (int)$_GET['per_page'] : (isset($_GET['pp']) ? (int)$_GET['pp'] : null);
$layout_override = isset($_GET['layout']) ? strtolower(trim((string)$_GET['layout'])) : null;

$per_db    = null;
$layout_db = null;
$prefs_found = false;

if (gw_table_exists($conn, 'shop_print_prefs')) {
    $hasPer2    = gw_table_has_col($conn, 'shop_print_prefs', 'per2_layout');
    $hasLayout2 = gw_table_has_col($conn, 'shop_print_prefs', 'layout_2');
    $colLayout  = $hasPer2 ? 'per2_layout' : ($hasLayout2 ? 'layout_2' : null);

    if ($tenant_id && $shop_id) {
        $sql = "SELECT COALESCE(per_page,1) " . ($colLayout ? ", COALESCE($colLayout,'')" : "") . " FROM shop_print_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1";
        $q = $conn->prepare($sql);
        $q->bind_param('ii', $tenant_id, $shop_id);
        $q->execute();
        if($colLayout) { $q->bind_result($per_db, $layout_db); } else { $q->bind_result($per_db); }
        $prefs_found = (bool)$q->fetch();
        $q->close();
    }
}

if ($per_page_override) $per_page = $per_page_override;
elseif ($prefs_found && $per_db) $per_page = (int)$per_db;

if (!in_array($per_page, [1,2,4], true)) $per_page = 1;

if ($per_page === 2) {
    if ($layout_override && in_array($layout_override, ['2h','2v'])) $layout_mode = $layout_override;
    else {
        $ld = strtoupper(trim((string)$layout_db));
        $layout_mode = ($ld && $ld[0] === 'V') ? '2v' : '2h';
    }
}

$is_two_vertical_same4 = ($per_page === 2 && $layout_mode === '2v');
$is_landscape_two = ($per_page === 2 && !$is_two_vertical_same4);

$PAGE_W = $is_landscape_two ? 297.0 : 210.0;
$PAGE_H = $is_landscape_two ? 210.0 : 297.0;
$CARD_W = 210.0;
$CARD_H = 297.0;

function gw_best_grid(int $n): array {
  if ($n === 2) return [1, 2];
  if ($n === 4) return [2, 2];
  return [1,1];
}
[$ROWS, $COLS] = gw_best_grid($per_page);
if ($is_two_vertical_same4) { $ROWS = 1; $COLS = 2; }
$slotW = $PAGE_W / $COLS;
$slotH = $PAGE_H / $ROWS;
$scale = min($slotW / $CARD_W, $slotH / $CARD_H);
if ($is_two_vertical_same4) {
  $slotW4 = $PAGE_W / 2.0;
  $slotH4 = $PAGE_H / 2.0;
  $scale  = min($slotW4 / $CARD_W, $slotH4 / $CARD_H);
}

ob_start();
?>
<div class="card">
  <?php if ($LOGO_SRC !== ''): ?>
    <img class="logo" src="<?= $h($LOGO_SRC) ?>" alt="Logo">
  <?php endif; ?>

  <h1>TERMO DE GARANTIA DE SERVIÇOS E PEÇAS</h1>

<div class="info-grid">
  <div class="col col-left">
    <p><b>Cliente:</b> <?= $h($nomeCli); ?></p>
    <p><b>CPF:</b> <?= $h($cpf); ?></p>
    <p><b>Serviço Executado:</b> <?= $h($g('servico')); ?></p>
    <p><b>Valor total (Pago):</b> <?= $h($valorPagoLinha); ?></p>
    <p style="margin-top:2mm;"><b>Obs:</b> <?= $h($g('observacao')); ?></p>
  </div>
  <div class="col col-right">
    <p><b>Nº OS:</b> <?= (int)$os['id']; ?></p>
    <p><b>Aparelho:</b> <?= $h($modelo); ?></p>
    <p><b>Data de Entrada:</b> <?= $h($strEntrada); ?></p>
    <p><b>Data de Conclusão:</b> <?= $h($strConclusao); ?></p>
    <?php if ($nomeTecnico !== ''): ?>
        <p><b>Técnico:</b> <?= $h($nomeTecnico); ?></p>
    <?php endif; ?>
  </div>
</div>

  <h2>1. PRAZO DE GARANTIA</h2>
  <p class="just">
    Conforme o <b>art. 26, inciso II da Lei nº 8.078/1990 (Código de Defesa do Consumidor)</b>, o prazo de garantia é de
    <b><?= (int)$diasGarantia ?> dias corridos</b>. A garantia cobre <b>somente defeitos de fabricação da peça substituída</b>.
  </p>

  <h2>2. A GARANTIA NÃO SE APLICA EM CASO DE:</h2>
  <p class="just">
    <b>1.</b> Queda, impacto, amassado ou rachadura no aparelho;<br>
    <b>2.</b> Tela trincada, quebrada ou danificada após a troca;<br>
    <b>3.</b> Troca de vidro — <b>não possui garantia</b>;<br>
    <b>4.</b> Aparelho com <b>sinais de umidade, água, maresia, suor, vapor ou oxidação</b>;<br>
    <b>5.</b> Poeira, sujeira, areia, pó ou resíduos internos;<br>
    <b>6.</b> Abertura do aparelho por terceiros após o serviço realizado;<br>
    <b>7.</b> Defeitos causados por <b>mau uso</b>, quedas de energia, uso de carregadores paralelos ou cabos danificados;<br>
    <b>8.</b> Danos causados por <b>aplicativos, atualizações de sistema, software não original ou desbloqueio</b>; Desgaste natural de peças (como bateria, conectores, alto-falantes, botões etc.);<br>
    <b>9.</b> Peças com <b>selo ou lacre de garantia violado</b>; Problemas diferentes do serviço realizado;<br>
    <b>10.</b> Falhas resultantes de <b>tentativas de reparo por conta própria</b>;<br>
    <b>11.</b> Danos por <b>pressão excessiva, torção ou calor</b>;<br>
    <b>12.</b> Defeitos decorrentes de <b>queda de moto, bicicleta, escada, sofá ou cama</b>.
  </p>

  <p class="just">
    O cliente deve apresentar este termo e o comprovante de serviço para qualquer solicitação de garantia. A análise será feita em até <b>30 dias</b>. A garantia é <b>intransferível</b>.
  </p>

  <h2>4. RESPONSABILIDADES</h2>
  <p class="just">
    A loja se responsabiliza apenas pelo serviço executado e/ou peça substituída; não nos responsabilizamos por
    <b>dados, chips, capinhas, películas ou acessórios</b> deixados junto ao aparelho; após
    <b>30 dias do aviso de conclusão do serviço</b>, a loja não se responsabiliza por
    <b>aparelhos não retirados</b>.
  </p>

  <div class="assinaturas">
  <?php if ($enableTechSig): ?>
      <div class="assin-box">
          <?php if ($ASSIN_SRC !== ''): ?>
             <div class="assin-img-wrap"><img src="<?= $h($ASSIN_SRC) ?>" class="assin-img"></div>
          <?php else: ?>
             <div class="assin-img-wrap assin-empty"></div>
          <?php endif; ?>
          <div class="assin-line"></div>
          <small>Assinatura do cliente</small>
      </div>
      <div class="assin-box">
          <?php if ($ASSIN_TECH_SRC !== ''): ?>
             <div class="assin-img-wrap"><img src="<?= $h($ASSIN_TECH_SRC) ?>" class="assin-img"></div>
          <?php else: ?>
             <div class="assin-img-wrap assin-empty"></div>
          <?php endif; ?>
          <div class="assin-line"></div>
          <small>Assinatura do Atendente</small>
      </div>
  <?php else: ?>
      <div class="assin-box">
        <?php if ($ASSIN_SRC !== ''): ?>
            <div class="assin-img-wrap"><img src="<?= $h($ASSIN_SRC) ?>" class="assin-img"></div>
        <?php else: ?>
            <div class="assin-img-wrap assin-empty"></div>
        <?php endif; ?>
        <div class="assin-line"></div>
        <small>Assinatura do cliente</small>
      </div>
      <div class="assin-box assin-box-data">
        <div class="assin-img-wrap">
            <span class="assin-data-text"><?= $h(date('d/m/Y')) ?></span>
        </div>
        <div class="assin-line"></div>
        <small>Data de retirada</small>
      </div>
  <?php endif; ?>
  </div>
</div>
<?php
$CARD_HTML = ob_get_clean();

ob_start();
?>
<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<title>Garantia OS #<?= (int)$os['id']; ?> — A4</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{ --extra-down: 0mm; --assin-shift: -1.2mm; --date-shift: 0mm; }
  @page { size: <?= $is_landscape_two ? 'A4 landscape' : 'A4' ?>; margin: 0; }
  * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  html, body { width: <?= $PAGE_W ?>mm; height: <?= $PAGE_H ?>mm; margin:0; padding:0; background:#fff; }
  .sheet { position: relative; width: <?= $PAGE_W ?>mm; height: <?= $PAGE_H ?>mm; overflow: hidden; }
  .slot { position: absolute; overflow: hidden; width: <?= $slotW ?>mm; height: <?= $slotH ?>mm; }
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
  .fit { position:absolute; left:0; top:0; transform-origin: top left; transform: scale(<?= number_format($scale, 6, '.', '') ?>); width: <?= $CARD_W ?>mm; height: <?= $CARD_H ?>mm; }
  .card { position: relative; width: <?= $CARD_W ?>mm; height: <?= $CARD_H ?>mm; padding: 20mm 20mm 25mm; background:#ffffff; color:#000000; font-family: Arial, Helvetica, sans-serif; font-size: 11.5px; line-height: 1.5; }
  .logo{ position: absolute; top: 12mm; left: 15mm; width: 25mm; max-height: 20mm; object-fit: contain; }
  .card h1{ margin: 10mm 0 12mm; text-align: center; font-size: 15px; font-weight: bold; color: #d00000; text-transform: uppercase; }
  .info-grid{ display:flex; justify-content:space-between; margin-bottom: 10mm; margin-top: -4mm; }
  .info-grid .col{ width: 48%; font-size: 11.5px; }
  .info-grid p{ margin: 0 0 2mm; }
  h2{ text-align:center; font-size: 12px; font-weight: bold; color:#d00000; text-transform: uppercase; margin: 4mm 0 3mm; }
  .just{ text-align: justify; margin: 0 0 3mm; }
  .assinaturas{ position: absolute; left: 20mm; right: 20mm; bottom: 22mm; display: flex; justify-content: space-between; gap: 12mm; align-items: flex-end; }
  .assin-box{ width: 45%; text-align: center; color: #000; display: flex; flex-direction: column; align-items: center; }
  .assin-box .assin-img-wrap{ display: flex; align-items: flex-end; justify-content: center; height: 18mm; margin: 0 0 1.6mm 0; }
  .assin-box .assin-img-wrap.assin-empty{ opacity: 0; }
  .assin-box .assin-img{ max-width: 60mm; max-height: 16mm; object-fit: contain; transform: translateY(var(--assin-shift)); -webkit-filter: grayscale(100%) brightness(0) contrast(120%); filter: grayscale(100%) brightness(0) contrast(120%); }
  .assin-box .assin-line{ width: 75%; margin: 0; border-top: 1px solid #000; height: 0; }
  .assin-box small{ display: block; margin-top: 1.4mm; font-size: 11px; color: #000; }
  .assin-data-text{ display: inline-block; font-size: 14px; font-weight: 700; letter-spacing: .3px; line-height: 1; transform: translateY(var(--date-shift)); }
  @media print { html, body { background:#fff; } }
</style>
</head>
<body>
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
<script>addEventListener('load', ()=> setTimeout(()=>{ try{ print(); }catch(e){} }, 60));</script>
<?php endif; ?>
</body>
</html>
<?php
$html = ob_get_clean();

/* ==== Salvar em /garantias (?save=1) ==== */
if (isset($_GET['save'])) {
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'garantias';
    if (!is_dir($dir)) @mkdir($dir, 0777, true);
    if (!(is_dir($dir) && is_writable($dir))) { http_response_code(500); echo json_encode(['ok'=>false, 'msg'=>'Diretório /garantias não é gravável.']); exit; }

    $fname = sprintf('garantia_os_%06d_%s.html', (int)$os['id'], date('Ymd_His'));
    file_put_contents($dir . DIRECTORY_SEPARATOR . $fname, $html);
    $publicUrl = '/os/garantias/' . $fname;

    if (!empty($garantiaCol)) {
        $whereUp  = "id = ?"; $typesUp  = "si"; $paramsUp = [$publicUrl, (int)$os['id']];
        if ($tenant_id) { $whereUp .= " AND tenant_id = ?"; $typesUp .= "i"; $paramsUp[] = $tenant_id; }
        if ($shop_id) { $whereUp .= " AND shop_id = ?"; $typesUp .= "i"; $paramsUp[] = $shop_id; }
        $sqlUp = "UPDATE ordens_servico SET {$garantiaCol} = ? WHERE {$whereUp} LIMIT 1";
        $stUp = $conn->prepare($sqlUp);
        $stUp->bind_param($typesUp, ...$paramsUp);
        $stUp->execute();
        $stUp->close();
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'file' => $fname, 'url' => $publicUrl]);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
echo $html;