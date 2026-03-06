<?php
// includes/atualizar_lateral.php
declare(strict_types=1);

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/mysqli.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');
// Define timezone para garantir alinhamento com index.php
date_default_timezone_set('America/Sao_Paulo');
$conn->query("SET time_zone = '-03:00'");

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

/* =========================
   Helpers
   ========================= */
function table_has_col(mysqli $conn, string $table, string $col): bool {
    static $cache = [];
    $k = $table . '|' . $col;
    if (isset($cache[$k])) return $cache[$k];

    $q = $conn->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1");
    $q->bind_param('ss', $table, $col);
    $q->execute();
    $q->store_result();
    $ok = $q->num_rows > 0;
    $q->close();

    return $cache[$k] = $ok;
}

function first_existing_col(mysqli $conn, string $table, array $cands): ?string {
    foreach ($cands as $c) {
        if (table_has_col($conn, $table, $c)) return $c;
    }
    return null;
}

function stmt_bind(mysqli_stmt $stmt, string $types, array $params): void {
    if ($params) $stmt->bind_param($types, ...$params);
}

try {
    $tenant_id = require_tenant();
    $shop_id   = current_shop_id();
    
    // Auth check simplificado
    $user_id = (int)($_SESSION['user_id'] ?? 0);
    if ($user_id <= 0) {
        throw new Exception('Não autenticado.');
    }

    /* =========================
       1. Filtros Básicos (Tenant/Shop)
       ========================= */
    $whereBase  = "tenant_id = ?";
    $typesBase  = 'i';
    $paramsBase = [$tenant_id];

    if (!empty($shop_id)) {
        $whereBase    .= " AND shop_id = ?";
        $typesBase    .= 'i';
        $paramsBase[] = $shop_id;
    }

    /* =========================
       2. Datas (Forçando HOJE, igual ao index.php)
       ========================= */
    $hoje = date('Y-m-d');
    $inicioHoje = $hoje . ' 00:00:00';
    $fimHoje    = date('Y-m-d', strtotime($hoje . ' +1 day')) . ' 00:00:00';

    /* =========================
       3. Contador Lateral
       ========================= */
    $sqlCnt = "
      SELECT COUNT(*) AS total
      FROM ordens_servico
      WHERE $whereBase
        AND data_entrada >= ? AND data_entrada < ?
        AND status NOT IN ('cancelado', 'concluido', 'em_andamento', 'aguardando_retirada')
    ";

    // Adiciona params de data ao base
    $typesCnt  = $typesBase . 'ss';
    $paramsCnt = array_merge($paramsBase, [$inicioHoje, $fimHoje]);

    $stmtCnt = $conn->prepare($sqlCnt);
    stmt_bind($stmtCnt, $typesCnt, $paramsCnt);
    $stmtCnt->execute();
    $rowCnt = $stmtCnt->get_result()->fetch_assoc() ?: [];
    $stmtCnt->close();

    $qtdHoje = (int)($rowCnt['total'] ?? 0);

    /* =========================
       4. Lista Lateral
       ========================= */
    // Verifica coluna de garantia para evitar erro
    $garantiaCol = first_existing_col($conn, 'ordens_servico', [
        'garantia_path', 'garantia_pdf_path', 'garantia_html_path', 'termo_garantia_path', 'garantia_url'
    ]);
    $selectGarantia = $garantiaCol ? "COALESCE($garantiaCol,'') AS garantia_path," : "'' AS garantia_path,";

    // ✅ ADICIONADO: Seleção explícita de 'pago' e 'metodo_pagamento' para a lógica do modal
    $sqlLista = "
      SELECT
        id, nome, modelo, servico, status,
        metodo_pagamento,
        pago,
        valor_dinheiro_pix,
        valor_cartao,
        valor_total,
        {$selectGarantia}
        data_entrada,
        atualizado_em
      FROM ordens_servico
      WHERE $whereBase
        AND data_entrada >= ? AND data_entrada < ?
        AND status NOT IN ('cancelado', 'concluido', 'em_andamento', 'aguardando_retirada')
      ORDER BY
        id ASC
    ";

    $typesLista  = $typesBase . 'ss';
    $paramsLista = array_merge($paramsBase, [$inicioHoje, $fimHoje]);

    $stmt = $conn->prepare($sqlLista);
    stmt_bind($stmt, $typesLista, $paramsLista);
    $stmt->execute();
    $result = $stmt->get_result();

    // Captura HTML
    ob_start();

    if ($result && $result->num_rows > 0) {
        echo '<div class="servicos-header-list">';
        echo '  <span class="col-id">OS</span>';
        echo '  <span class="col-nome">Nome</span>';
        echo '  <span class="col-modelo">Modelo</span>';
        echo '  <span class="col-servico">Serviço</span>';
        echo '  <span class="col-status">Status</span>';
        echo '</div>';

        echo '<ul class="lista-servicos">';

        $statuses = [
            'pendente'            => 'Pendente',
            'em_andamento'        => 'Em andamento',
            'concluido'           => 'Concluído',
            'cancelado'           => 'Cancelado',
            'orcamento'           => 'Orçamento',
            'aguardando_retirada' => 'Aguardando retirada'
        ];

while ($row = $result->fetch_assoc()) {
            $valDin = (float)($row['valor_dinheiro_pix'] ?? 0);
            $valCar = (float)($row['valor_cartao'] ?? 0);
            
            // Verifica se já está pago
            $jaPago = ((int)($row['pago'] ?? 0) === 1 || !empty($row['metodo_pagamento'])) ? '1' : '0';
            
            // Lógica de status e classes
            $statusAtual = $row['status'] ?? 'pendente';
            switch ($statusAtual) {
                case 'pendente':            $classeStatus = 'status-pendente';  break;
                case 'em_andamento':        $classeStatus = 'status-andamento'; break;
                case 'concluido':           $classeStatus = 'status-concluido'; break;
                case 'cancelado':           $classeStatus = 'status-cancelado'; break;
                case 'orcamento':           $classeStatus = 'status-orcamento'; break;
                case 'aguardando_retirada': $classeStatus = 'status-retirada';  break;
                default:                    $classeStatus = 'status-desconhecido';
            }

            // --- ESTILO PARA TRÊS PONTINHOS (...) ---
            // white-space: nowrap -> proíbe quebra de linha
            // overflow: hidden -> corta o texto que sobrar
            // text-overflow: ellipsis -> adiciona o "..."
            // max-width: 100% -> garante que respeite o tamanho da coluna pai (importante)
            // display: inline-block (ou block) -> necessário para o text-overflow funcionar em alguns navegadores
            $styleTruncate = 'style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block; max-width: 100%;"';

            // Removemos o styleLi forçado para voltar ao layout padrão mais compacto
            echo '<li class="' . $classeStatus . '"
                    data-id="' . (int)$row['id'] . '" 
                    data-pago="' . $jaPago . '"
                    data-valor_dinheiro_pix="' . htmlspecialchars((string)$valDin, ENT_QUOTES, 'UTF-8') . '" 
                    data-valor_cartao="' . htmlspecialchars((string)$valCar, ENT_QUOTES, 'UTF-8') . '"
                    data-garantia-url="">';

            echo '  <span class="os-id">' . (int)$row['id'] . '</span>';
            
            // Aplica o styleTruncate e adiciona TITLE para ver o texto completo no mouseover
            $nome = htmlspecialchars($row['nome'] ?? '', ENT_QUOTES, 'UTF-8');
            echo '  <span class="os-nome" ' . $styleTruncate . ' title="' . $nome . '">' . $nome . '</span>';
            
            $modelo = htmlspecialchars($row['modelo'] ?? '', ENT_QUOTES, 'UTF-8');
            echo '  <span class="os-modelo" ' . $styleTruncate . ' title="' . $modelo . '">' . $modelo . '</span>';
            
            $servico = htmlspecialchars($row['servico'] ?? '', ENT_QUOTES, 'UTF-8');
            echo '  <span class="os-servico" ' . $styleTruncate . ' title="' . $servico . '">' . $servico . '</span>';

            // Select de Status
            echo '  <select class="status-select" 
                            data-id="' . (int)$row['id'] . '" 
                            data-status-atual="' . htmlspecialchars((string)$statusAtual, ENT_QUOTES, 'UTF-8') . '">';
            foreach ($statuses as $key => $label) {
                $selected = ($statusAtual === $key) ? 'selected' : '';
                echo "<option value=\"{$key}\" {$selected}>{$label}</option>";
            }
            echo '  </select>';

            // Ações
            echo '  <span class="os-acoes">';
            echo '    <button type="button" class="os-print-btn" title="Imprimir OS">';
            echo '      <i class="fa fa-print"></i>';
            echo '    </button>';
            echo '  </span>';

            echo '</li>';
        }
        echo '</ul>';
    } else {
        echo '<p>Nenhum serviço listado.</p>';
    }

    $stmt->close();
    $html = ob_get_clean();

    echo json_encode([
        'ok'       => true,
        'contador' => $qtdHoje,
        'html'     => $html,
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    ob_end_clean(); // Limpa buffer se der erro
    http_response_code(500);
    echo json_encode([
        'ok'  => false,
        'msg' => 'Erro ao carregar serviços.',
        'err' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}