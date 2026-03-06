<?php
// os.php — Listagem + Filtros + View/Edit + Status/Pagamento + Garantia
declare(strict_types=1);

/* ============================================================
   1) Segurança & sessão
   ============================================================ */
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/mysqli.php';

if (function_exists('init_session')) {
    init_session();
} else {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
}

$tenant_id = require_tenant();
$shop_id   = current_shop_id();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');
$conn->query("SET time_zone = '-03:00'");
date_default_timezone_set('America/Sao_Paulo');

/* ============================================================
   VERIFICAÇÃO CONFIGURAÇÃO TÉCNICO (Igual index.php)
   ============================================================ */
$enableTechSig = 0;
if ($tenant_id && $shop_id) {
    $checkTable = $conn->query("SHOW TABLES LIKE 'shop_ui_prefs'");
    if ($checkTable && $checkTable->num_rows > 0) {
        $checkCol = $conn->query("SHOW COLUMNS FROM shop_ui_prefs LIKE 'enable_tech_signature'");
        if ($checkCol && $checkCol->num_rows > 0) {
            $q = $conn->prepare("SELECT enable_tech_signature FROM shop_ui_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1");
            $q->bind_param('ii', $tenant_id, $shop_id);
            $q->execute();
            $q->bind_result($ets);
            if ($q->fetch()) {
                $enableTechSig = (int)$ets;
            }
            $q->close();
        }
    }
}

/* ============================================================
   2) Parâmetros e Paginação
   ============================================================ */
$Q = $_GET;
if (empty($Q) && isset($_SERVER['QUERY_STRING'])) {
    parse_str($_SERVER['QUERY_STRING'], $Q);
}

$isPartial = (isset($Q['partial']) && (string)$Q['partial'] === '1');

$pp_raw   = isset($Q['pp']) ? (int)$Q['pp'] : 10;
$per_page = max(1, min(100, $pp_raw));

$p_raw    = isset($Q['p']) ? (int)$Q['p'] : 1;
$page     = max(1, $p_raw);
$offset   = ($page - 1) * $per_page;

/* ============================================================
   3) Filtros
   ============================================================ */
$ids        = trim((string)($Q['ids'] ?? ''));
$nome       = trim((string)($Q['nome'] ?? ''));
$modelo     = trim((string)($Q['modelo'] ?? ''));
$servico    = trim((string)($Q['servico'] ?? ''));
$telefone   = trim((string)($Q['telefone'] ?? ''));
$cpf        = trim((string)($Q['cpf'] ?? ''));

$statusRaw  = $Q['status'] ?? ($Q['status[]'] ?? []);
if (!is_array($statusRaw)) $statusRaw = [$statusRaw];
$statusArr  = array_values(array_filter($statusRaw, fn($s)=>trim((string)$s) !== ''));

$data_ini   = trim((string)($Q['data_ini'] ?? ''));
$data_fim   = trim((string)($Q['data_fim'] ?? ''));

$valor_min  = trim((string)($Q['valor_min'] ?? ''));
$valor_max  = trim((string)($Q['valor_max'] ?? ''));

if (!function_exists('bind_all')) {
    function bind_all(mysqli_stmt $stmt, string $types, array &$args): void {
        if ($types === '' || empty($args)) return;
        $refs = [];
        foreach ($args as $k => &$v) { $refs[$k] = &$v; }
        $stmt->bind_param($types, ...$refs);
    }
}

if (!function_exists('build_base_qs')) {
    function build_base_qs(array $Q): string {
        $keep = $Q;
        unset($keep['p'], $keep['pp'], $keep['partial']);
        return http_build_query($keep);
    }
}
$base_qs = build_base_qs($Q);

if (!function_exists('addLike')) {
    function addLike(array &$where, string &$types, array &$args, string $col, string $val): void {
        if ($val === '') return;
        $where[] = "$col LIKE ?";
        $types  .= 's';
        $args[]  = '%'.$val.'%';
    }
}

$where = [];
$args  = [];
$types = '';

$where[] = "tenant_id = ?";
$types  .= 'i';
$args[]  = $tenant_id;

if (!is_null($shop_id)) {
    $where[] = "shop_id = ?";
    $types  .= 'i';
    $args[]  = $shop_id;
}

addLike($where,$types,$args,'nome',$nome);
addLike($where,$types,$args,'modelo',$modelo);
addLike($where,$types,$args,'servico',$servico);
addLike($where,$types,$args,'telefone',$telefone);
addLike($where,$types,$args,'cpf',$cpf);

if ($ids !== '') {
    if (preg_match('~^\s*(\d+)\s*-\s*(\d+)\s*$~', $ids, $m)) {
        $a = (int)$m[1]; $b = (int)$m[2];
        if ($a > $b) { $t=$a; $a=$b; $b=$t; }
        $where[] = "(id BETWEEN ? AND ?)";
        $types  .= 'ii';
        $args[]  = $a; $args[] = $b;
    } elseif (ctype_digit($ids)) {
        $where[] = "id = ?";
        $types  .= 'i';
        $args[]  = (int)$ids;
    }
}

if (!empty($statusArr)) {
    $place = implode(',', array_fill(0, count($statusArr), '?'));
    $where[] = "status IN ($place)";
    $types  .= str_repeat('s', count($statusArr));
    $args    = array_merge($args, $statusArr);
}

if ($data_ini !== '' && $data_fim !== '') {
    $where[] = "DATE(data_entrada) BETWEEN ? AND ?";
    $types  .= 'ss';
    $args[]  = $data_ini; $args[] = $data_fim;
} elseif ($data_ini !== '') {
    $where[] = "DATE(data_entrada) >= ?";
    $types  .= 's';
    $args[]  = $data_ini;
} elseif ($data_fim !== '') {
    $where[] = "DATE(data_entrada) <= ?";
    $types  .= 's';
    $args[]  = $data_fim;
}

$valor_min_num = ($valor_min === '' ? null : (float)str_replace(',','.', $valor_min));
$valor_max_num = ($valor_max === '' ? null : (float)str_replace(',','.', $valor_max));

if ($valor_min_num !== null && $valor_max_num !== null) {
    if ($valor_min_num > $valor_max_num) { $t=$valor_min_num; $valor_min_num=$valor_max_num; $valor_max_num=$t; }
    $where[] = "COALESCE(valor_total,0) BETWEEN ? AND ?";
    $types  .= 'dd';
    $args[]  = $valor_min_num; $args[] = $valor_max_num;
} elseif ($valor_min_num !== null) {
    $where[] = "COALESCE(valor_total,0) >= ?";
    $types  .= 'd';
    $args[]  = $valor_min_num;
} elseif ($valor_max_num !== null) {
    $where[] = "COALESCE(valor_total,0) <= ?";
    $types  .= 'd';
    $args[]  = $valor_max_num;
}

$where_sql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

/* ============================================================
   4) Queries
   ============================================================ */
$sql_count = "SELECT COUNT(*) FROM ordens_servico $where_sql";
$stmt = $conn->prepare($sql_count);
bind_all($stmt, $types, $args);
$stmt->execute();
$stmt->bind_result($total_rows);
$stmt->fetch();
$stmt->close();

$total_rows  = (int)$total_rows;
$total_pages = max(1, (int)ceil($total_rows / max(1,$per_page)));

if ($offset >= $total_rows && $total_rows > 0) {
    $page = 1; $offset = 0;
}

$sql = "
    SELECT 
        id, nome, telefone, cpf,
        endereco, modelo, servico, observacao,
        data_entrada, hora_entrada,
        valor_total, metodo_pagamento, pago, status,
        valor_dinheiro_pix, valor_cartao,
        senha_padrao, senha_escrita, client_id
    FROM ordens_servico
    $where_sql
    ORDER BY id DESC
    LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);

$args_list   = $args;
$types_list  = $types . 'ii';
$args_list[] = $per_page;
$args_list[] = $offset;

bind_all($stmt, $types_list, $args_list);
$stmt->execute();
$res  = $stmt->get_result();
$rows = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* Datas para mini calendário */
$availableDates = [];
try {
    $whereDates = ["tenant_id = ?"];
    $typesDates = "i";
    $argsDates  = [$tenant_id];

    if (!is_null($shop_id)) {
        $whereDates[] = "shop_id = ?";
        $typesDates  .= "i";
        $argsDates[]  = $shop_id;
    }

    $sql_dates = "
        SELECT DISTINCT DATE(data_entrada) AS d
        FROM ordens_servico
        WHERE " . implode(" AND ", $whereDates) . "
        ORDER BY d DESC
        LIMIT 5000
    ";

    $st = $conn->prepare($sql_dates);
    bind_all($st, $typesDates, $argsDates);
    $st->execute();
    $rs = $st->get_result();
    while ($row = $rs->fetch_assoc()) {
        if (!empty($row['d'])) $availableDates[] = $row['d'];
    }
    $st->close();
} catch (\Throwable $e) {
    $availableDates = [];
}

/* ============================================================
   5) Helpers de Render
   ============================================================ */
if (!function_exists('brl')) {
    function brl($n): string {
        return 'R$ '.number_format((float)$n, 2, ',', '.');
    }
}

if (!function_exists('statusColor')) {
    function statusColor(string $s): string {
        $map = [
            'pendente'            => '#e3b341',
            'em_andamento'        => '#3a82ff',
            'concluido'           => '#43d17c',
            'cancelado'           => '#e05c5c',
            'aguardando_retirada' => '#ff8c2b',
            'orcamento'           => '#a45bff'
        ];
        return $map[$s] ?? '#5b5b5b';
    }
}

if (!function_exists('render_list')) {
    function render_list(array $rows): string {
        ob_start();

        if (!$rows) {
            echo '<p class="vazio">Nenhuma ordem encontrada.</p>';
            return ob_get_clean();
        }

        $statusLabels = [
            'pendente'            => 'Pendente',
            'em_andamento'        => 'Em andamento',
            'orcamento'           => 'Orçamento',
            'aguardando_retirada' => 'Aguardando retirada',
            'concluido'           => 'Concluído',
            'cancelado'           => 'Cancelado',
        ];

        foreach ($rows as $r) {
            $id = (int)($r['id'] ?? 0);
            $st = (string)($r['status'] ?? 'pendente');
            $cor = statusColor($st);

            $valor_total = (float)($r['valor_total'] ?? 0);
            $pagoNum     = (float)($r['pago'] ?? 0);
            $pagoFlag    = $pagoNum > 0;

            $pagoTexto   = $pagoFlag ? ('✅ Sim (' . brl($valor_total) . ')') : '❌ Não';

            $vdin = (float)($r['valor_dinheiro_pix'] ?? 0);
            $vcar = (float)($r['valor_cartao'] ?? 0);

            $nome = trim((string)($r['nome'] ?? ''));
            $modelo = trim((string)($r['modelo'] ?? ''));
            $servico = trim((string)($r['servico'] ?? ''));
            $obs = trim((string)($r['observacao'] ?? ''));

            $data = (string)($r['data_entrada'] ?? '');
            $hora = (string)($r['hora_entrada'] ?? '');
            ?>
            <div class="os-card"
                 data-id="<?= $id ?>"
                 data-status="<?= htmlspecialchars($st, ENT_QUOTES) ?>"
                 data-pago="<?= $pagoFlag ? 1 : 0 ?>"
                 data-metodo="<?= htmlspecialchars((string)($r['metodo_pagamento'] ?? ''), ENT_QUOTES) ?>"
                 data-valor-total="<?= htmlspecialchars((string)$valor_total, ENT_QUOTES) ?>"
                 data-valor_dinheiro_pix="<?= htmlspecialchars((string)$vdin, ENT_QUOTES) ?>"
                 data-valor_cartao="<?= htmlspecialchars((string)$vcar, ENT_QUOTES) ?>">

                <div class="os-left">
                    <span class="os-id">#<?= str_pad((string)$id, 5, '0', STR_PAD_LEFT) ?></span>
                    <h2><?= htmlspecialchars($nome !== '' ? $nome : 'Sem nome') ?></h2>
                    <p><strong>Modelo:</strong> <?= htmlspecialchars($modelo !== '' ? $modelo : '-') ?></p>
                    <p><strong>Serviço:</strong> <?= htmlspecialchars($servico !== '' ? $servico : '-') ?></p>
                    <?php if ($obs !== ''): ?>
                        <p class="obs"><strong>Obs:</strong> <?= htmlspecialchars($obs) ?></p>
                    <?php endif; ?>
                </div>

                <div class="os-right">
                    <div class="status-pill" style="--bg:<?= $cor ?>;">
                        <select class="status-select status-select-card"
                                data-id="<?= $id ?>"
                                data-status-atual="<?= htmlspecialchars($st, ENT_QUOTES) ?>"
                                title="Alterar status">
                            <?php foreach ($statusLabels as $key => $label): ?>
                                <option value="<?= $key ?>" <?= $key === $st ? 'selected' : '' ?>>
                                    <?= $label ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="infos">
                        <span class="info-data"><strong>Data:</strong>
                            <?= $data ? htmlspecialchars(date('d/m/Y', strtotime($data))) : '-' ?>
                        </span>
                        <span class="info-hora"><strong>Hora:</strong>
                            <?= $hora ? htmlspecialchars(substr($hora,0,5)) : '-' ?>
                        </span>
                        <span class="info-pago"><strong>Pago:</strong>
                            <?= $pagoTexto ?>
                        </span>
                    </div>

                    <div class="acoes">
                        <button class="btn ver" title="Ver"><i class="fa-solid fa-eye"></i></button>
                        <button class="btn print" title="Imprimir OS"><i class="fa-solid fa-print"></i></button>
                        <button class="btn garantia" title="Imprimir Garantia"><i class="fa-solid fa-shield-halved"></i></button>
                        <button class="btn excluir" title="Excluir"><i class="fa-solid fa-trash"></i></button>
                    </div>
                </div>
            </div>
            <?php
        }
        return ob_get_clean();
    }
}

if (!function_exists('render_pager')) {
    function render_pager(int $page, int $total_pages, int $per_page, string $base_qs, int $total_rows): string {
        ob_start();
        $base  = $base_qs ? ($base_qs.'&') : '';
        $start = max(1, $page - 2);
        $end   = min($total_pages, $page + 2);
        ?>
        <div class="pager">
            <div>Total: <span id="totalRows"><?= $total_rows ?></span></div>
            <div class="pager-pages">
                <?php if ($page > 1): ?>
                    <a class="pg first" href="?<?= $base ?>p=1&pp=<?= $per_page ?>" data-page="1" title="Primeira página">&laquo;&laquo;</a>
                    <a class="pg prev" href="?<?= $base ?>p=<?= $page-1 ?>&pp=<?= $per_page ?>" data-page="<?= $page-1 ?>" title="Página anterior">&laquo;</a>
                <?php endif; ?>

                <?php for ($i=$start; $i<=$end; $i++): ?>
                    <a class="pg <?= $i === $page ? 'active' : '' ?>" href="?<?= $base ?>p=<?= $i ?>&pp=<?= $per_page ?>" data-page="<?= $i ?>"><?= $i ?></a>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a class="pg next" href="?<?= $base ?>p=<?= $page+1 ?>&pp=<?= $per_page ?>" data-page="<?= $page+1 ?>" title="Próxima página">&raquo;</a>
                    <a class="pg last" href="?<?= $base ?>p=<?= $total_pages ?>&pp=<?= $per_page ?>" data-page="<?= $total_pages ?>" title="Última página">&raquo;&raquo;</a>
                <?php endif; ?>
            </div>
            <div>
                <label>Por página:
                    <select id="pp">
                        <?php foreach ([5,10,25,50,100] as $n): ?>
                            <option value="<?= $n ?>" <?= $n === $per_page ? 'selected' : '' ?>><?= $n ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/* ============================================================
   6) Resposta Parcial ou HTML Completo
   ============================================================ */
if ($isPartial) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok'    => true,
        'list'  => render_list($rows),
        'pager' => render_pager($page, $total_pages, $per_page, $base_qs, $total_rows),
        'total' => $total_rows
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

include_once __DIR__ . '/includes/header.php';
$pagina = 'os';
include_once __DIR__ . '/includes/navbar.php';

$header_date_value = ($data_ini !== '' && $data_ini === $data_fim) ? $data_ini : '';
$header_status_value = (count($statusArr) === 1) ? (string)$statusArr[0] : '';
?>
<link rel="stylesheet" href="css/os.css">

<style>
/* ============================================================
   Estilos específicos (Fallbacks, Status, Calendar, Sign)
   ============================================================ */
.modal.hidden{ display:none !important; }

/* STATUS TAG */
.os-card .status-pill{ position: relative; display: inline-block; background: transparent !important; border: 0 !important; padding: 0 !important; box-shadow: none !important; }
.os-card .status-pill::after{ content: "▾"; position: absolute; right: 10px; top: 50%; transform: translateY(-50%); pointer-events: none; font-size: 10px; opacity: .75; color: var(--accent, #5b5b5b); }
.os-card .status-select-card, #status_select_view { --accent: #5b5b5b; --accent-rgb: 91,91,91; appearance: none !important; -webkit-appearance: none !important; -moz-appearance: none !important; height: 26px; padding: 0 24px 0 12px; border-radius: 999px; background: rgba(var(--accent-rgb), .10) !important; border: 1px solid rgba(var(--accent-rgb), .45) !important; color: var(--accent) !important; font-weight: 700; font-size: 12px; line-height: 1; box-shadow: none !important; outline: none !important; cursor: pointer; transition: background .15s ease, border-color .15s ease, color .15s ease; }
.os-card .status-select-card:hover, #status_select_view:hover { background: rgba(var(--accent-rgb), .14) !important; border-color: rgba(var(--accent-rgb), .65) !important; }
.os-card .status-select-card:focus, #status_select_view:focus { outline: none !important; box-shadow: none !important; border-color: rgba(var(--accent-rgb), .85) !important; }
html[data-theme="dark"] .os-card .status-select-card, body[data-theme="dark"] .os-card .status-select-card, body.dark .os-card .status-select-card, html.dark .os-card .status-select-card, html[data-theme="dark"] #status_select_view, body[data-theme="dark"] #status_select_view, body.dark #status_select_view, html.dark #status_select_view { background: rgba(var(--accent-rgb), .16) !important; border-color: rgba(var(--accent-rgb), .55) !important; }

/* CORES DOS STATUS */
.os-card .status-select-card[data-status-atual="pendente"], #status_select_view[data-status-atual="pendente"] { --accent:#e3b341; --accent-rgb:227,179,65; }
.os-card .status-select-card[data-status-atual="em_andamento"], #status_select_view[data-status-atual="em_andamento"] { --accent:#3a82ff; --accent-rgb:58,130,255; }
.os-card .status-select-card[data-status-atual="orcamento"], #status_select_view[data-status-atual="orcamento"] { --accent:#a45bff; --accent-rgb:164,91,255; }
.os-card .status-select-card[data-status-atual="aguardando_retirada"], #status_select_view[data-status-atual="aguardando_retirada"] { --accent:#ff8c2b; --accent-rgb:255,140,43; }
.os-card .status-select-card[data-status-atual="concluido"], #status_select_view[data-status-atual="concluido"] { --accent:#43d17c; --accent-rgb:67,209,124; }
.os-card .status-select-card[data-status-atual="cancelado"], #status_select_view[data-status-atual="cancelado"] { --accent:#e05c5c; --accent-rgb:224,92,92; }

/* Header & Calendar */
.os-title-row { display:flex; align-items:center; gap:14px; flex-wrap:wrap; }
.os-date-picker { position: relative; display:flex; align-items:center; gap:8px; flex-wrap:wrap; padding:2px 0; }
.os-date-picker .dp-toggle { display:flex; align-items:center; gap:8px; padding: 6px 10px; border-radius: 10px; border: 1px solid var(--div, #2b3342); background: rgba(0,0,0,0.04); font-size: 11px; font-weight: 600; cursor: pointer; user-select: none; }
html[data-theme="dark"] .os-date-picker .dp-toggle, body.dark .os-date-picker .dp-toggle { background: rgba(255,255,255,0.04); }
.btn-mini { padding: 6px 10px !important; font-size: 11px !important; border-radius: 10px !important; }

/* MINI CALENDÁRIO POP */
.mini-cal { position: absolute; top: 36px; left: 0; z-index: 50; width: auto; border-radius: 14px; border: 1px solid var(--div, #2b3342); background: var(--card, #1a1f27); box-shadow: 0 10px 30px rgba(0,0,0,.25); padding: 10px 10px 12px; }
.mini-cal.hidden { display:none !important; }
.mini-cal .mc-head { display:flex; align-items:center; justify-content: space-between; gap: 8px; padding: 4px 2px 8px; }
.mini-cal .mc-title { font-size: 12px; font-weight: 700; letter-spacing: .2px; opacity: .95; }
.mini-cal .mc-nav { display:flex; gap:6px; }
.mini-cal .mc-nav button { border: 1px solid var(--div, #2b3342); background: transparent; color: inherit; border-radius: 8px; padding: 4px 8px; font-size: 11px; cursor: pointer; }
.mini-cal .mc-week { display:grid; grid-template-columns: repeat(7, 1fr); gap: 4px; padding: 0 2px 6px; font-size: 9px; font-weight: 700; opacity: .6; text-align:center; }
.mini-cal .mc-grid { display:grid; grid-template-columns: repeat(7, 1fr); gap: 4px; }
.mini-cal .mc-day, .mini-cal .mc-empty { height: 28px; display:flex; align-items:center; justify-content:center; border-radius: 8px; font-size: 11px; }
.mini-cal .mc-empty { opacity: 0.12; border: 1px dashed rgba(120,120,120,0.15); }
.mini-cal .mc-day { border: 1px solid rgba(120,120,120,0.25); background: rgba(255,255,255,0.03); cursor: pointer; font-weight: 700; }
.mini-cal .mc-day:hover { border-color: rgba(77,179,255,0.6); outline: 1px solid rgba(77,179,255,0.25); }
.mini-cal .mc-day.active { border-color: rgba(77,179,255,0.9); background: rgba(77,179,255,0.12); }
.mini-cal .mc-foot { display:flex; align-items:center; justify-content: space-between; margin-top: 8px; font-size: 10px; opacity: .7; }

/* Fix dark mode inputs */
#modalViewServico #senhaEscrita_view { background: #ffffff !important; color: #111827 !important; border: 1px solid #cbd5e1 !important; }
html[data-theme="dark"] #modalViewServico #senhaEscrita_view, .dark #modalViewServico #senhaEscrita_view { background: #1f2329 !important; color: #e8edf2 !important; border: 1px solid #2e343d !important; }
html[data-theme="dark"] #modalViewServico #senhaEscrita_view::placeholder, .dark #modalViewServico #senhaEscrita_view::placeholder { color: rgba(232, 237, 242, 0.55) !important; }

/* Status Picker Quick */
.os-status-picker { display:flex; align-items:center; gap:8px; flex-wrap:wrap; padding:2px 0; }
.status-select-quick { --accent: #5b5b5b; --accent-rgb: 91,91,91; appearance: none !important; height: 28px; padding: 0 26px 0 12px; border-radius: 999px; background: rgba(var(--accent-rgb), .10) !important; border: 1px solid rgba(var(--accent-rgb), .45) !important; color: var(--accent) !important; font-weight: 700; font-size: 12px; line-height: 1; box-shadow: none !important; outline: none !important; cursor: pointer; transition: background .15s ease, border-color .15s ease, color .15s ease; }
.os-status-picker .status-pill::after { content: "▾"; position: absolute; right: 10px; top: 50%; transform: translateY(-50%); pointer-events: none; font-size: 10px; opacity: .75; color: var(--accent, #5b5b5b); }
.status-select-quick:hover { background: rgba(var(--accent-rgb), .14) !important; border-color: rgba(var(--accent-rgb), .65) !important; }
.status-select-quick:focus { border-color: rgba(var(--accent-rgb), .85) !important; }
html[data-theme="dark"] .status-select-quick, .dark .status-select-quick { background: rgba(var(--accent-rgb), .16) !important; border-color: rgba(var(--accent-rgb), .55) !important; }
.status-select-quick[data-status-atual="pendente"] { --accent:#e3b341; --accent-rgb:227,179,65; }
.status-select-quick[data-status-atual="em_andamento"] { --accent:#3a82ff; --accent-rgb:58,130,255; }
.status-select-quick[data-status-atual="orcamento"] { --accent:#a45bff; --accent-rgb:164,91,255; }
.status-select-quick[data-status-atual="aguardando_retirada"] { --accent:#ff8c2b; --accent-rgb:255,140,43; }
.status-select-quick[data-status-atual="concluido"] { --accent:#43d17c; --accent-rgb:67,209,124; }
.status-select-quick[data-status-atual="cancelado"] { --accent:#e05c5c; --accent-rgb:224,92,92; }

/* ASSINATURA STYLES */
.sign-modal { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,.55); z-index: 10000; }
.sign-modal-content { width: min(560px, 94vw); border-radius: 14px; padding: 18px 18px 14px; background: #232832; border: 1px solid #2e343d; color: #e8edf2; box-shadow: 0 12px 34px rgba(0,0,0,.45); position: relative; }
html[data-theme="light"] .sign-modal-content { background: #ffffff; border: 1px solid rgba(15,23,42,.12); color: #0f172a; box-shadow: 0 10px 28px rgba(2,6,23,.08); }
.sign-head h2 { margin: 0 0 4px; font-size: 20px; }
.sign-sub { margin: 0 0 14px; opacity: .8; font-size: 13.5px; }
.sign-choice-grid { display: grid; grid-template-columns: 1fr; gap: 10px; }
.sign-btn { border-radius: 12px; padding: 12px 12px; border: 1px solid #2e343d; background: #2b3038; color: inherit; font-weight: 600; cursor: pointer; text-align: left; }
.sign-btn small { display:block; opacity:.7; font-weight:500; margin-top:2px; }
.sign-btn:hover { outline: 1px solid #4db3ff; }
.sign-btn.primary { border-color:#4db3ff; background: linear-gradient(135deg, rgba(77,179,255,.18), rgba(77,179,255,.06)); }
.sign-btn.ghost { opacity: .9; }
.sign-btn.small { padding:9px 10px; border-radius:10px; font-size:12.5px; }
html[data-theme="light"] .sign-btn { border: 1px solid rgba(15,23,42,.14); background: #f8fafc; }
.sign-share { margin-top:12px; padding-top:12px; border-top:1px dashed rgba(255,255,255,.08); }
html[data-theme="light"] .sign-share { border-top:1px dashed rgba(15,23,42,.12); }
.sign-share-row { display:grid; grid-template-columns: 1fr auto; gap:8px; align-items:center; }
#signShareLink { width:100%; padding:10px 10px; border-radius:10px; border:1px solid #2e343d; background:#1f2329; color: inherit; font-size:12px; }
html[data-theme="light"] #signShareLink { border:1px solid rgba(15,23,42,.15); background:#fff; }
.sign-qr-wrap { display:grid; grid-template-columns:120px 1fr; gap:12px; align-items:center; margin-top:10px; }
.sign-qr { width:120px; height:120px; border-radius:10px; background: rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.08); display:flex; align-items:center; justify-content:center; overflow:hidden; }
html[data-theme="light"] .sign-qr { background:#f8fafc; border:1px solid rgba(15,23,42,.12); }
.sign-canvas-wrap { border-radius:12px; border:1px dashed rgba(255,255,255,.14); background: rgba(255,255,255,.04); padding:10px; }
html[data-theme="light"] .sign-canvas-wrap { border:1px dashed rgba(15,23,42,.18); background:#f8fafc; }
#signCanvas { width:100%; height:190px; border-radius:8px; background:#ffffff; display:block; }
.sign-actions { display:flex; justify-content:space-between; align-items:center; margin-top:10px; gap:10px; }
.sign-actions-right { display:inline-flex; gap:8px; }

/* Grid e Scroll (Técnicos) */
.tech-grid { display: flex; flex-direction: column; gap: 8px; max-height: 280px; overflow-y: auto; padding-right: 4px; }
.tech-btn { padding: 12px 15px; border: 1px solid #e2e8f0; background: #f8fafc; color: #334155; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; display: flex; align-items: center; justify-content: space-between; transition: all 0.2s; text-align: left; }
.tech-btn.new-tech { border-color: #22c55e; background: rgba(34, 197, 94, 0.1); color: #15803d; }
.tech-btn.new-tech:hover { background: #22c55e; color: white; }
html:not([data-theme="light"]) .tech-btn { border-color: #38bdf8; background: rgba(56, 189, 248, 0.08); color: #e8edf2; }
html:not([data-theme="light"]) .tech-btn:hover { background: #38bdf8; color: #fff; }
html:not([data-theme="light"]) #inputBuscaTecnico { background: #1f2329; border-color: #2e343d; color: #fff; }
.tech-btn:hover { transform: translateX(2px); border-color: #38bdf8; }

@media (max-width: 900px) and (orientation: landscape) {
    #modalSignChoice.modal, #modalSignCanvas.modal { align-items: stretch !important; justify-content: stretch !important; padding: 0 !important; }
    .sign-modal-content { width: 100vw !important; max-width: 100vw !important; height: 100vh !important; max-height: 100vh !important; margin: 0 !important; border-radius: 0 !important; overflow-y: auto !important; padding: 14px !important; }
    #signCanvas { height: 42vh !important; min-height: 160px !important; }
}
</style>

<div class="os-page">
    <header class="os-header">
        <div class="os-title-row">
            <h1>Ordens de Serviço</h1>
            <div class="os-date-picker">
                <button type="button" id="calendarToggle" class="dp-toggle" title="Filtrar por data">
                    <i class="fa-regular fa-calendar"></i>
                    <span id="calendarLabel">Filtrar por data</span>
                </button>
                <div class="os-status-picker">
                    <div class="status-pill">
                        <select id="quickStatusSelect" class="status-select-quick" data-status-atual="<?= htmlspecialchars($header_status_value, ENT_QUOTES) ?>" title="Filtrar por status">
                            <option value="">Todos status</option>
                            <option value="pendente">Pendente</option>
                            <option value="em_andamento">Em andamento</option>
                            <option value="orcamento">Orçamento</option>
                            <option value="aguardando_retirada">Aguardando retirada</option>
                            <option value="concluido">Concluído</option>
                            <option value="cancelado">Cancelado</option>
                        </select>
                    </div>
                </div>
                <div id="miniCalendar" class="mini-cal hidden" aria-hidden="true">
                    <div class="mc-head">
                        <div class="mc-title" id="mcTitle">—</div>
                        <div class="mc-nav">
                            <button type="button" id="mcPrev" title="Mês anterior">◀</button>
                            <button type="button" id="mcNext" title="Próximo mês">▶</button>
                        </div>
                    </div>
                    <div class="mc-week">
                        <div>D</div><div>S</div><div>T</div><div>Q</div><div>Q</div><div>S</div><div>S</div>
                    </div>
                    <div class="mc-grid" id="mcGrid"></div>
                    <div class="mc-foot">
                        <span id="mcHint">Somente datas com OS</span>
                        <span id="mcCount"></span>
                    </div>
                </div>
                <button type="button" id="btnHoje" class="btn ghost btn-mini" title="Filtrar por hoje">Hoje</button>
                <button type="button" id="btnDataClear" class="btn ghost btn-mini" title="Remover filtro de data">Limpar data</button>
                
                <div class="quick-search-box">
                    <input type="text" id="qSearchInput" placeholder="Busca rápida (Nome, CPF, OS...)" autocomplete="off">
                    <button type="button" id="btnQSearchAction"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
                </div>
        </div>
        <div class="header-actions">
            <button id="btnFiltro" class="btn primary"><i class="fa-solid fa-filter"></i> Filtros Avançados</button>
            <button id="btnLimpar" class="btn ghost" title="Limpar filtros">Limpar</button>
        </div>
    </header>

    <div id="osList" class="os-list">
        <?= render_list($rows) ?>
    </div>

    <footer class="os-footer" id="paginacao">
        <?= render_pager($page, $total_pages, $per_page, $base_qs, $total_rows) ?>
    </footer>
</div>

<div id="modalFiltros" class="modal hidden" aria-hidden="true">
    <div class="modal-body" style="max-width:780px">
        <h3>Filtros avançados</h3>
        <form id="filtrosForm" onsubmit="return false;">
            <div class="grid-3" style="gap:14px;margin-top:10px">
                <div><label>OS (nº ou faixa)</label><input type="text" name="ids" placeholder="123 ou 100-200" value="<?= htmlspecialchars($ids) ?>"></div>
                <div><label>Nome</label><input type="text" name="nome" placeholder="Cliente..." value="<?= htmlspecialchars($nome) ?>"></div>
                <div><label>Modelo</label><input type="text" name="modelo" placeholder="Ex.: iPhone 11" value="<?= htmlspecialchars($modelo) ?>"></div>
                <div><label>Serviço</label><input type="text" name="servico" placeholder="Ex.: Troca de tela" value="<?= htmlspecialchars($servico) ?>"></div>
                <div><label>Telefone</label><input type="text" name="telefone" placeholder="(xx) xxxxx-xxxx" value="<?= htmlspecialchars($telefone) ?>"></div>
                <div><label>CPF</label><input type="text" name="cpf" placeholder="000.000.000-00" value="<?= htmlspecialchars($cpf) ?>"></div>
                <div><label>Data (início)</label><input type="date" name="data_ini" value="<?= htmlspecialchars($data_ini) ?>"></div>
                <div><label>Data (fim)</label><input type="date" name="data_fim" value="<?= htmlspecialchars($data_fim) ?>"></div>
                <div><label>Valor mín (R$)</label><input type="number" step="0.01" name="valor_min" placeholder="0,00" inputmode="decimal" value="<?= htmlspecialchars($valor_min) ?>"></div>
                <div><label>Valor máx (R$)</label><input type="number" step="0.01" name="valor_max" placeholder="0,00" inputmode="decimal" value="<?= htmlspecialchars($valor_max) ?>"></div>
            </div>
            <div style="margin-top:8px">
                <label>Status</label>
                <div class="chips">
                    <?php
                    $stList = ['pendente','em_andamento','concluido','cancelado','aguardando_retirada','orcamento'];
                    foreach ($stList as $st):
                        $checked = in_array($st, $statusArr, true) ? 'checked' : '';
                    ?>
                        <label><input type="checkbox" name="status[]" value="<?= $st ?>" <?= $checked ?>> <?= $st ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-actions" style="margin-top:14px">
                <button class="btn-ghost" data-close>Cancelar</button>
                <button id="btnAplicarFiltros" type="button" class="btn primary"><i class="fa-solid fa-check"></i> Aplicar</button>
            </div>
        </form>
    </div>
</div>

<div id="modalSignChoice" class="modal sign-modal" style="display:none;">
    <div class="modal-content sign-modal-content">
        <span class="close-btn" id="closeSignChoice">&times;</span>
        <div class="sign-head">
            <h2>Assinatura do cliente</h2>
            <p class="sign-sub">Você quer coletar uma assinatura agora?</p>
        </div>
        <input type="hidden" id="signChoiceOsId" value="">
        <div class="sign-choice-grid">
            <button type="button" class="sign-btn primary" id="btnSignNow">✍️ Assinar neste dispositivo</button>
            <button type="button" class="sign-btn" id="btnSignOnPhone">📱 Assinar no celular<small>Gera link e QR</small></button>
            <button type="button" class="sign-btn ghost" id="btnSkipSign">✅ Já está assinado (⏭️ Clique para pular)</button>
        </div>
        <div class="sign-share" id="signShareBox" hidden>
            <div class="sign-share-row">
                <input type="text" id="signShareLink" readonly>
                <button type="button" class="sign-btn small" id="btnCopySignLink">Copiar</button>
            </div>
            <div class="sign-qr-wrap">
                <div id="signQrBox" class="sign-qr"></div>
                <div class="sign-qr-hint">Abra o link no celular para assinar.</div>
            </div>
        </div>
    </div>
</div>

<div id="modalSignCanvas" class="modal sign-modal" style="display:none;">
    <div class="modal-content sign-modal-content">
        <span class="close-btn" id="closeSignCanvas">&times;</span>
        <div class="sign-head">
            <h2>Assinatura do cliente</h2>
            <p class="sign-sub">Assine com o dedo ou mouse.</p>
        </div>
        <input type="hidden" id="signCanvasOsId" value="">
        <div class="sign-canvas-wrap">
            <canvas id="signCanvas"></canvas>
        </div>
        <div class="sign-actions">
            <button type="button" class="sign-btn ghost small" id="btnClearSign">Limpar</button>
            <div class="sign-actions-right">
                <button type="button" class="sign-btn small" id="btnBackSignCanvas">Voltar</button>
                <button type="button" class="sign-btn small" id="btnCancelSignCanvas">Cancelar</button>
                <button type="button" class="sign-btn primary small" id="btnSaveSignCanvas">Salvar assinatura</button>
            </div>
        </div>
    </div>
</div>

<div id="modalSelecionarTecnico" class="modal" style="display:none; align-items:center; justify-content:center; z-index:10001; background:rgba(0,0,0,0.6);">
  <div class="modal-content" style="max-width:420px; width:95%; padding:20px; border-radius:12px; display:flex; flex-direction:column; gap:15px;">
    
    <div style="text-align:center;">
        <h3 style="margin:0 0 5px 0; color:var(--text-color, #333);">Técnico Responsável</h3>
        <p style="opacity:0.8; margin:0; font-size:13px;">Quem realizou o serviço?</p>
    </div>

    <div style="position:relative;">
        <input type="text" id="inputBuscaTecnico" placeholder="Digite o nome..." autocomplete="off" 
               style="width:100%; padding:12px 40px 12px 12px; border-radius:8px; border:1px solid #ccc; font-size:15px; outline:none;">
        <i class="fa fa-search" style="position:absolute; right:12px; top:12px; opacity:0.5; pointer-events:none;"></i>
    </div>
    
    <div id="listaTecnicosGrid" class="tech-grid custom-scroll">
       </div>

    <button type="button" id="btnPularTecnico" class="sign-btn ghost small" style="width:100%; justify-content:center; color:#666; margin-top:5px;">
        Pular esta etapa <i class="fa fa-angle-right" style="margin-left:5px;"></i>
    </button>
  </div>
</div>

<div id="modalViewServico" class="modal hidden" aria-hidden="true">
    <div class="modal-content">
        <span class="close-btn" data-close>&times;</span>
        <div class="os-header os-header-simples">
            <span class="os-numero" id="viewOsNumero">Ordem Nº ______</span>
        </div>
        <form id="formViewServico" autocomplete="off">
            <input type="hidden" name="id" id="os_id_view">
            <input type="hidden" name="client_id" id="client_id_view">
            <div class="form-row">
                <div class="form-group" style="position:relative"><label>Nome:</label><input type="text" name="nome" id="cli_nome_view" autocomplete="off" placeholder="Digite o nome" required><div class="auto-list" id="auto_nome_view" hidden></div></div>
                <div class="form-group"><label>Telefone:</label><input type="text" name="telefone" id="cli_telefone_view" placeholder="(XX) XXXXX-XXXX"></div>
                <div class="form-group" style="position:relative"><label>CPF:</label><input type="text" name="cpf" id="cli_cpf_view" autocomplete="off" placeholder="000.000.000-00"><div class="auto-list" id="auto_cpf_view" hidden></div></div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:1"><label>CEP:</label><input type="text" name="cep" id="cli_cep_view" maxlength="9" placeholder="00000-000"></div>
                <div class="form-group" style="flex:2"><label>Logradouro:</label><input type="text" name="logradouro" id="cli_logradouro_view" placeholder="Rua / Avenida"></div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:1"><label>Número:</label><input type="text" name="numero" id="cli_numero_view" placeholder="Nº"></div>
                <div class="form-group" style="flex:2"><label>Bairro:</label><input type="text" name="bairro" id="cli_bairro_view" placeholder="Bairro"></div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:2"><label>Cidade:</label><input type="text" name="cidade" id="cli_cidade_view" placeholder="Cidade"></div>
                <div class="form-group" style="flex:1"><label>UF:</label><input type="text" name="uf" id="cli_uf_view" maxlength="2" placeholder="UF"></div>
            </div>
            <input type="hidden" name="endereco" id="cli_endereco_view">
            <div class="form-row">
                <div class="form-group"><label>Modelo do aparelho:</label><input type="text" name="modelo" id="modelo_view" placeholder="Ex: Galaxy A32, iPhone 11" required></div>
                <div class="form-group" style="position:relative"><label>Serviço prestado:</label><input type="text" id="servicoInput_view" class="view-field" data-field="servico" placeholder="Ex: tela, vidro, conector..." autocomplete="new-password" spellcheck="false"><input type="hidden" id="servicoReal_view" name="servico"><div class="auto-list" id="servicoSugestoes_view" hidden></div></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Data de entrada:</label><input type="date" name="data" id="data_view" required></div>
                <div class="form-group"><label>Hora de entrada:</label><input type="time" name="hora" id="hora_view" required></div>
            </div>
            <div class="form-group"><label>Observações:</label><textarea name="observacao" id="observacao_view" rows="3" placeholder="Detalhes adicionais..."></textarea></div>
            <div class="form-row">
                <div class="form-group" style="flex:1"><label>💵 Valor Dinheiro / Pix (R$)</label><input type="number" name="valor_dinheiro_pix" id="valor_dinheiro_pix_view" step="0.01" placeholder="0.00" inputmode="decimal"></div>
                <div class="form-group" style="flex:1"><label>💳 Valor Cartão (R$)</label><input type="number" name="valor_cartao" id="valor_cartao_view" step="0.01" placeholder="0.00" inputmode="decimal"></div>
            </div>
            <input type="hidden" name="valor_total" id="valor_total_hidden_view">
            <input type="hidden" name="metodo_pagamento" id="metodo_pagamento_hidden_view">
            <div class="form-row">
                <div class="form-group" style="flex:1"><label>✅ Valor total pago</label><input type="text" id="valor_pago_view" readonly placeholder="R$ 0,00"></div>
                <div class="form-group" style="flex:1"><label>✅ Método de pagamento</label><input type="text" id="metodo_pagamento_view" readonly placeholder="—"></div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:1">
                    <label>Status da OS</label>
                    <select id="status_select_view" data-status-atual="">
                        <option value="pendente">Pendente</option>
                        <option value="em_andamento">Em andamento</option>
                        <option value="orcamento">Orçamento</option>
                        <option value="aguardando_retirada">Aguardando retirada</option>
                        <option value="concluido">Concluído</option>
                        <option value="cancelado">Cancelado</option>
                    </select>
                    <small style="opacity:.7;display:block;margin-top:6px">Ao selecionar <b>Concluído</b>, abrirá o modal de pagamento.</small>
                </div>
            </div>
            <div class="form-group senha-linha">
                <div class="senha-row">
                    <label for="senhaEscrita_view">Senha:</label>
                    <canvas id="patternCanvas_view" width="130" height="130" style="width:130px;height:130px;"></canvas>
                    <input type="text" id="senhaEscrita_view" name="senha_escrita" placeholder="Senha escrita (se houver)">
<div class="senha-checks">
    <label class="check-elegante">
        <input type="radio" name="pagamento_fake_view" value="retirada" checked>
        <span class="checkmark"></span>Pagamento na retirada
    </label>
    <label class="check-elegante">
        <input type="radio" name="pagamento_fake_view" value="entrada">
        <span class="checkmark"></span>Pagamento na entrada
    </label>
</div>
                </div>
                <input type="hidden" name="senha_padrao" id="senhaPadrao_view">
            </div>
            <p class="aviso-vermelho">Aparelho só será liberado mediante apresentação desta ordem de serviço.</p>
            <p class="aviso-multa">Caso o aparelho não seja retirado em até 30 (trinta) dias após a conclusão do serviço, será cobrada multa de 1% (um por cento) ao dia sobre o valor total do serviço, conforme o Artigo 408 do Código Civil Brasileiro.</p>
            <p class="assinatura">_______________________________________<br><small>Assinatura do cliente</small></p>
            <button type="submit" class="btn-submit">Salvar Alterações</button>
        </form>
    </div>
</div>

<script>
window.__osAvailableDates = <?= json_encode($availableDates, JSON_UNESCAPED_UNICODE) ?>;
window.__osHeaderDateValue = <?= json_encode($header_date_value, JSON_UNESCAPED_UNICODE) ?>;
window.__osHeaderStatusValue = <?= json_encode($header_status_value, JSON_UNESCAPED_UNICODE) ?>;
const HAS_TECH_SIG_GLOBAL = <?= $enableTechSig === 1 ? 'true' : 'false' ?>;
</script>

<script>
(function(){
  const $  = (s, el=document) => el.querySelector(s);
  const $$ = (s, el=document) => Array.from(el.querySelectorAll(s));
  const modalFiltros = $('#modalFiltros');
  const modalView    = $('#modalViewServico');

  document.addEventListener('DOMContentLoaded', () => {
    [modalFiltros, modalView].forEach(m => { if(m){ m.classList.add('hidden'); m.setAttribute('aria-hidden','true'); } });
    window.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeAll(); });
    $$('[data-close]').forEach(btn => btn.addEventListener('click', (e) => { e.preventDefault(); closeAll(); }));
    [modalFiltros, modalView].forEach(m => { if(m) m.addEventListener('click', (e) => { if (e.target === m) closeModal(m); }); });
    wireAll();
  });

  function openModal(m){ if(m){ m.classList.remove('hidden'); m.setAttribute('aria-hidden','false'); } }
  function closeModal(m){ if(m){ m.classList.add('hidden'); m.setAttribute('aria-hidden','true'); } }
  function closeAll(){ closeModal(modalFiltros); closeModal(modalView); }

  function qsParams(){ const sp = new URLSearchParams(window.location.search); sp.delete('partial'); return sp; }
  async function fetchList(sp, pushState = true){
    try{
      const params = new URLSearchParams(sp); params.set('partial','1');
      const r = await fetch('os.php?' + params.toString(), { cache:'no-store' });
      const j = await r.json();
      if (!j?.ok) throw new Error(j?.msg || 'Falha ao atualizar lista.');
      const listEl = $('#osList'); const pagEl = $('#paginacao');
      if (listEl) listEl.innerHTML = j.list || '';
      if (pagEl)  pagEl.innerHTML  = j.pager || '';
      if (pushState) { const clean = new URLSearchParams(sp); const url = 'os.php' + (clean.toString() ? ('?' + clean.toString()) : ''); history.pushState({}, '', url); }
      wireList();
    }catch(err){ console.error(err); alert(err.message || 'Erro ao atualizar lista.'); }
  }
  window.fetchList = fetchList; window.qsParams = qsParams;
  window.addEventListener('popstate', () => fetchList(qsParams(), false));

  function wireHeader(){
    const btnFiltro = $('#btnFiltro'); const btnLimpar = $('#btnLimpar'); const btnAplicar = $('#btnAplicarFiltros'); const formFiltros = $('#filtrosForm');
    btnFiltro?.addEventListener('click', () => openModal(modalFiltros));
    btnLimpar?.addEventListener('click', () => {
      history.pushState({}, '', 'os.php'); fetchList(new URLSearchParams(), false); closeAll(); updateCalendarLabel('');
      try{ const sel = $('#quickStatusSelect'); if (sel){ sel.value = ''; sel.setAttribute('data-status-atual',''); } }catch(_){}
    });
    btnAplicar?.addEventListener('click', () => {
      if (!formFiltros) return;
      const fd = new FormData(formFiltros); const sp = new URLSearchParams();
      for (const [k,v] of fd.entries()){ const val = String(v).trim(); if (!val) continue; sp.append(k, val); }
      const current = qsParams(); if (current.get('pp')) sp.set('pp', current.get('pp'));
      sp.set('p', '1'); fetchList(sp); closeAll();
    });
  }

  function wirePager(){
    document.addEventListener('click', (e) => {
      const a = e.target.closest('.pager a.pg'); if (!a) return;
      e.preventDefault(); const page = a.getAttribute('data-page'); if (!page) return;
      const sp = qsParams(); sp.set('p', page); fetchList(sp);
    });
    document.addEventListener('change', (e) => {
      const sel = e.target.closest('#pp'); if (!sel) return;
      const n = sel.value; const sp = qsParams(); sp.set('pp', n); sp.set('p', '1'); fetchList(sp);
    });
  }

  /* MINI CALENDARIO */
  const available = Array.isArray(window.__osAvailableDates) ? window.__osAvailableDates : [];
  const availableSet = new Set(available);
  const monthsList = (() => { const set = new Set(); for (const d of available) { if (typeof d === 'string' && d.length >= 7) set.add(d.slice(0,7)); } return Array.from(set).sort(); })();
  function monthIndexOf(ym){ return monthsList.indexOf(ym); }
  function dateStr(y,m,d){ return `${y}-${String(m).padStart(2,'0')}-${String(d).padStart(2,'0')}`; }
  function prettyDateBR(str){ try{ const [y,m,d] = str.split('-').map(n=>parseInt(n,10)); if (!y||!m||!d) return str; return `${String(d).padStart(2,'0')}/${String(m).padStart(2,'0')}/${y}`; }catch(_){ return str; } }
  function updateCalendarLabel(selected){ const label = $('#calendarLabel'); if (!label) return; label.textContent = selected ? prettyDateBR(selected) : 'Filtrar por data'; }
  function applyDateFilter(dateStrValue){ const sp = qsParams(); if (!dateStrValue) { sp.delete('data_ini'); sp.delete('data_fim'); } else { sp.set('data_ini', dateStrValue); sp.set('data_fim', dateStrValue); } sp.set('p','1'); fetchList(sp); updateCalendarLabel(dateStrValue); }
  function buildCalendar(viewYm, selectedDate){
    const grid = $('#mcGrid'); const title = $('#mcTitle'); const count = $('#mcCount'); const btnPrev = $('#mcPrev'); const btnNext = $('#mcNext');
    if (!grid || !title) return; grid.innerHTML = '';
    if (!monthsList.length) { title.textContent = 'Sem datas'; btnPrev.disabled = true; btnNext.disabled = true; if(count) count.textContent=''; return; }
    if (!viewYm) viewYm = selectedDate ? selectedDate.slice(0,7) : monthsList[monthsList.length-1];
    if (!monthsList.includes(viewYm)) viewYm = monthsList[monthsList.length-1];
    const [yy, mm] = viewYm.split('-').map(n=>parseInt(n,10)); const month0 = mm - 1;
    const dtTitle = new Date(yy, month0, 1); title.textContent = dtTitle.toLocaleDateString('pt-BR', { month:'long', year:'numeric' });
    const idx = monthIndexOf(viewYm); btnPrev.disabled = idx <= 0; btnNext.disabled = idx < 0 || idx >= monthsList.length-1;
    btnPrev.onclick = () => buildCalendar(monthsList[Math.max(0, idx-1)], selectedDate);
    btnNext.onclick = () => buildCalendar(monthsList[Math.min(monthsList.length-1, idx+1)], selectedDate);
    const monthDates = available.filter(d => d.startsWith(viewYm)); if (count) count.textContent = monthDates.length ? `${monthDates.length} dia(s)` : '';
    const first = new Date(yy, month0, 1); const last = new Date(yy, month0+1, 0); const daysInMonth = last.getDate(); const startDow = first.getDay();
    for (let i=0;i<startDow;i++){ const e = document.createElement('div'); e.className = 'mc-empty'; grid.appendChild(e); }
    for (let day=1; day<=daysInMonth; day++){
      const ds = dateStr(yy, mm, day);
      if (!availableSet.has(ds)) { const e = document.createElement('div'); e.className = 'mc-empty'; grid.appendChild(e); continue; }
      const btn = document.createElement('button'); btn.type = 'button'; btn.className = 'mc-day'; btn.textContent = String(day);
      if (selectedDate === ds) btn.classList.add('active');
      btn.onclick = () => { applyDateFilter(ds); buildCalendar(viewYm, ds); hideCalendar(); };
      grid.appendChild(btn);
    }
  }
  function showCalendar(){ const cal = $('#miniCalendar'); if(!cal) return; cal.classList.remove('hidden'); cal.setAttribute('aria-hidden','false'); const sel = getSelectedDateFromQS() || (window.__osHeaderDateValue||''); updateCalendarLabel(sel); buildCalendar(sel ? sel.slice(0,7) : '', sel); }
  function hideCalendar(){ const cal = $('#miniCalendar'); if(cal){ cal.classList.add('hidden'); cal.setAttribute('aria-hidden','true'); } }
  function toggleCalendar(){ const cal = $('#miniCalendar'); if(!cal) return; if(cal.classList.contains('hidden')) showCalendar(); else hideCalendar(); }
  function getSelectedDateFromQS(){ const sp = qsParams(); const a = sp.get('data_ini')||''; const b = sp.get('data_fim')||''; return (a && b && a === b) ? a : ''; }
  function wireMiniCalendar(){
    const toggle = $('#calendarToggle'); const btnHoje = $('#btnHoje'); const btnClear = $('#btnDataClear');
    updateCalendarLabel(getSelectedDateFromQS() || (window.__osHeaderDateValue||''));
    toggle?.addEventListener('click', (e) => { e.preventDefault(); toggleCalendar(); });
    document.addEventListener('click', (e) => { const cal=$('#miniCalendar'); if(!cal||cal.classList.contains('hidden'))return; if(!(e.target.closest('#miniCalendar')||e.target.closest('#calendarToggle'))) hideCalendar(); });
    btnHoje?.addEventListener('click', () => { const t = new Date(); applyDateFilter(dateStr(t.getFullYear(), t.getMonth()+1, t.getDate())); });
    btnClear?.addEventListener('click', () => applyDateFilter(''));
  }

  /* HELPERS UI */
  function updateCardFromField(id, campo, valor){
    const card = document.querySelector(`.os-card[data-id="${id}"]`); if (!card) return;
    if (campo === 'status') {
      card.dataset.status = valor;
      const sel = card.querySelector('.status-select-card'); const pill = card.querySelector('.status-pill');
      if (sel) { sel.value = valor; sel.setAttribute('data-status-atual', valor); }
      if (pill) {
        const map = { pendente:'#e3b341', em_andamento:'#3a82ff', concluido:'#43d17c', cancelado:'#e05c5c', aguardando_retirada:'#ff8c2b', orcamento:'#a45bff' };
        pill.style.setProperty('--bg', map[valor] || '#5b5b5b');
      }
    }
    if (campo === 'pago') { card.dataset.pago = (Number(valor) > 0 ? '1' : '0'); card.dataset.valorTotal = String(valor ?? card.dataset.valorTotal ?? ''); }
    if (campo === 'metodo_pagamento') card.dataset.metodo = valor || '';
    if (campo === 'valor_dinheiro_pix') card.setAttribute('data-valor_dinheiro_pix', String(valor ?? 0));
    if (campo === 'valor_cartao') card.setAttribute('data-valor_cartao', String(valor ?? 0));
  }
  window.updateCardFromField = updateCardFromField;

  function wireList(){
    $$('.os-card .btn.ver').forEach(b => b.onclick = () => { const id = b.closest('.os-card')?.dataset.id; if(id) openViewOS(id); });
    $$('.os-card .btn.print').forEach(b => b.onclick = () => { const id = b.closest('.os-card')?.dataset.id; if(id) window.open(`includes/gerar_pdf_os.php?id=${encodeURIComponent(id)}`, '_blank'); });
    $$('.os-card .btn.garantia').forEach(b => b.onclick = async () => {
        const card = b.closest('.os-card'); const id = card?.dataset.id; if(!id)return;
        if(card?.dataset.status !== 'concluido'){ alert('A garantia só pode ser emitida após concluir a OS.'); return; }
        try{ await gerarEImprimirGarantia(id); }catch(e){ alert('Erro ao gerar garantia.'); }
    });
    $$('.os-card .btn.excluir').forEach(b => b.onclick = async () => {
        const card = b.closest('.os-card'); const id = card?.dataset.id; if(!id)return;
        if(!confirm(`Excluir OS #${id}?`)) return;
        try{
            const r = await fetch('includes/deletar_os.php', { method:'POST', headers:{ 'Content-Type':'application/x-www-form-urlencoded' }, body: new URLSearchParams({ id }) });
            const j = await r.json().catch(()=> ({})); if(!r.ok || j?.ok === false) throw new Error(j?.msg || 'Falha ao excluir.');
            card.remove(); fetchList(qsParams(), false);
        }catch(e){ alert(e.message); }
    });
  }

  const toNum = v => { if(v==null)return 0; let s=String(v).trim().replace(/[R$\s]/g,''); if(s.includes(',')&&s.includes('.')) s=s.replace(/\./g,'').replace(',','.'); else if(s.includes(',')) s=s.replace(',','.'); return isNaN(Number(s))?0:Number(s); };
  const fmtBR = n => new Intl.NumberFormat('pt-BR', { style:'currency', currency:'BRL' }).format(Number(n || 0));

  window.gerarEImprimirGarantia = async function(id, opts = {}){
    const base = `includes/gerar_pdf_garantia.php?id=${id}`;
    const noSign = opts.noSign ? '&no_sign=1' : '';
    await fetch(base + '&save=1' + noSign, { cache: 'no-store' }).catch(()=>{});
    const url = base + '&print=1' + noSign + '&_=' + Date.now();
    window.open(url, '_blank');
  };

  /* ============================================================
     ✅ LOGICA TECNICO (Fetch, Criar, Render)
     ============================================================ */
  const modalTech = $('#modalSelecionarTecnico');
  const inputTech = $('#inputBuscaTecnico');
  const gridTech  = $('#listaTecnicosGrid');
  const btnSkipTech = $('#btnPularTecnico');
  let ALL_TECHS = []; let _resolveTech = null;

  const normaliza = (s) => (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
  function distancia(a, b) { const m = a.length, n = b.length; if (!m) return n; if (!n) return m; const dp = Array.from({ length: m + 1 }, () => new Array(n + 1)); for (let i=0; i<=m; i++) dp[i][0] = i; for (let j=0; j<=n; j++) dp[0][j] = j; for (let i=1; i<=m; i++) { for (let j=1; j<=n; j++) { const c = a[i-1] === b[j-1] ? 0 : 1; dp[i][j] = Math.min(dp[i-1][j]+1, dp[i][j-1]+1, dp[i-1][j-1]+c); } } return dp[m][n]; }

  async function fetchTecnicos() { try { const r = await fetch('includes/ajax_tecnicos.php?action=listar'); const j = await r.json(); return j.ok ? j.data : []; } catch (e) { return []; } }
  async function criarTecnico(nome) { try { const fd = new FormData(); fd.append('nome', nome); const r = await fetch('includes/ajax_tecnicos.php?action=criar', { method:'POST', body:fd }); const j = await r.json(); if (j.ok) return j.id; alert(j.msg || 'Erro ao criar técnico'); return null; } catch(e) { console.error(e); return null; } }
  async function vincularTecnicoOS(osId, techId) { const fd = new FormData(); fd.append('os_id', osId); fd.append('tecnico_id', techId); await fetch('includes/ajax_tecnicos.php?action=salvar', { method:'POST', body:fd }); }

  function renderizarLista(filtro = '') {
    if(!gridTech) return;
    gridTech.innerHTML = '';
    const termo = normaliza(filtro);
    let displayList = ALL_TECHS.map(t => { const tNorm = normaliza(t.nome); let score = 100; if (tNorm === termo) score = 0; else if (tNorm.includes(termo)) score = 0.1; else score = distancia(termo, tNorm); return { ...t, score, tNorm }; });
    displayList.sort((a,b) => a.score - b.score);
    const matchExato = displayList.find(t => t.score === 0);
    if (termo.length > 1 && !matchExato) { const btnNew = document.createElement('div'); btnNew.className = 'tech-btn new-tech'; btnNew.innerHTML = `<span><i class="fa fa-plus-circle"></i> Cadastrar "<b>${filtro}</b>"</span><i class="fa fa-arrow-right"></i>`; btnNew.onclick = () => confirmarSelecao(null, filtro); gridTech.appendChild(btnNew); }
    let count = 0; const limit = termo ? 8 : 50; 
    displayList.forEach(t => { if (termo && t.score > (termo.length + 3)) return; if (count >= limit) return; const btn = document.createElement('div'); btn.className = 'tech-btn'; if (termo && t.score < 1) btn.style.borderColor = '#38bdf8'; btn.innerHTML = `<span><i class="fa fa-user"></i> ${t.nome}</span>${t.score === 0 ? '<i class="fa fa-check-circle" style="color:green"></i>' : ''}`; btn.onclick = () => confirmarSelecao(t.id, t.nome); gridTech.appendChild(btn); count++; });
    if (count === 0 && !termo) { gridTech.innerHTML = '<div style="text-align:center; opacity:0.6; padding:10px; font-size:13px;">Nenhum técnico encontrado.<br>Digite acima para cadastrar.</div>'; }
  }

  async function confirmarSelecao(id, nomeParaCriar) {
    gridTech.innerHTML = '<div style="text-align:center; padding:20px;"><i class="fa fa-spinner fa-spin"></i> Processando...</div>';
    inputTech.disabled = true;
    let finalId = id; const currentOsId = inputTech.dataset.osId;
    if (!finalId && nomeParaCriar) finalId = await criarTecnico(nomeParaCriar);
    if (finalId) { await vincularTecnicoOS(currentOsId, finalId); modalTech.style.display = 'none'; if (_resolveTech) _resolveTech(true); } else { inputTech.disabled = false; inputTech.focus(); renderizarLista(inputTech.value); }
  }

  window.selecionarTecnico = async function(osId) {
    return new Promise(async (resolve) => {
        _resolveTech = resolve; inputTech.dataset.osId = osId; inputTech.value = ''; inputTech.disabled = false;
        gridTech.innerHTML = '<div style="text-align:center; padding:10px;"><i class="fa fa-spinner fa-spin"></i> Carregando...</div>';
        modalTech.style.display = 'flex';
        ALL_TECHS = await fetchTecnicos(); renderizarLista(''); 
        setTimeout(() => inputTech.focus(), 100);
        inputTech.oninput = (e) => renderizarLista(e.target.value);
        inputTech.onkeydown = (e) => { if (e.key === 'Enter') { e.preventDefault(); const firstBtn = gridTech.querySelector('.tech-btn'); if (firstBtn) firstBtn.click(); } };
        btnSkipTech.onclick = () => { modalTech.style.display = 'none'; resolve(false); };
    });
  };

  /* ============================================================
     ✅ FLUXO DE ASSINATURA + IMPRESSÃO
     ============================================================ */
  async function fluxoAssinaturaGarantiaEImpressao(osId){
    let assinou = false;
    // 1. Assinatura
    if (typeof window.abrirCardAssinaturaGarantia === 'function') {
      try {
        const result = await window.abrirCardAssinaturaGarantia(osId, { autoPrint: false });
        assinou = result && result.signed;
      } catch (e) { console.error('Falha no fluxo de assinatura:', e); }
    }
    // 2. Técnico (SÓ SE ATIVO)
    if (typeof HAS_TECH_SIG_GLOBAL !== 'undefined' && HAS_TECH_SIG_GLOBAL === true) {
        await new Promise(r => setTimeout(r, 250));
        await window.selecionarTecnico(osId);
    }
    // 3. Print
    const opts = assinou ? {} : { noSign: true };
    gerarEImprimirGarantia(osId, opts);
  }

  /* ============================================================
     ✅ MODAL PAGAMENTO (CORRIGIDO)
     ============================================================ */
  function abrirModalPagamento({ id, onCancel, onConfirm, dinPix: dinPixArg, cartao: cartaoArg }) {
    const card = document.querySelector(`.os-card[data-id="${id}"]`);
    let dinPix = 0; let cartao = 0;
    if (dinPixArg != null || cartaoArg != null) { dinPix = toNum(dinPixArg); cartao = toNum(cartaoArg); }
    else if (card) { dinPix = toNum(card.getAttribute('data-valor_dinheiro_pix')); cartao = toNum(card.getAttribute('data-valor_cartao')); }

    const label = n => (Number(n) > 0 ? fmtBR(n) : '—');
    document.querySelectorAll('.modal-pagamento').forEach(m => m.remove());

    const modalPg = document.createElement('div');
    modalPg.className = 'modal-pagamento show';
    modalPg.innerHTML = `
      <div class="modal-pagamento-content">
        <h2>Finalizar Pagamento</h2>
        <div class="grid-opcoes">
          <button class="opcao" data-tipo="dinheiro">💵 Dinheiro<br><small>${label(dinPix)}</small></button>
          <button class="opcao" data-tipo="pix">🟢 Pix<br><small>${label(dinPix)}</small></button>
          <button class="opcao" data-tipo="credito">💳 Crédito<br><small>${label(cartao)}</small></button>
          <button class="opcao" data-tipo="debito">💳 Débito<br><small>${label(cartao)}</small></button>
          <button class="opcao destaque" data-tipo="misto">🧩 Pagamento misto</button>
        </div>
        <div class="footer-acoes"><button class="cancel-btn">Cancelar</button></div>
      </div>
    `;
    document.body.appendChild(modalPg);

    if (!document.getElementById('__modalPgCSS_v2')) {
        const s = document.createElement('style'); s.id = '__modalPgCSS_v2';
        s.textContent = `.modal-pagamento{position:fixed;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.5);z-index:9999} .modal-pagamento-content{background:#232832;border:1px solid #2e343d;border-radius:12px;padding:18px;width:min(520px,92vw);color:#e8edf2;box-shadow:0 10px 30px rgba(0,0,0,.4)} html[data-theme="light"] .modal-pagamento-content{background:#fff;color:#0f172a;border:1px solid rgba(15,23,42,.12)} .desc{opacity:.85;margin:6px 0 12px} .grid-opcoes{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px} .opcao{padding:14px 12px;border-radius:12px;border:1px solid #2e343d;background:#2b3038;color:#e8edf2;cursor:pointer;text-align:center;font-weight:600} html[data-theme="light"] .opcao{background:#f8fafc;color:#0f172a;border:1px solid rgba(15,23,42,.14)} .opcao small{display:block;opacity:.8;font-weight:500;margin-top:4px} .opcao:hover{outline:1px solid #4db3ff} .opcao.destaque{grid-column:1/-1;border-color:#4db3ff} .footer-acoes{display:flex;justify-content:flex-end;margin-top:14px} .cancel-btn{padding:10px 14px;border-radius:10px;border:1px solid #e05c5c;background:#2b3038;color:#e8edf2;cursor:pointer} html[data-theme="light"] .cancel-btn{background:#fff;color:#0f172a} .linha{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px} .linha input{width:100%;padding:10px;border-radius:10px;border:1px solid #2e343d;background:#1f2329;color:#e8edf2} html[data-theme="light"] .linha input{background:#fff;border:1px solid rgba(15,23,42,.15);color:#0f172a} .resumo{margin-top:8px;text-align:center;opacity:.9} .acoes{display:flex;justify-content:space-between;margin-top:12px} .confirm-btn{padding:10px 14px;border-radius:10px;border:1px solid #43d17c;background:#2b3038;color:#e8edf2;cursor:pointer} html[data-theme="light"] .confirm-btn{background:#fff;color:#0f172a} .back-btn{padding:10px 14px;border-radius:10px;border:1px solid #2e343d;background:#2b3038;color:#e8edf2;cursor:pointer} html[data-theme="light"] .back-btn{background:#fff;color:#0f172a;border:1px solid rgba(15,23,42,.15)}`;
        document.head.appendChild(s);
    }

    const close = () => { modalPg.remove(); onCancel && onCancel(); };
    modalPg.querySelector('.cancel-btn').onclick = close;
    modalPg.addEventListener('click', (e) => { if (e.target === modalPg) close(); });

    async function finalizar(tipo, valores = {}) {
        try {
            let metodo = ''; let valor_total = 0;
            if (tipo === 'dinheiro') { if (dinPix <= 0) return alert('Dinheiro/Pix está zerado.'); metodo = 'dinheiro'; valor_total = dinPix; }
            else if (tipo === 'pix') { if (dinPix <= 0) return alert('Dinheiro/Pix está zerado.'); metodo = 'pix'; valor_total = dinPix; }
            else if (tipo === 'credito') { if (cartao <= 0) return alert('Cartão está zerado.'); metodo = 'credito'; valor_total = cartao; }
            else if (tipo === 'debito') { if (cartao <= 0) return alert('Cartão está zerado.'); metodo = 'debito'; valor_total = cartao; }
            else if (tipo === 'misto') {
                const { pix=0, dinheiro=0, credito=0, debito=0 } = valores;
                const p = toNum(pix), d = toNum(dinheiro), c = toNum(credito), b = toNum(debito);
                valor_total = +(p + d + c + b).toFixed(2);
                if (valor_total <= 0) return alert('Informe algum valor.'); metodo = 'misto';
            } else { return alert('Tipo inválido.'); }

            const payload = new URLSearchParams({ id, status: 'concluido', tipo_pagamento: tipo === 'misto' ? 'misto' : metodo, valor_confirmado: String(valor_total.toFixed(2)) });
            if (tipo === 'misto') { payload.set('pix', valores.pix||0); payload.set('dinheiro', valores.dinheiro||0); payload.set('credito', valores.credito||0); payload.set('debito', valores.debito||0); }

            const resp = await fetch('includes/atualizar_status.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: payload });
            const jj = await resp.json().catch(() => ({}));
            if (!resp.ok || jj?.ok === false) throw new Error(jj?.msg || 'Erro ao salvar pagamento.');

            modalPg.remove();

            try { if (typeof updateCardFromField === 'function') { updateCardFromField(parseInt(id, 10), 'status', 'concluido'); updateCardFromField(parseInt(id, 10), 'pago', valor_total.toFixed(2)); updateCardFromField(parseInt(id, 10), 'metodo_pagamento', metodo); } } catch (e) {}

            try { await fluxoAssinaturaGarantiaEImpressao(id); } catch (e) { console.error('Erro garantia:', e); alert('Pagamento ok, erro assinatura.'); }

            onConfirm && onConfirm({ tipo_pagamento: metodo, valor_confirmado: valor_total.toFixed(2) });
        } catch (e) { console.error(e); alert(e.message || 'Erro ao salvar pagamento.'); }
    }

    modalPg.querySelectorAll('.opcao').forEach(btn => {
        btn.addEventListener('click', () => {
            const tipo = btn.dataset.tipo;
            if (tipo !== 'misto') return finalizar(tipo);
            const box = modalPg.querySelector('.modal-pagamento-content');
            box.innerHTML = `<h2>Pagamento misto</h2><p class="desc">Distribua os valores:</p><div class="linha"><div><label style="opacity:.85">Pix</label><input id="m_pix" type="number" step="0.01" min="0" placeholder="0.00"></div><div><label style="opacity:.85">Dinheiro</label><input id="m_din" type="number" step="0.01" min="0" placeholder="0.00"></div></div><div class="linha"><div><label style="opacity:.85">Crédito</label><input id="m_cred" type="number" step="0.01" min="0" placeholder="0.00"></div><div><label style="opacity:.85">Débito</label><input id="m_deb" type="number" step="0.01" min="0" placeholder="0.00"></div></div><div class="resumo" id="mix_resumo"></div><div class="acoes"><button class="back-btn">Voltar</button><button class="confirm-btn">Confirmar</button></div>`;
            const $pix = box.querySelector('#m_pix'); const $din = box.querySelector('#m_din'); const $cred = box.querySelector('#m_cred'); const $deb = box.querySelector('#m_deb'); const $res = box.querySelector('#mix_resumo');
            const upd = () => $res.textContent = `Total: ${fmtBR(toNum($pix.value)+toNum($din.value)+toNum($cred.value)+toNum($deb.value))}`;
            [$pix, $din, $cred, $deb].forEach(i => i.addEventListener('input', upd)); upd();
            box.querySelector('.back-btn').onclick = () => { modalPg.remove(); abrirModalPagamento({ id, onCancel, onConfirm }); };
            box.querySelector('.confirm-btn').onclick = () => finalizar('misto', { pix: $pix.value, dinheiro: $din.value, credito: $cred.value, debito: $deb.value });
        });
    });
  }
  window.abrirModalPagamento = abrirModalPagamento;

  function bindStatusUniversal(){
    if (window.__osStatusUniversalBound) return; window.__osStatusUniversalBound = true;
    const labels = { pendente:'Pendente', em_andamento:'Em andamento', orcamento:'Orçamento', aguardando_retirada:'Aguardando retirada', concluido:'Concluído', cancelado:'Cancelado' };
    const colors = { pendente:'#e3b341', em_andamento:'#3a82ff', concluido:'#43d17c', cancelado:'#e05c5c', aguardando_retirada:'#ff8c2b', orcamento:'#a45bff' };
    function setPillBgBySelect(sel, status){ const pill = sel.closest('.status-pill'); if (!pill) return; pill.style.setProperty('--bg', colors[status] || '#5b5b5b'); }
    async function postStatus(id, status){ const r = await fetch('includes/atualizar_status.php', { method:'POST', headers:{ 'Content-Type':'application/x-www-form-urlencoded' }, body: new URLSearchParams({ id, status }) }); const j = await r.json().catch(()=> ({})); if (!r.ok || j?.ok === false) throw new Error(j?.msg || 'Erro ao atualizar status.'); return j; }
    document.addEventListener('change', async (e) => {
        const cardSel = e.target?.closest?.('.status-select-card'); const viewSel = (e.target && e.target.id === 'status_select_view') ? e.target : null;
        if (!cardSel && !viewSel) return; e.stopImmediatePropagation();
        const sel = cardSel || viewSel; const isCard = !!cardSel; const id = isCard ? sel.dataset.id : ($('#os_id_view')?.value || '');
        if (!id) return;
        const novo = sel.value; const ant = sel.getAttribute('data-status-atual') || '';
        if (!confirm(ant ? `Mudar status de "${labels[ant]||ant}" para "${labels[novo]||novo}"?` : `Mudar status para "${labels[novo]||novo}"?`)) { if (ant) sel.value = ant; if (isCard) setPillBgBySelect(sel, ant || 'pendente'); return; }
        sel.setAttribute('data-status-atual', novo); if (isCard) setPillBgBySelect(sel, novo);
        if (novo === 'concluido') {
            const dinPixView = !isCard ? ($('#valor_dinheiro_pix_view')?.value ?? 0) : null; const cartaoView = !isCard ? ($('#valor_cartao_view')?.value ?? 0) : null;
            abrirModalPagamento({ id, dinPix: dinPixView, cartao: cartaoView,
                onCancel: () => { const prev = ant || 'em_andamento'; sel.value = prev; sel.setAttribute('data-status-atual', prev); if (isCard) setPillBgBySelect(sel, prev); },
                onConfirm: ({ tipo_pagamento, valor_confirmado }) => { try{ updateCardFromField(parseInt(id,10), 'status', 'concluido'); updateCardFromField(parseInt(id,10), 'pago', valor_confirmado); updateCardFromField(parseInt(id,10), 'metodo_pagamento', tipo_pagamento); }catch(_){} try { closeModal(modalView); } catch(_){} if (typeof fetchList === 'function') setTimeout(() => fetchList(qsParams(), false), 300); }
            });
            return;
        }
        try { await postStatus(id, novo); try { updateCardFromField(parseInt(id,10), 'status', novo); } catch(_){} if (typeof fetchList === 'function') setTimeout(() => fetchList(qsParams(), false), 200); }
        catch (err) { console.error(err); alert(err.message || 'Erro ao atualizar status.'); const prev = ant || 'pendente'; sel.value = prev; sel.setAttribute('data-status-atual', prev); if (isCard) setPillBgBySelect(sel, prev); }
    }, true);
  }

  const formView = $('#formViewServico'); let __viewOriginal = {};
  function wireServicoPrestadoView(){
    const input = $('#servicoInput_view'); const hidden = $('#servicoReal_view'); const box = $('#servicoSugestoes_view'); if (!input || !hidden) return;
    const sync = () => { hidden.value = input.value; };
    input.addEventListener('input', () => { sync(); if (box) { const v = input.value.trim(); box.hidden = !v; } });
    input.addEventListener('blur', () => { sync(); if (box) setTimeout(() => box.hidden = true, 120); });
  }
  function montarEnderecoCompletoView(){
    const logradouro = $('#cli_logradouro_view')?.value||''; const numero = $('#cli_numero_view')?.value||''; const bairro = $('#cli_bairro_view')?.value||''; const cidade = $('#cli_cidade_view')?.value||''; const uf = $('#cli_uf_view')?.value||''; const cep = $('#cli_cep_view')?.value||'';
    const out = [ logradouro, numero ? `, ${numero}` : '', bairro ? ` — ${bairro}` : '', cidade ? ` — ${cidade}` : '', uf ? `/${uf}` : '', cep ? ` — CEP ${cep}` : '' ].join('').trim();
    const hidden = $('#cli_endereco_view'); if (hidden) hidden.value = out;
  }
async function openViewOS(id){
    try{
      const r = await fetch('includes/get_os.php?id=' + encodeURIComponent(id), { cache:'no-store' }); 
      const j = await r.json();
      if (!j?.ok || !j.data) { alert(j?.msg || 'Falha ao carregar O.S.'); return; }
      const d = j.data;
      
      $('#os_id_view').value = d.id || id; 
      $('#client_id_view').value = d.client_id || ''; 
      $('#viewOsNumero').textContent = `Ordem Nº ${String(d.id||id).padStart(5,'0')}`;
      
      $('#cli_nome_view').value = d.nome||''; 
      $('#cli_telefone_view').value = d.telefone||''; 
      $('#cli_cpf_view').value = d.cpf||'';
      $('#cli_cep_view').value = d.cep||''; 
      $('#cli_logradouro_view').value = d.logradouro||''; 
      $('#cli_numero_view').value = d.numero||'';
      $('#cli_bairro_view').value = d.bairro||''; 
      $('#cli_cidade_view').value = d.cidade||''; 
      $('#cli_uf_view').value = d.uf||'';
      
      $('#modelo_view').value = d.modelo||''; 
      $('#servicoInput_view').value = d.servico||''; 
      $('#servicoReal_view').value = d.servico||'';
      $('#data_view').value = (d.data_entrada||'').slice(0,10); 
      $('#hora_view').value = (d.hora_entrada||'').slice(0,5); 
      $('#observacao_view').value = d.observacao||'';
      
      $('#valor_dinheiro_pix_view').value = (d.valor_dinheiro_pix ?? '') !== null ? String(d.valor_dinheiro_pix ?? '') : ''; 
      $('#valor_cartao_view').value = (d.valor_cartao ?? '') !== null ? String(d.valor_cartao ?? '') : '';
      
      $('#valor_pago_view').value = fmtBR(d.pago||0); 
      $('#metodo_pagamento_view').value = d.metodo_pagamento||'—';
      
      const st = d.status||'pendente'; 
      const stSel = $('#status_select_view'); 
      if (stSel) { stSel.value = st; stSel.setAttribute('data-status-atual', st); }
      
      $('#senhaEscrita_view').value = d.senha_escrita||''; 
      $('#senhaPadrao_view').value = d.senha_padrao||'';
      
      const condPag = d.pagamento_momento || 'retirada'; 
      const radios = document.querySelectorAll('input[name="pagamento_fake_view"]');
      radios.forEach(r => r.checked = (r.value === condPag));

      montarEnderecoCompletoView();

      __viewOriginal = { 
          nome: d.nome||'', 
          telefone: d.telefone||'', 
          cpf: d.cpf||'', 
          endereco: d.endereco||'', 
          modelo: d.modelo||'', 
          servico: d.servico||'', 
          observacao: d.observacao||'', 
          data_entrada: (d.data_entrada||'').slice(0,10), 
          hora_entrada: (d.hora_entrada||'').slice(0,5), 
          valor_dinheiro_pix: String(d.valor_dinheiro_pix ?? ''), 
          valor_cartao: String(d.valor_cartao ?? ''), 
          senha_escrita: d.senha_escrita||'', 
          senha_padrao: d.senha_padrao||'',
          pagamento_momento: condPag 
      };
      
      openModal(modalView);
    }catch(err){ console.error(err); alert('Erro ao carregar O.S.'); }
  }
  window.openViewOS = openViewOS;

  async function salvarCampo(id, campo, valor){
    const resp = await fetch('includes/atualizar_os.php', { method:'POST', headers:{ 'Content-Type':'application/x-www-form-urlencoded' }, body: new URLSearchParams({ id, campo, valor }) });
    const j = await resp.json().catch(()=> ({})); if (!resp.ok || !j?.ok) throw new Error(j?.msg || ('Erro ao atualizar ' + campo));
  }
  formView?.addEventListener('submit', async (e) => {
    e.preventDefault(); 
    const id = $('#os_id_view')?.value; 
    if (!id) return alert('ID erro.');
    
    montarEnderecoCompletoView();
    
    const condPagSelecionada = document.querySelector('input[name="pagamento_fake_view"]:checked')?.value || 'retirada';
    const payload = {
      nome: $('#cli_nome_view')?.value.trim()||'', 
      telefone: $('#cli_telefone_view')?.value.trim()||'', 
      cpf: $('#cli_cpf_view')?.value.trim()||'', 
      endereco: $('#cli_endereco_view')?.value.trim()||'', 
      modelo: $('#modelo_view')?.value.trim()||'',
      servico: ($('#servicoInput_view')?.value??'').trim(), 
      observacao: $('#observacao_view')?.value.trim()||'',
      data_entrada: $('#data_view')?.value||'', 
      hora_entrada: $('#hora_view')?.value||'',
      valor_dinheiro_pix: $('#valor_dinheiro_pix_view')?.value??'', 
      valor_cartao: $('#valor_cartao_view')?.value??'',
      senha_escrita: $('#senhaEscrita_view')?.value.trim()||'',
      senha_padrao: $('#senhaPadrao_view')?.value.trim()||'',
      pagamento_momento: condPagSelecionada
    };

    const campos = [
        'nome','telefone','cpf','endereco','modelo','servico','observacao',
        'data_entrada','hora_entrada','valor_dinheiro_pix','valor_cartao',
        'senha_escrita','senha_padrao','pagamento_momento'
    ];    
    const changes = [];
    for (const c of campos) {
      const novo = String(payload[c] ?? ''); 
      const ant = String(__viewOriginal[c] ?? '');
      
      if (c.startsWith('valor_')) { 
          if (String(toNum(novo)) !== String(toNum(ant))) changes.push([c, String(toNum(novo)||0)]); 
      }
      else { 
          if (novo !== ant) changes.push([c, novo]); 
      }
    }

    if (!changes.length) { alert('Nada para atualizar.'); return; }
    
    try{ 
        for (const [campo, valor] of changes) { 
            await salvarCampo(id, campo, valor); 
            updateCardFromField(parseInt(id,10), campo, valor); 
            __viewOriginal[campo] = valor; 
        } 
        closeModal(modalView); 
        fetchList(qsParams(), false); 
    }
    catch(err){ console.error(err); alert(err.message || 'Erro ao salvar alterações.'); }
  });

  function wireQuickSearch(){
    const inp = $('#qSearchInput');
    const btn = $('#btnQSearchAction');
    if(!inp || !btn) return;

    const sp = qsParams();
    if(sp.get('ids')) inp.value = sp.get('ids');
    else if(sp.get('nome')) inp.value = sp.get('nome');
    else if(sp.get('cpf')) inp.value = sp.get('cpf');

    const execSearch = () => {
        const val = inp.value.trim();
        const sp = qsParams();
        
        sp.delete('ids'); 
        sp.delete('nome'); 
        sp.delete('cpf');

        if(val) {
            const isNumeric = /^\d+$/.test(val.replace(/[.-]/g, ''));
            const hasFormat = /[.-]/.test(val);

            if (isNumeric && val.length < 6 && !hasFormat) {
                sp.set('ids', val);
            } else if (isNumeric || hasFormat) {
                sp.set('cpf', val);
            } else {
                sp.set('nome', val);
            }
        }

        sp.set('p', '1');
        fetchList(sp);
    };

    btn.addEventListener('click', execSearch);
    inp.addEventListener('keypress', (e) => {
        if(e.key === 'Enter') {
            e.preventDefault();
            execSearch();
        }
    });
  }
  function applyStatusFilterQuick(statusValue){ const sp = qsParams(); sp.delete('status'); sp.delete('status[]'); if (statusValue) sp.set('status', statusValue); sp.set('p','1'); fetchList(sp); }
  function wireQuickStatus(){
    const sel = $('#quickStatusSelect'); if (!sel) return; const btnClear = $('#btnStatusClear');
    const sp = qsParams(); const initial = sp.get('status') || (sp.getAll('status[]').length===1?sp.getAll('status[]')[0]:'') || (window.__osHeaderStatusValue||'');
    sel.value = initial; sel.setAttribute('data-status-atual', initial);
    sel.addEventListener('change', () => { const v = sel.value||''; sel.setAttribute('data-status-atual', v); applyStatusFilterQuick(v); });
    btnClear?.addEventListener('click', () => { sel.value = ''; sel.setAttribute('data-status-atual',''); applyStatusFilterQuick(''); });
  }

  /* Logic Sign Canvas (copied logic) */
  (function(){
    const byId = id => document.getElementById(id);
    const modalChoice = byId('modalSignChoice'); const modalCanvas = byId('modalSignCanvas'); if (!modalChoice || !modalCanvas) return;
    const inputChoiceId = byId('signChoiceOsId'); const inputCanvasId = byId('signCanvasOsId');
    const shareBox = byId('signShareBox'); const shareLink = byId('signShareLink'); const qrBox = byId('signQrBox');
    const btnNow = byId('btnSignNow'); const btnPhone = byId('btnSignOnPhone'); const btnSkip = byId('btnSkipSign');
    const closeChoice = byId('closeSignChoice'); const closeCanvas = byId('closeSignCanvas');
    const btnClear = byId('btnClearSign'); const btnBack = byId('btnBackSignCanvas'); const btnCancel = byId('btnCancelSignCanvas'); const btnSave = byId('btnSaveSignCanvas');
    const canvas = byId('signCanvas'); const ctx = canvas?.getContext?.('2d');
    if (!canvas || !ctx) return;
    function show(el){ el.style.display = 'flex'; } function hide(el){ el.style.display = 'none'; }
    function hardResetChoiceUI(){ if (shareBox) shareBox.hidden = true; if (qrBox) qrBox.innerHTML = ''; if (shareLink) shareLink.value = ''; }
    function closeAll(){ hide(modalChoice); hide(modalCanvas); hardResetChoiceUI(); }
    async function ensureQR(){ const QR = window.QRCode || window.qrcode; if (QR && typeof QR.toCanvas === 'function') return; await new Promise(resolve => { const s = document.createElement('script'); s.src = 'https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js'; s.async = true; s.onload = () => { if (!window.QRCode && window.qrcode) window.QRCode = window.qrcode; resolve(); }; s.onerror = resolve; document.head.appendChild(s); }); }
    async function getSignLink(osId, tipo){ const r = await fetch('includes/create_signature_link.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: new URLSearchParams({ os_id: osId, tipo }) }); const j = await r.json().catch(()=>null); if(!r.ok || !j || !j.ok) throw new Error(j?.error || 'Falha ao gerar link.'); return j.url; }
    function renderQRImageFallback(text){ if (!qrBox) return; const size = 140; const src = 'https://api.qrserver.com/v1/create-qr-code/?size='+size+'x'+size+'&data='+encodeURIComponent(text); qrBox.innerHTML = `<img src="${src}" alt="QR" style="width:120px;height:120px;object-fit:contain;border-radius:8px;" loading="lazy" />`; }
    async function renderQR(text){ if (!qrBox) return; qrBox.innerHTML = ''; await ensureQR(); const QR = window.QRCode || window.qrcode; if (QR && typeof QR.toCanvas === 'function') { const c = document.createElement('canvas'); qrBox.appendChild(c); try{ QR.toCanvas(c, text, { margin: 1, width: 120 }, function(err){ if (err) renderQRImageFallback(text); }); return; } catch(e){ renderQRImageFallback(text); return; } } renderQRImageFallback(text); }
    let drawing = false; let strokes = []; let currentStroke = null; let hasStroke = false;
    function strokeColorByTheme(){ return (document.documentElement.getAttribute('data-theme') === 'light') ? '#0f172a' : '#e8edf2'; }
    function setupCtx(){ ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = strokeColorByTheme(); ctx.lineWidth = 5.6; }
    function drawStroke(pts){ if (!pts || pts.length < 2) return; ctx.beginPath(); ctx.moveTo(pts[0].x, pts[0].y); for (let i = 1; i < pts.length - 1; i++){ const p = pts[i]; const n = pts[i + 1]; const mx = (p.x + n.x) / 2; const my = (p.y + n.y) / 2; ctx.quadraticCurveTo(p.x, p.y, mx, my); } const last = pts[pts.length - 1]; ctx.lineTo(last.x, last.y); ctx.stroke(); }
    function redraw(){ const w = canvas.getBoundingClientRect().width; const h = canvas.getBoundingClientRect().height; ctx.clearRect(0,0,w,h); setupCtx(); for (const s of strokes) drawStroke(s); if (currentStroke && drawing) drawStroke(currentStroke); hasStroke = strokes.some(s => s.length >= 2) || (currentStroke?.length >= 2); }
    function resizeCanvas(){ const wrap = canvas.parentElement; const rect = wrap?.getBoundingClientRect(); let wCss = rect?.width || 0; if (!wCss || wCss < 120) wCss = Math.min(window.innerWidth * 0.94, 560); const hCss = window.innerWidth <= 520 ? 210 : 190; const dpr = window.devicePixelRatio || 1; canvas.style.width = wCss + 'px'; canvas.style.height = hCss + 'px'; canvas.width = Math.floor(wCss * dpr); canvas.height = Math.floor(hCss * dpr); ctx.setTransform(1,0,0,1,0,0); ctx.scale(dpr, dpr); setupCtx(); redraw(); }
    function clearCanvas(){ drawing = false; strokes = []; currentStroke = null; hasStroke = false; const wPx = canvas.width; const hPx = canvas.height; ctx.setTransform(1, 0, 0, 1, 0, 0); ctx.clearRect(0, 0, wPx, hPx); canvas.width = wPx; canvas.height = hPx; const dpr = window.devicePixelRatio || 1; ctx.setTransform(1, 0, 0, 1, 0, 0); ctx.scale(dpr, dpr); setupCtx(); redraw(); }
    function getPos(ev){ const r = canvas.getBoundingClientRect(); const x = ev.clientX - r.left; const y = ev.clientY - r.top; return { x, y }; }
    function onDown(ev){ if (ev.pointerType === 'touch') ev.preventDefault(); drawing = true; currentStroke = []; currentStroke.push(getPos(ev)); strokes.push(currentStroke); redraw(); canvas.setPointerCapture?.(ev.pointerId); }
    function onMove(ev){ if (!drawing || !currentStroke) return; if (ev.pointerType === 'touch') ev.preventDefault(); const p = getPos(ev); const last = currentStroke[currentStroke.length - 1]; const dx = p.x - last.x; const dy = p.y - last.y; if ((dx*dx + dy*dy) < 1.4) return; currentStroke.push(p); redraw(); }
    function onUp(ev){ drawing = false; currentStroke = null; try { canvas.releasePointerCapture?.(ev.pointerId); } catch(_){} redraw(); }
    canvas.style.touchAction = 'none'; canvas.addEventListener('pointerdown', onDown); canvas.addEventListener('pointermove', onMove); canvas.addEventListener('pointerup', onUp); canvas.addEventListener('pointercancel', onUp);
    const __themeObsSign = new MutationObserver(() => redraw()); __themeObsSign.observe(document.documentElement, { attributes:true, attributeFilter:['data-theme'] });
    window.addEventListener('resize', () => { if (modalCanvas.style.display === 'flex') requestAnimationFrame(resizeCanvas); });
    async function salvarAssinaturaBackend(osId, dataUrl, endpoint){ try{ const body = new URLSearchParams({ os_id: String(osId), id: String(osId), data: dataUrl }); const r = await fetch(endpoint, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body }); const j = await r.json().catch(() => null); if (j && j.ok === false) { alert(j.msg || 'Não foi possível salvar a assinatura.'); return false; } return r.ok; }catch(e){ console.warn('Falha ao salvar assinatura:', e); alert('Falha de rede.'); return false; } }
    function criarAbridor({ endpoint, printFn, paramKey }){
      return function(osId, opts){
        opts = opts || {}; const autoPrint = !!opts.autoPrint;
        return new Promise((resolve) => {
          let done = false;
          const finish = (payload) => { if (done) return; done = true; closeAll(); if (btnNow) btnNow.onclick = null; if (btnPhone) btnPhone.onclick = null; if (btnSkip) btnSkip.onclick = null; if (btnClear) btnClear.onclick = null; if (btnBack) btnBack.onclick = null; if (btnCancel) btnCancel.onclick = null; if (btnSave) btnSave.onclick = null; resolve(payload || {}); };
          if (inputChoiceId) inputChoiceId.value = String(osId); if (inputCanvasId) inputCanvasId.value = String(osId);
          hardResetChoiceUI(); clearCanvas();
          const outChoice = (e)=>{ if(e.target === modalChoice) finish({ skipped:true, signed:false }); }; const outCanvas = (e)=>{ if(e.target === modalCanvas) finish({ skipped:true, signed:false }); };
          modalChoice.addEventListener('click', outChoice, { once:true }); modalCanvas.addEventListener('click', outCanvas, { once:true });
          if (closeChoice) closeChoice.onclick = () => finish({ skipped:true, signed:false }); if (closeCanvas) closeCanvas.onclick = () => finish({ skipped:true, signed:false });
          if (btnSkip) btnSkip.onclick = () => finish({ skipped:true, signed:false });
          if (btnNow){ btnNow.onclick = () => { hide(modalChoice); show(modalCanvas); requestAnimationFrame(() => { requestAnimationFrame(() => { resizeCanvas(); clearCanvas(); }); }); }; }
          if (btnPhone){ btnPhone.onclick = async () => { try{ const tipo = (paramKey === 'assinar_garantia') ? 'garantia' : 'os'; const url = await getSignLink(osId, tipo); if (shareLink) shareLink.value = url; if (shareBox) shareBox.hidden = false; await renderQR(url); }catch(e){ console.error(e); alert('Não foi possível gerar o link de assinatura.'); } }; }
          const btnCopy = byId('btnCopySignLink'); if (btnCopy){ btnCopy.onclick = async () => { try{ await navigator.clipboard.writeText(shareLink?.value || ''); btnCopy.textContent = 'Copiado!'; setTimeout(()=> btnCopy.textContent = 'Copiar', 900); }catch(_){ alert('Não foi possível copiar.'); } }; }
          if (btnClear) btnClear.onclick = clearCanvas;
          if (btnCancel) btnCancel.onclick = () => finish({ skipped:true, signed:false });
          if (btnBack) { btnBack.onclick = () => { hide(modalCanvas); hardResetChoiceUI(); show(modalChoice); clearCanvas(); }; }
          if (btnSave){ btnSave.onclick = async () => { if (!hasStroke) { alert('Assine no campo antes de salvar.'); return; } const dataUrl = canvas.toDataURL('image/png'); const ok = await salvarAssinaturaBackend(osId, dataUrl, endpoint); if (!ok) return; if (autoPrint && typeof printFn === 'function') { try { await printFn(osId); } catch (e) { console.error(e); } } finish({ skipped:false, signed:true, autoPrinted:autoPrint }); }; }
          show(modalChoice);
        });
      }
    }
    window.abrirCardAssinaturaGarantia = criarAbridor({ endpoint: 'includes/salvar_assinatura_garantia.php', printFn: (id) => (typeof gerarEImprimirGarantia === 'function' ? gerarEImprimirGarantia(id) : Promise.resolve()), paramKey: 'assinar_garantia' });
  })();

function wireAll(){ 
      wireHeader(); 
      wirePager(); 
      wireMiniCalendar(); 
      wireQuickStatus(); 
      wireQuickSearch();
      bindStatusUniversal(); 
      wireServicoPrestadoView(); 
      wireList(); 
  }})();
</script>
<style>@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap');

:root {
  --bg: #0e1117;
  --card: #1a1f27;
  --alt: #151921;
  --div: #2b3342;
  --txt: #e4e4e4;
  --hover: #222832;
  --acc: #4db3ff;
  --shadow: 0 6px 15px rgba(0,0,0,.4);
}

* { box-sizing: border-box; margin: 0; padding: 0; }
body {
  background: var(--bg);
  font-family: Poppins, sans-serif;
  color: var(--txt);
}

.os-page {
  max-width: 1400px;
  margin: 0 auto;
  padding: 10px 20px 80px;   /* remove o padding-top, o body já cuida disso */
 }

/* ===== HEADER ===== */
.os-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 25px;
}
.os-header h1 {
  font-size: 26px;
  font-weight: 600;
}
.os-header .header-actions {
  display: flex;
  gap: 10px;
}
.os-header input {
  background: var(--alt);
  border: 1px solid var(--div);
  color: var(--txt);
  padding: 10px 14px;
  border-radius: 8px;
  min-width: 300px;
}
.os-header button {
  background: var(--acc);
  border: none;
  color: #001522;
  border-radius: 8px;
  padding: 10px 18px;
  font-weight: 600;
  cursor: pointer;
}

/* ===== LISTA ===== */
.os-list {
  display: flex;
  flex-direction: column;
  gap: 14px;
}
.os-card {
  display: flex;
  justify-content: space-between;
  align-items: stretch;
  background: var(--card);
  border: 1px solid var(--div);
  border-radius: 12px;
  padding: 18px 22px;
  box-shadow: var(--shadow);
  transition: 0.2s;
}
.os-card:hover {
  background: var(--hover);
  transform: translateY(-2px);
}
.os-left {
  flex: 1;
}
.os-left h2 {
  font-size: 18px;
  margin-bottom: 6px;
}
.os-left p {
  font-size: 14px;
  color: #bfc4ca;
}
.os-left .obs {
  margin-top: 4px;
  color: #ccc;
  font-style: italic;
}
.os-id {
  display: inline-block;
  color: var(--acc);
  font-weight: 600;
  margin-bottom: 2px;
}

/* ===== RIGHT SIDE ===== */
.os-right {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  justify-content: space-between;
  min-width: 220px;
  text-align: right;
}
.status-tag {
  display: inline-block;
  padding: 6px 12px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  color: #fff;
  margin-bottom: 6px;
}
.infos {
  font-size: 13px;
  color: #c9ced4;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 3px;
}
.acoes {
  display: flex;
  gap: 8px;
  margin-top: 8px;
}
.btn {
  border: none;
  border-radius: 8px;
  padding: 8px 10px;
  cursor: pointer;
  font-size: 15px;
  color: #fff;
  transition: 0.2s;
}
.btn.ver { background: #3a82ff; }
.btn.editar { background: #43d17c; }
.btn.excluir { background: #e05c5c; }
.btn:hover { opacity: 0.85; }

/* ===== FOOTER / PAGINATION ===== */
.os-footer {
  margin-top: 30px;
}
.pager {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 10px;
}
.pager .pg {
  background: transparent;
  border: 1px solid var(--div);
  color: var(--txt);
  padding: 6px 12px;
  border-radius: 6px;
  text-decoration: none;
  transition: 0.2s;
}
.pager .pg:hover { background: var(--hover); }
.pager .pg.active {
  background: #4db2ff54;
  color: #001522;
  font-weight: 600;
}
.pager select {
  background: var(--alt);
  border: 1px solid var(--div);
  color: var(--txt);
  padding: 6px 10px;
  border-radius: 6px;
}

/* ===== VAZIO ===== */
.vazio {
  text-align: center;
  padding: 60px;
  color: #9fa5b2;
  font-size: 16px;
}
/* --- Modais genéricos (view/edit) --- */
.modal { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,.5); z-index: 50; }
.modal.hidden { display: none; }
.modal-body { width: min(920px, 96vw); background: var(--card); border:1px solid var(--div); border-radius: 12px; padding: 20px; box-shadow: var(--shadow); }
.modal-body h3 { margin: 0 0 12px; font-size: 18px; font-weight: 600; }
.modal-body label { font-size: 12px; color: #bfc4ca; display: block; margin-top: 10px; }
.modal-body input, .modal-body select, .modal-body textarea {
  width: 100%; background: var(--alt); color: var(--txt); border:1px solid var(--div); border-radius: 8px; padding: 10px; margin-top: 6px;
}
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }
.btn-ghost { background: transparent; border:1px solid var(--div); color: var(--txt); border-radius: 8px; padding: 10px 14px; cursor: pointer; }
#btnSalvarEdit { background: var(--acc); color:#001522; border:none; border-radius:8px; padding:10px 14px; cursor:pointer; }
/* === MODAL DE PAGAMENTO (VERSÃO APRIMORADA) === */
.modal-pagamento {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.7);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 5000;
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.25s ease;
}

.modal-pagamento.show {
  opacity: 1;
  pointer-events: all;
}

.modal-pagamento-content {
  background: #232832;
  border: 1px solid #2e343d;
  border-radius: 16px;
  padding: 30px 40px;
  width: 420px;
  max-width: 90%;
  color: #e0e0e0;
  font-family: "Poppins", sans-serif;
  box-shadow: 0 0 35px rgba(0, 0, 0, 0.5);
  text-align: center;
  animation: modalPop 0.25s ease;
}

@keyframes modalPop {
  from {
    transform: scale(0.95);
    opacity: 0.6;
  }
  to {
    transform: scale(1);
    opacity: 1;
  }
}

.modal-pagamento-content h2 {
  font-size: 1.4rem;
  color: #4db3ff;
  margin-bottom: 8px;
}

.modal-pagamento-content .desc {
  color: #cfcfcf;
  font-size: 0.9rem;
  margin-bottom: 16px;
}

.styled-select {
  background: #1f2329;
  color: #fff;
  border: 1px solid #2e343d;
  padding: 10px 12px;
  border-radius: 8px;
  width: 100%;
  font-size: 0.95rem;
}

.valor-box {
  background: #1b1f25;
  border: 1px solid #2e343d;
  border-radius: 12px;
  padding: 18px;
  margin-top: 18px;
  transition: all 0.25s ease;
}

.valor-box.hidden {
  display: none;
}

.valor-resumo {
  display: flex;
  justify-content: space-around;
  margin-top: 10px;
  color: #bbb;
  font-size: 0.9rem;
}

.valor-acoes {
  display: flex;
  justify-content: center;
  gap: 12px;
  margin-top: 15px;
}

.edit-box.hidden {
  display: none;
}

.edit-box input {
  background: #1b1f25;
  border: 1px solid #2e343d;
  color: #e0e0e0;
  padding: 10px;
  border-radius: 6px;
  width: 100%;
  margin-bottom: 8px;
  text-align: center;
}

.confirm-btn,
.cancel-btn,
.edit-btn {
  padding: 9px 16px;
  border-radius: 8px;
  border: none;
  cursor: pointer;
  transition: 0.2s;
  font-weight: 500;
  font-size: 0.95rem;
}

.confirm-btn {
  background: #4db3ff;
  color: #fff;
}
.confirm-btn:hover {
  background: #64c3ff;
}

.cancel-btn {
  background: #3a3f47;
  color: #ddd;
}
.cancel-btn:hover {
  background: #4a5059;
}

.edit-btn {
  background: #a45bff;
  color: #fff;
}
.edit-btn:hover {
  background: #b673ff;
}

.modal-buttons {
  margin-top: 25px;
  display: flex;
  justify-content: center;
}

.flash-success {
  animation: flashGreen 0.7s ease;
}

@keyframes flashGreen {
  0% { background-color: rgba(67,209,124,0.2); }
  100% { background-color: transparent; }
}
.flash-success { animation: flashSuccess .7s ease; }
.flash-error    { animation: flashError .7s ease; }
@keyframes flashSuccess { from { box-shadow: 0 0 0 0 rgba(67,209,124,.6); } to { box-shadow: 0 0 0 10px rgba(67,209,124,0); } }
@keyframes flashError   { from { box-shadow: 0 0 0 0 rgba(224,92,92,.6); } to { box-shadow: 0 0 0 10px rgba(224,92,92,0); } }

.modal-pagamento { position: fixed; inset:0; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,.55); opacity:0; pointer-events:none; transition:.25s; }
.modal-pagamento.show { opacity:1; pointer-events:auto; }
.modal-pagamento-content { background:#232832; padding:20px; border:1px solid #2e343d; border-radius:14px; width:min(520px, 92vw); }
.styled-select, .valor-box input { width:100%; padding:10px; background:#1f2329; color:#e0e0e0; border:1px solid #2e343d; border-radius:10px; }
.valor-resumo { display:flex; gap:10px; flex-wrap:wrap; margin:8px 0; opacity:.9; }
.confirm-btn, .edit-btn, .cancel-btn { padding:10px 14px; border-radius:10px; border:1px solid #2e343d; background:#2b3038; color:#e0e0e0; cursor:pointer; }
.confirm-btn:hover, .edit-btn:hover, .cancel-btn:hover { filter:brightness(1.08); }
.inline-input { width:100%; padding:6px 8px; background:#1f2329; color:#e0e0e0; border:1px solid #2e343d; border-radius:10px; }
/* ======= Switch estilizado ======= */
.switch {
  position: relative;
  display: inline-block;
  width: 46px;
  height: 26px;
  vertical-align: middle;
}
.switch input {
  opacity: 0;
  width: 0;
  height: 0;
}
.slider {
  position: absolute;
  cursor: pointer;
  inset: 0;
  background-color: #555;
  border-radius: 26px;
  transition: .3s;
}
.slider:before {
  position: absolute;
  content: "";
  height: 18px;
  width: 18px;
  left: 4px;
  bottom: 4px;
  background-color: white;
  border-radius: 50%;
  transition: .3s;
}
input:checked + .slider {
  background-color: #43d17c;
}
input:checked + .slider:before {
  transform: translateX(20px);
}
.grid-3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.grid-3 input,.grid-3 select{width:100%}
.chips{display:flex;flex-wrap:wrap;gap:.6rem;margin-top:.4rem}
.chips label{background:#232832;border:1px solid #2e343d;padding:.35rem .6rem;border-radius:999px;cursor:pointer}
.modal .modal-body{background:#232832;border:1px solid #2e343d;color:#e8edf2;border-radius:12px;padding:16px}
/* fechar por botão “Cancelar” (ghost) coeso */
.btn-ghost, .btn.ghost{
  border: 1px dashed rgba(255,255,255,.16) !important;
  background: transparent !important;
  color: var(--text) !important;
}
.btn-ghost:hover, .btn.ghost:hover{
  border-style: solid !important;
  background: rgba(255,255,255,.03) !important;
}
.btn.primary{
  background: linear-gradient(180deg, #2c7db8 0%, #1e547a 100%);
  border-color: rgba(255,255,255,.14);
  color: #fff;
  box-shadow: 0 6px 24px rgba(77,179,255,.18);
}
.btn.primary:hover{
  box-shadow: 0 10px 28px rgba(77,179,255,.25);
}
/* === LIGHT THEME === */
html[data-theme="light"]{
  --bg: #f3f5f9;
  --card: #f8f9fc;
  --alt: #eef2f7;
  --div: rgba(15,23,42,.12);
  --txt: #0f172a;
  --hover: #e7ebf3;
  --acc: #2b68ff;
  --shadow: 0 10px 28px rgba(2,6,23,.10);
}
html[data-theme="light"] body{ background: var(--bg); color: var(--txt); }
html[data-theme="light"] .os-card{ background: var(--card); border-color: var(--div); box-shadow: var(--shadow); }
html[data-theme="light"] .os-card:hover{ background: var(--hover); }
html[data-theme="light"] .os-header input{
  background: var(--alt); border:1px solid var(--div); color: var(--txt);
}
html[data-theme="light"] .pager .pg{ border-color: var(--div); color: var(--txt); }
html[data-theme="light"] .pager .pg:hover{ background: var(--hover); }
html[data-theme="light"] .modal-body{
  background: var(--card); border:1px solid var(--div); color: var(--txt);
}
html[data-theme="light"] .modal-body input,
html[data-theme="light"] .modal-body select,
html[data-theme="light"] .modal-body textarea{
  background: var(--alt); border:1px solid var(--div); color: var(--txt);
}
/* ========= PATCH: Legibilidade no tema CLARO (OS) ========= */
html[data-theme="light"] .os-left h2{
  color:#0f172a;                  /* título do cliente mais forte */
  font-weight:600;
}
html[data-theme="light"] .os-left p{
  color:#475569;                  /* secundário (modelo/serviço) */
}

/* Infos do lado direito (Data/Hora/Pago) mais escuras e com rótulo forte */
html[data-theme="light"] .os-right .infos{
  color:#334155;
}
html[data-theme="light"] .os-right .infos strong{
  color:#0f172a;
  font-weight:600;
}

/* ID azul com mais contraste */
html[data-theme="light"] .os-id{ color:#2b68ff; }

/* Cartão e bordas um pouco mais definidos */
html[data-theme="light"] .os-card{
  border-color: rgba(15,23,42,.16);
  box-shadow: 0 10px 28px rgba(2,6,23,.10);
}
html[data-theme="light"] .os-card:hover{
  background:#e9eef6;             /* hover um pouco mais visível */
}

/* Badge de status com leve contorno para ler melhor em cores claras (amarelo/laranja) */
.status-tag{
  text-shadow: 0 1px 0 rgba(0,0,0,.15);
}

/* Botão “ghost” herdava var(--text), que não existe aqui; usa --txt */
.btn-ghost, .btn.ghost{
  color: var(--txt) !important;
  border-color: rgba(15,23,42,.20) !important;
}

/* Paginação mais legível no claro */
html[data-theme="light"] .pager .pg{
  color:#0f172a;
  border-color: rgba(15,23,42,.16);
}
html[data-theme="light"] .pager .pg.active{
  background:#2b67ff62;
  color:#fff;
}

/* Inputs do modal de filtros um tico mais escuros para contraste */
html[data-theme="light"] .modal-body input,
html[data-theme="light"] .modal-body select,
html[data-theme="light"] .modal-body textarea{
  background:#eef2f7;
  border-color: rgba(15,23,42,.16);
  color:#0f172a;
}

/* Chips de status no claro */
html[data-theme="light"] .chips label{
  background:#eef2f7;
  border-color: rgba(15,23,42,.16);
  color:#0f172a;
}
/* ============================
   OS — CONTRASTE DOS MODAIS
   (Filtros + Detalhes)
   ============================ */

/* Base do modal */
.os-page .modal .modal-body{
  border-radius: 14px;
}

/* --- LIGHT ---------------------------------------------------*/
html[data-theme="light"] .modal .modal-body{
  background:#ffffff;
  border:1px solid #d9e0ea;
  box-shadow: 0 18px 40px rgba(15,23,42,.14);
  color:#0f172a;
}
html[data-theme="light"] .modal .modal-body h3{ color:#0f172a; }

html[data-theme="light"] .modal .modal-body label{
  color:#334155;         /* labels mais fortes */
  font-weight:600;
}

html[data-theme="light"] .modal .modal-body input,
html[data-theme="light"] .modal .modal-body select,
html[data-theme="light"] .modal .modal-body textarea{
  background:#ffffff;
  border:1px solid #cbd5e1;
  color:#0f172a;
}
html[data-theme="light"] .modal .modal-body input::placeholder,
html[data-theme="light"] .modal .modal-body textarea::placeholder{ color:#64748b; }

html[data-theme="light"] .modal .modal-body :is(input,select,textarea):focus{
  outline:0;
  border-color:#2b68ff;
  box-shadow:0 0 0 3px rgba(43,104,255,.18);
}

/* “chips” de status no modal de filtros */
html[data-theme="light"] .chips label{
  background:#f1f5fb;
  border:1px solid #d7dde6;
  color:#0f172a;
}
html[data-theme="light"] .chips input{
  appearance:none; width:18px; height:18px; margin-right:8px;
  border:2px solid #94a3b8; border-radius:6px; vertical-align:middle;
}
html[data-theme="light"] .chips input:checked{
  background:#2b68ff; border-color:#2b68ff;
  box-shadow:0 0 0 3px rgba(43,104,255,.18);
}

/* Campos de visualização (divs “editable”) no modal de detalhes */
html[data-theme="light"] #modalView .editable{ color:#0f172a; }
html[data-theme="light"] #modalView .editable-select{
  background:#fff; border:1px solid #cbd5e1; color:#0f172a;
}

/* --- DARK ----------------------------------------------------*/
html[data-theme="dark"] .modal .modal-body{
  background:#1b1f25;
  border:1px solid #2e343d;
  box-shadow:0 18px 40px rgba(0,0,0,.55);
  color:#e8edf2;
}
html[data-theme="dark"] .modal .modal-body label{ color:#cfd6e4; }

html[data-theme="dark"] .modal .modal-body input,
html[data-theme="dark"] .modal .modal-body select,
html[data-theme="dark"] .modal .modal-body textarea{
  background:#151921;
  border:1px solid #3b4556;
  color:#e8edf2;
}
html[data-theme="dark"] .modal .modal-body :is(input,select,textarea)::placeholder{ color:#aab2bf; }
html[data-theme="dark"] .modal .modal-body :is(input,select,textarea):focus{
  outline:0;
  border-color:#4db3ff;
  box-shadow:0 0 0 3px rgba(77,179,255,.22);
}

/* Chips no dark */
html[data-theme="dark"] .chips label{
  background:#232832; border:1px solid #2e343d; color:#e8edf2;
}
html[data-theme="dark"] .chips input{
  appearance:none; width:18px; height:18px; margin-right:8px;
  border:2px solid #8a94a6; border-radius:6px; vertical-align:middle;
}
html[data-theme="dark"] .chips input:checked{
  background:#4db3ff; border-color:#4db3ff;
  box-shadow:0 0 0 3px rgba(77,179,255,.22);
}

/* Selects específicos do modal de detalhes */
html[data-theme="dark"] #modalView .editable-select{
  background:#151921; border:1px solid #3b4556; color:#e8edf2;
}
/* Header simples do modal VIEW */
#modalViewServico .os-header-simples{
  padding-bottom: 8px;
  margin-bottom: 10px;
  border-bottom: 1px solid rgba(0,0,0,0.08);
}

html[data-theme="dark"] #modalViewServico .os-header-simples,
body.dark #modalViewServico .os-header-simples,
.dark #modalViewServico .os-header-simples{
  border-bottom: 1px solid rgba(255,255,255,0.08);
}

/* reforça o número */
#modalViewServico .os-header-simples .os-numero{
  font-size: 18px;
  font-weight: 700;
  letter-spacing: .5px;
  display: inline-block;
}
/* ================================
   MODAL VIEW - SCROLL MOBILE FIX
   ================================ */

#modalViewServico.modal{
  position: fixed;
  inset: 0;
  z-index: 9998; /* garanta acima do resto */
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 10px;
}

/* O conteúdo do modal */
#modalViewServico .modal-content{
  width: min(980px, 96vw);
  max-height: 92vh;
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  border-radius: 12px;
}

/* Mobile: rolagem garantida e layout sem scale */
@media (max-width: 768px){
  #modalViewServico.modal{
    align-items: flex-start;
    padding: 10px 8px 20px;
  }

  #modalViewServico .modal-content{
    width: 100%;
    max-height: 92vh;
    overflow-y: auto;
    overflow-x: hidden;
    transform: none !important;
    margin: 0 !important;
  }

  /* Se seu form tiver algum overflow travando */
  #modalViewServico #formViewServico{
    overflow: visible;
  }
}
/* ========= MODAIS ========= */
.modal{
  position: fixed;
  inset: 0;
  display: flex;                /* importante */
  align-items: center;
  justify-content: center;
  background: rgba(0,0,0,.55);
  z-index: 9990;
}

/* seu conteúdo interno */
.modal .modal-content,
.modal .modal-body{
  max-height: 92vh;
  overflow: auto;
}

/* ✅ regra que provavelmente sumiu */
.modal.hidden{
  display: none !important;
}
/* QUICK SEARCH - CORREÇÃO VISUAL */
.quick-search-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: var(--card);      /* Fundo do container */
    border: 1px solid var(--div); /* Borda do container */
    border-radius: 50px;          /* Arredondamento total */
    padding: 0 15px;              /* Espaçamento interno lateral */
    height: 38px;                 /* Altura fixa para alinhar com os botões */
    margin-left: 10px;
    transition: all 0.2s ease;
    min-width: 260px;             /* Largura mínima para não ficar espremido */
    position: relative;
}

/* Efeito de foco no container inteiro */
.quick-search-box:focus-within {
    border-color: var(--acc);
    box-shadow: 0 0 0 2px rgba(77, 179, 255, 0.2);
}

/* O Input em si - removendo toda a formatação padrão */
.quick-search-box input#qSearchInput {
    flex: 1;                      /* Ocupa todo o espaço disponível */
    border: none !important;      /* Remove borda interna */
    background: transparent !important; /* Remove fundo branco */
    box-shadow: none !important;  /* Remove sombras globais */
    outline: none !important;     /* Remove contorno de foco */
    padding: 0 5px !important;    /* Ajuste fino */
    margin: 0 !important;
    font-size: 13px !important;
    color: var(--txt) !important; /* Herda a cor do texto do tema */
    height: 100%;
}

/* Ícone de Lupa */
.quick-search-box button#btnQSearchAction {
    background: transparent !important;
    border: none !important;
    color: var(--acc) !important; /* Cor de destaque */
    cursor: pointer;
    padding: 0;
    margin: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    width: 30px;
    height: 100%;
    transition: transform 0.2s;
}

.quick-search-box button#btnQSearchAction:hover {
    transform: scale(1.1);
}

/* Ajuste Mobile */
@media (max-width: 768px) {
    .quick-search-box {
        width: 100%;
        margin-left: 0;
        margin-top: 10px;
        order: 99; /* Joga para baixo ou ajuste conforme seu layout */
        
    }
    .os-header .header-actions{
      position: absolute;
      margin-top: 10%;
    }
}
html[data-theme="light"] .os-card{
  border: 2px solid #38bdf8 !important;
  box-shadow: 0 0 30px rgba(56, 189, 248, 0.3) !important;
}
html[data-theme="dark"] .os-card{
  border: 2px solid #38bdf8 !important;
  box-shadow: 0 0 30px rgba(56, 189, 248, 0.3) !important;
}
</style>