<?php
// includes/atualizar_paineis_status.php
declare(strict_types=1);

// 1. Inicia buffer de saída imediatamente
ob_start();

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/mysqli.php';

mysqli_report(MYSQLI_REPORT_OFF); 

$conn->set_charset('utf8mb4');
date_default_timezone_set('America/Sao_Paulo');
$conn->query("SET time_zone = '-03:00'");

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Limpa qualquer saída anterior
ob_clean(); 
header('Content-Type: application/json; charset=utf-8');

/* =========================
   Helpers
   ========================= */
function table_has_col_local(mysqli $conn, string $table, string $col): bool {
    $sql = "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param('ss', $table, $col);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        return $exists;
    }
    return false;
}

try {
    $tenant_id = require_tenant();
    $shop_id   = current_shop_id();
    $onlyToday = false;

    // 2. Verifica preferência "Apenas Hoje"
    if ($shop_id) {
        try {
            $checkTable = $conn->query("SHOW TABLES LIKE 'shop_ui_prefs'");
            if ($checkTable && $checkTable->num_rows > 0) {
                $stmtPref = $conn->prepare("SELECT sidebar_only_today FROM shop_ui_prefs WHERE tenant_id = ? AND shop_id = ? LIMIT 1");
                if ($stmtPref) {
                    $stmtPref->bind_param('ii', $tenant_id, $shop_id);
                    $stmtPref->execute();
                    $stmtPref->bind_result($onlyTodayFlag);
                    if ($stmtPref->fetch()) {
                        $onlyToday = ((int)$onlyTodayFlag === 1);
                    }
                    $stmtPref->close();
                }
            }
        } catch (Exception $ignore) {}
    }

    // 3. Datas de hoje
    $hoje = date('Y-m-d');
    $inicioHoje = $hoje . ' 00:00:00';
    $fimHoje    = date('Y-m-d', strtotime($hoje . ' +1 day')) . ' 00:00:00';

    // 4. Verifica colunas financeiras e de Status de Pagamento
    $hasPix = table_has_col_local($conn, 'ordens_servico', 'valor_dinheiro_pix');
    $hasCar = table_has_col_local($conn, 'ordens_servico', 'valor_cartao');
    $hasTot = table_has_col_local($conn, 'ordens_servico', 'valor_total');
    
    // ✅ NOVAS CHECAGENS PARA O FLUXO DE PAGAMENTO
    $hasPago   = table_has_col_local($conn, 'ordens_servico', 'pago');
    $hasMetodo = table_has_col_local($conn, 'ordens_servico', 'metodo_pagamento');
    
    // Monta selects dinâmicos
    $colPix    = $hasPix ? 'valor_dinheiro_pix' : '0 as valor_dinheiro_pix';
    $colCar    = $hasCar ? 'valor_cartao' : '0 as valor_cartao';
    $colTot    = $hasTot ? 'valor_total' : '0 as valor_total';
    
    // ✅ Selects para o fluxo
    $colPago   = $hasPago ? 'pago' : '0 as pago';
    $colMetodo = $hasMetodo ? 'metodo_pagamento' : "'' as metodo_pagamento";

    // 5. Função de renderização
    function render_lista_status_completa(
        mysqli $conn, 
        int $tenant_id, 
        ?int $shop_id, 
        string $status_filtro,
        bool $onlyToday,
        string $inicioHoje,
        string $fimHoje,
        string $colPix,
        string $colCar,
        string $colTot,
        string $colPago,   // ✅ Novo param
        string $colMetodo  // ✅ Novo param
    ) {
        $where = "tenant_id = ? AND status = ?";
        $types = "is";
        $params = [$tenant_id, $status_filtro];

        if ($shop_id) {
            $where .= " AND shop_id = ?";
            $types .= "i";
            $params[] = $shop_id;
        }

        if ($onlyToday) {
            $where .= " AND data_entrada >= ? AND data_entrada < ?";
            $types .= "ss";
            $params[] = $inicioHoje;
            $params[] = $fimHoje;
        }

        $hasGarantiaCol = table_has_col_local($conn, 'ordens_servico', 'garantia_path');
        $garantiaSelect = $hasGarantiaCol ? ", COALESCE(garantia_path, '') as garantia_path" : ", '' as garantia_path";

        // ✅ Adicionado $colPago e $colMetodo na query
        $sql = "
            SELECT 
                id, nome, modelo, servico, status, data_entrada,
                $colPix, $colCar, $colTot,
                $colPago, $colMetodo
                $garantiaSelect
            FROM ordens_servico 
            WHERE $where
            ORDER BY id ASC
            LIMIT 50
        ";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return '<div class="painel-vazio">Erro SQL: ' . htmlspecialchars($conn->error) . '</div>';
        }

        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();

        $opcoesStatus = [
            'pendente'            => 'Pendente',
            'em_andamento'        => 'Em andamento',
            'orcamento'           => 'Orçamento',
            'aguardando_retirada' => 'Aguardando retirada',
            'concluido'           => 'Concluído',
            'cancelado'           => 'Cancelado'
        ];

        ob_start();

        if ($res && $res->num_rows > 0) {
            echo '<ul class="lista-painel-rich">';
            while ($row = $res->fetch_assoc()) {
                $id = (int)$row['id'];
                $nome = htmlspecialchars($row['nome'] ?? '', ENT_QUOTES);
                $modelo = htmlspecialchars($row['modelo'] ?? '', ENT_QUOTES);
                $servico = htmlspecialchars($row['servico'] ?? '', ENT_QUOTES);
                $statusAtual = $row['status'];
                $data = date('d/m', strtotime($row['data_entrada']));
                
                $valDin = (float)($row['valor_dinheiro_pix'] ?? 0);
                $valCar = (float)($row['valor_cartao'] ?? 0);

                // ✅ LÓGICA NOVA: Verifica se já está pago
                $jaPago = ((int)($row['pago'] ?? 0) === 1 || !empty($row['metodo_pagamento'])) ? '1' : '0';

                // Select HTML
                $selectHtml = '<select class="status-select painel-select" data-id="'.$id.'" data-status-atual="'.$statusAtual.'">';
                foreach ($opcoesStatus as $key => $label) {
                    $selected = ($statusAtual === $key) ? 'selected' : '';
                    $selectHtml .= "<option value=\"{$key}\" {$selected}>{$label}</option>";
                }
                $selectHtml .= '</select>';

                // Botões
                $btnsHtml = '<div class="painel-btns">';
                $btnsHtml .= '
                    <button type="button" class="btn-icon-painel os-print-btn" title="Imprimir OS" 
                        data-id="'.$id.'"> <i class="fa fa-print"></i>
                    </button>';

                if ($statusAtual === 'concluido') {
                    $btnsHtml .= '
                        <button type="button" class="btn-icon-painel os-garantia-btn" title="Imprimir Garantia">
                            <i class="fa fa-shield-halved"></i>
                        </button>';
                }
                $btnsHtml .= '</div>';

                // ✅ ADICIONADO data-pago='{$jaPago}' NA LI
                echo "
                <li class='item-painel-rich' 
                    data-id='{$id}'
                    data-pago='{$jaPago}'
                    data-valor_dinheiro_pix='{$valDin}'
                    data-valor_cartao='{$valCar}'
                    data-garantia-url='includes/gerar_pdf_garantia.php?id={$id}&print=1'>
                    
                    <div class='rich-topo'>
                        <span class='rich-id' onclick='window.location=\"os.php?id={$id}\"'>#{$id}</span>
                        <span class='rich-data'>{$data}</span>
                    </div>
                    <div class='rich-main' onclick='window.location=\"os.php?id={$id}\"'>
                        <div class='rich-nome'>{$nome}</div>
                        <div class='rich-modelo'>{$modelo}</div>
                        <div class='rich-servico'>{$servico}</div>
                    </div>
                    <div class='rich-footer'>
                        {$selectHtml}
                        {$btnsHtml}
                    </div>
                </li>";
            }
            echo '</ul>';
        } else {
            echo '<div class="painel-vazio">Nenhuma OS neste status.</div>';
        }
        $stmt->close();
        
        return ob_get_clean();
    }

    // 6. Gera os 3 painéis (Passando os novos parâmetros de coluna)
    $htmlAndamento = render_lista_status_completa(
        $conn, $tenant_id, $shop_id, 'em_andamento', 
        $onlyToday, $inicioHoje, $fimHoje, $colPix, $colCar, $colTot, $colPago, $colMetodo
    );

    $htmlRetirada = render_lista_status_completa(
        $conn, $tenant_id, $shop_id, 'aguardando_retirada', 
        $onlyToday, $inicioHoje, $fimHoje, $colPix, $colCar, $colTot, $colPago, $colMetodo
    );

    $htmlConcluidos = render_lista_status_completa(
        $conn, $tenant_id, $shop_id, 'concluido', 
        $onlyToday, $inicioHoje, $fimHoje, $colPix, $colCar, $colTot, $colPago, $colMetodo
    );

    // Sucesso!
    echo json_encode([
        'ok' => true,
        'html_andamento'  => $htmlAndamento,
        'html_retirada'   => $htmlRetirada,
        'html_concluidos' => $htmlConcluidos
    ]);

} catch (Throwable $e) {
    ob_clean(); 
    echo json_encode([
        'ok' => false, 
        'msg' => 'Erro interno ao carregar painéis.',
        'debug' => $e->getMessage()
    ]);
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
    ob_end_flush();
}