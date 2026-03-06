<?php
// config.php — página de configurações (Layout com Abas Laterais)
declare(strict_types=1);

/* ===== Segurança/contexto ANTES de qualquer saída ===== */
require_once __DIR__ . '/includes/auth_guard.php';

if (function_exists('init_session')) {
    init_session();
} else {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
}

$role = $_SESSION['role'] ?? 'member';
if ($role !== 'admin') {
    http_response_code(403);
    exit('Acesso restrito ao administrador.');
}

$tenant_id = require_tenant();
$shop_id   = current_shop_id();

/* ===== DB ===== */
include_once __DIR__ . '/includes/mysqli.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

/* ===== Sessão ===== */
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$user_id = $_SESSION['user_id'] ?? 1;

/* ── Helpers de schema ── */
function table_has_col(mysqli $conn, string $table, string $col): bool {
    static $cache = [];
    $k = $table.'|'.$col;
    if (isset($cache[$k])) return $cache[$k];
    $q = $conn->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1");
    $q->bind_param('ss', $table, $col);
    $q->execute(); $q->store_result();
    $ok = $q->num_rows > 0;
    $q->close();
    return $cache[$k] = $ok;
}
function table_exists(mysqli $conn, string $table): bool {
    $q = $conn->prepare("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1");
    $q->bind_param('s', $table);
    $q->execute(); $q->store_result();
    $ok = $q->num_rows > 0;
    $q->close();
    return $ok;
}
function first_existing_col(mysqli $conn, string $table, array $cands): ?string {
    foreach ($cands as $c) { if (table_has_col($conn, $table, $c)) return $c; }
    return null;
}
function get_logo_src(mysqli $conn, ?int $tenant_id, ?int $shop_id): ?string {
    $colCands = ['logo_url','logo_path','logo','logo_file','avatar_url'];
    if ($tenant_id !== null && $shop_id !== null) {
        foreach (['shops','lojas'] as $tShop) {
            if (!table_exists($conn, $tShop)) continue;
            $col = first_existing_col($conn, $tShop, $colCands);
            if (!$col) continue;
            $sql = "SELECT NULLIF(TRIM(COALESCE($col,'')),'') FROM $tShop WHERE tenant_id=? AND id=? LIMIT 1";
            $q = $conn->prepare($sql);
            $q->bind_param('ii', $tenant_id, $shop_id);
            $q->execute(); $q->bind_result($val); $q->fetch(); $q->close();
            if (!empty($val)) return (string)$val;
        }
    }
    if ($tenant_id !== null) {
        foreach (['tenants','empresas'] as $tTen) {
            if (!table_exists($conn, $tTen)) continue;
            $col = first_existing_col($conn, $tTen, $colCands);
            if (!$col) continue;
            $sql = "SELECT NULLIF(TRIM(COALESCE($col,'')),'') FROM $tTen WHERE id=? LIMIT 1";
            $q = $conn->prepare($sql);
            $q->bind_param('i', $tenant_id);
            $q->execute(); $q->bind_result($val); $q->fetch(); $q->close();
            if (!empty($val)) return (string)$val;
        }
    }
    return null;
}

/* ===== Preferências de impressão ===== */
$itemsPerPageInitial = '1';
$printAddrInitial = ''; 
$printPhoneInitial = ''; 
$printTypeInitial = 'A4';
$printTypeWarrantyInitial = 'A4';

try {
    $hasPrintTable = $conn->query("SHOW TABLES LIKE 'shop_print_prefs'")->num_rows > 0;
    if ($hasPrintTable && $tenant_id && $shop_id) {
        
        // Verifica se a coluna print_type_warranty existe
        if (!table_has_col($conn, 'shop_print_prefs', 'print_type_warranty')) {
             // Se não existe, será A4 padrão, e o config_api irá criar depois.
             $stmt = $conn->prepare("SELECT print_type, 'A4', COALESCE(per_page, 1), COALESCE(per2_layout, 'H'), print_address, print_phone FROM shop_print_prefs WHERE tenant_id = ? AND shop_id = ? LIMIT 1");
        } else {
             $stmt = $conn->prepare("SELECT print_type, print_type_warranty, COALESCE(per_page, 1), COALESCE(per2_layout, 'H'), print_address, print_phone FROM shop_print_prefs WHERE tenant_id = ? AND shop_id = ? LIMIT 1");
        }
        
        $stmt->bind_param('ii', $tenant_id, $shop_id);
        $stmt->execute();
        
        // Adicionando print_type_warranty no bind_result
        $stmt->bind_result($dbPrintType, $dbPrintTypeWarranty, $pp, $l2, $dbAddr, $dbPhone);
        
        if ($stmt->fetch()) {
            if (!empty($dbPrintType)) {
                $printTypeInitial = $dbPrintType;
            }
            if (!empty($dbPrintTypeWarranty)) {
                $printTypeWarrantyInitial = $dbPrintTypeWarranty;
            }

            $pp = (int)$pp; $l2 = strtoupper((string)$l2);
            if ($pp === 1) $itemsPerPageInitial = '1';
            elseif ($pp === 4) $itemsPerPageInitial = '4';
            elseif ($pp === 2) $itemsPerPageInitial = ($l2 === 'V') ? '2v' : '2h';
            
            $printAddrInitial = $dbAddr ?? '';
            $printPhoneInitial = $dbPhone ?? '';
        }
        $stmt->close();
    }
} catch (Throwable $e) {}

/* ===== Logo inicial ===== */
$printLogoInitial = null;
try { $printLogoInitial = get_logo_src($conn, $tenant_id, $shop_id); } catch (Throwable $e) {}
$hasPrintLogoInitial = !empty($printLogoInitial);
?>
<?php include_once __DIR__ . '/includes/header.php'; ?>
<body>
<?php
  $pagina = 'config';
  include_once __DIR__ . '/includes/navbar.php';
?>

<link rel="stylesheet" href="css/config.css">
<link rel="stylesheet" href="css/theme.css">

<style>
  /* === LAYOUT DE ABAS (SIDEBAR) === */
  .config-layout {
      display: flex;
      gap: 30px;
      margin-top: 20px;
      align-items: flex-start;
  }

  /* Menu Lateral */
  .config-sidebar {
      width: 280px;
      flex-shrink: 0;
      background-color: var(--bg) !important;
      border-radius: 8px;
      overflow: hidden;
      position: sticky;
      top: 20px;
      
  }
  
  /* Tema escuro fallback se var nao existir */
  @media (prefers-color-scheme: dark) {
  }

  .config-menu {
      list-style: none;
      padding: 0;
      margin: 0;
  }
.config-menu li {
      margin-bottom: 5px; 
  }
  .config-menu li:last-child { 
      margin-bottom: 0;
      border-bottom: none; 
  }

.menu-btn {
  /* Layout */
  display: flex;
  align-items: center;
  justify-content: flex-start;
  width: 100%;
  box-sizing: border-box; 
  
  /* Fonte */
  font-family: inherit;
  font-size: 14px;
  font-weight: 500;
  
  /* Espaçamento */
  padding: 12px 16px; 
  border: none;
  border-radius: 12px;
  letter-spacing: 0.02em;
  cursor: pointer;

  /* Cores Padrão (Inativo) */
  color: #000000ff; 
  background: #fff;
  box-shadow: 0 1px 3px rgba(0,0,0,0.05); 
  
  white-space: nowrap; 
  overflow: hidden;     
  transition: all 0.3s ease; 
}

/* Estilo do Ícone SVG */
.menu-btn svg {
  margin-right: 12px;
  width: 20px;
  height: 20px;
  min-width: 20px;
  
  transform: rotate(0deg); 
  transition: transform 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
  fill: currentColor; 
}

/* Efeito ao passar o mouse */
.menu-btn:hover {
  background-color: #f8f9fa; 
  transform: translateX(2px); 
}

.menu-btn:hover svg {
  transform: translateX(2px); 
}

/* === ESTADO ATIVO (Selecionado) === */
.menu-btn.active {
  background-color: rgba(138, 43, 226, 0.1); 
  color: #8a2be2; 
  font-weight: 600;
  box-shadow: none; 
}

.menu-btn.active svg {
  fill: #8a2be2;
  transform: scale(1.05); 
}


  .menu-btn i {
      width: 20px;
      text-align: center;
      color: #999;
  }
  .menu-btn.active i {
      color: #8a2be2;
  }

  /* Área de Conteúdo */
  .config-content-area {
      flex-grow: 1;
      min-width: 0; 
  }

  /* Painéis (Abas) */
  .tab-pane {
      display: none;
  }
  .tab-pane.active {
      display: block;
      animation: fadeSlideIn 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
  }

  /* Animação de Aparição */
  @keyframes fadeSlideIn {
      from {
          opacity: 0;
          transform: translateY(15px);
      }
      to {
          opacity: 1;
          transform: translateY(0);
      }
  }

  .config-content-area .card {
      margin-bottom: 20px;
  }
  
  /* Preview Logo */
  .print-logo-preview {
    max-width: 240px;
    width: 100%;
    height: auto;
    max-height: 110px;
    object-fit: contain;
    background: #fff;
    border-radius: 8px;
    padding: 6px;
    border: 1px solid var(--div, #2e343d);
  }
  
  /* Manual Styles */
  .manual-box{
    background: var(--card-2, #1f2329);
    border: 1px dashed var(--div, #2e343d);
    border-radius: 14px;
    padding: 14px 16px;
    position: sticky;
    top: 12px;
    align-self: start;
  }
  .manual-title{ font-weight:600; margin-bottom:8px; }
  .manual-subtitle{ font-weight:600; margin:14px 0 8px; }
  .manual-list{ margin: 6px 0 10px 18px; }
  .chip-row{ display:flex; flex-wrap:wrap; gap:8px; }
  .chip{ background: var(--div, #2e343d); border: 1px solid rgba(255,255,255,0.06);
    border-radius: 999px; padding: 6px 10px; font-size: 12px; cursor: pointer; }
  .manual-code{ background: var(--div, #2e343d); border-radius: 10px; padding: 10px;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; margin-bottom: 8px; overflow:auto; }
  .manual-code pre{ margin:0; white-space:pre-wrap; }
  
  /* Responsivo para Mobile: Volta a empilhar */
  @media (max-width: 900px){
      .config-layout { flex-direction: column; }
      .config-sidebar { width: 100%; position: static; margin-bottom: 20px; }
      .menu-btn { padding: 12px; }
      .manual-box{ position: static; }
  }


  /* ///////////////////
    Impressão
  ////////////////////*/

  /* === ESTILOS DA ÁREA DE IMPRESSÃO (TIPO FOTO) === */

/* Remove estilo de card padrão apenas nesta aba para ficar "clean" */
#tab-print .card {
    background: transparent;
    box-shadow: none;
    padding: 0;
    border: none;
}

/* Título */
.print-title {
    font-size: 28px;
    font-weight: 400;
    color: #000;
    margin-bottom: 8px;
}

/* Aviso Vermelho */
.print-warning {
    color: #ff4444;
    font-weight: 600;
    font-size: 13px;
    margin-bottom: 25px;
}

/* Labels */
.print-label {
    display: block;
    font-size: 15px;
    color: #111;
    margin-bottom: 8px;
}

/* Inputs e Selects Cinzas Arredondados */
.gray-input {
    background-color: #d9d9d9; /* Cinza da foto */
    border: none;
    border-radius: 12px;
    padding: 12px 16px;
    font-size: 14px;
    color: #333;
    outline: none;
    width: 100%;
    max-width: 350px;
    box-sizing: border-box;
    appearance: none;
    -webkit-appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23333' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right 10px center;
    background-size: 16px;
}
input.gray-input { background-image: none; }

/* Área da Logo */
.logo-upload-wrapper {
    display: flex;
    align-items: flex-start; 
    gap: 20px;
    margin-top: 10px;
}

/* AQUI A MUDANÇA: Caixa da imagem transparente/branca com borda */
.logo-placeholder-box {
    width: 150px;  
    height: 150px;
    background-color: #fff; 
    border: 2px dashed #d9d9d9; 
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    padding: 5px;
    flex-shrink: 0;
}
.logo-placeholder-box img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain; 
}

/* Coluna de botões de ação da logo */
.logo-actions-col {
    display: flex;
    flex-direction: column;
    gap: 5px;
    padding-top: 5px;
}

/* Botões de Texto */
.text-action-btn {
    display: inline-block;
    background: none;
    border: none;
    color: #000;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    padding: 5px 0;
    text-align: left;
}
.text-action-btn:hover { text-decoration: underline; }
.text-danger { color: #ff4444 !important; }
.text-primary { color: #007bff !important; }


/* Layout para os inputs opcionais */
.optional-row {
    display: flex;
    gap: 20px;
    max-width: 720px;
    flex-wrap: wrap;
}
/* --- ESTILOS DOS BOTÕES PADRONIZADOS (IGUAL SIDEBAR) --- */

/* Coluna de ações */
.logo-actions-col {
    display: flex;
    flex-direction: column;
    gap: 10px;
    justify-content: center;
    padding-left: 10px;
}

/* Estilo Base (Cópia da estética da .menu-btn) */
.btn-rounded {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 24px;
    
    border-radius: 50px; 
    
    font-family: inherit;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    text-decoration: none;
    width: fit-content;
    
    transition: all 0.3s ease; 
    
    background-color: #fff;
    color: #000000ff; 
    border: 1px solid #e0e0e0; 
    box-shadow: 0 1px 3px rgba(0,0,0,0.05); 
}

/* Força a remoção de cores específicas antigas */
.btn-confirm, .btn-remove, .btn-save, .btn-choose {
    background-color: #fff !important;
    color: #000000ff !important;
    border-color: #e0e0e0 !important;
}

/* --- EFEITO HOVER (IGUAL SIDEBAR) --- */
.btn-rounded:hover {
    background-color: #f8f9fa; 
    color: #333;                
    border-color: #ccc;        
    transform: translateX(2px); 
    box-shadow: 0 2px 5px rgba(0,0,0,0.05); 
}

/* Ajuste específico para o botão Salvar */
#btnSalvarPrint {
    margin-top: 15px;
}




/*
////////////////
Serviços Padrão (Redesign Clean - Sem Bordas)
////////////////
*/

/* Grid Container */
.services-grid {
    display: grid;
    grid-template-columns: 1fr 1fr; /* 2 Colunas */
    gap: 20px;
    margin-bottom: 20px;
}
@media (max-width: 768px) {
    .services-grid { grid-template-columns: 1fr; }
}

/* O Card do Serviço */
.service-card {
    background-color: #fff;
    border: 1px solid #f0f0f0; 
    border-radius: 16px;       
    padding: 10px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 5px rgba(0,0,0,0.02);
    position: relative;
    overflow: hidden;
}

/* Hover no Card */
.service-card:hover {
    border-color: #ccc;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    transform: translateY(-2px);
}

/* --- INPUT DE TEXTO (COM LARGURA AJUSTADA) --- */
.service-input {
    border: 1px solid #e0e0e0 !important; 
    border-radius: 8px;
    
    box-shadow: none !important;
    outline: none !important;
    
    background: transparent !important;
    background-color: transparent !important;
    background-image: none !important;
    
    font-size: 15px;
    font-weight: 600; 
    color: #333;
    
    width: calc(100% - 50px) !important; 
    max-width: 100%;
    
    padding: 8px 12px !important; 
    
    margin: 0 !important;
    height: auto !important;
    
    -webkit-appearance: none !important;
    appearance: none !important;
    transition: border-color 0.3s;
}

/* Estado de Foco */
.service-input:focus {
    border-color: #ad5389 !important; 
}

.service-input::placeholder { 
    color: #ccc; 
    font-weight: 400; 
}

/* --- TOGGLE SWITCH (Interruptor) --- */
.switch-wrapper {
    position: relative;
    display: inline-block;
    width: 40px;
    height: 22px;
    margin: 0;
}
.switch-wrapper input { 
    opacity: 0;
    width: 0;
    height: 0;
}
.slider-toggle {
    position: absolute;
    cursor: pointer;
    top: 0; left: 0; right: 0; bottom: 0;
    background-color: #e0e0e0;
    transition: .4s;
    border-radius: 34px;
}
.slider-toggle:before {
    position: absolute;
    content: "";
    height: 16px;
    width: 16px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
}
.switch-wrapper input:checked + .slider-toggle {
    background-color: #198754; 
}
.switch-wrapper input:checked + .slider-toggle:before {
    transform: translateX(18px);
}

/* --- BOTÕES DE AÇÃO (Ícones Circulares) --- */
.action-group {
    display: flex;
    align-items: center;
    gap: 8px;
    padding-left: 10px;
    border-left: 1px solid #f0f0f0;
}

.btn-icon-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    border: none;
    background: transparent;
    color: #999;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

/* Botão Salvar (Verde no Hover) */
.btn-icon-circle.save:hover {
    background-color: #d1e7dd;
    color: #146c43;
    transform: scale(1.1);
}

/* Botão Deletar (Vermelho no Hover) */
.btn-icon-circle.del:hover {
    background-color: #f8d7da;
    color: #b02a37;
    transform: scale(1.1);
}
/*
////////////////
WhatsApp Moderno (Design System)
////////////////
*/

/* Caixa de Status (Card Branco Sutil) */
.wa-status-box {
    background-color: #fff;
    border: 1px solid #f0f0f0;
    border-radius: 16px;
    padding: 20px 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.02);
    margin-bottom: 30px;
    flex-wrap: wrap; 
}

/* Bolinha indicadora de status */
.status-dot {
    width: 14px;
    height: 14px;
    border-radius: 50%;
    background-color: #ccc; 
    display: inline-block;
    box-shadow: 0 0 0 3px rgba(0,0,0,0.05);
    transition: all 0.3s ease;
    flex-shrink: 0;
}

/* Cores da Bolinha */
.status-dot.ok { background-color: #198754; box-shadow: 0 0 0 4px rgba(25, 135, 84, 0.15); }    /* Verde */
.status-dot.warn { background-color: #ffc107; box-shadow: 0 0 0 4px rgba(255, 193, 7, 0.15); } /* Amarelo */
.status-dot.bad { background-color: #dc3545; box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.15); }  /* Vermelho */

/* Texto de Status */
.status-title {
    font-size: 16px;
    font-weight: 600;
    color: #333;
    line-height: 1.2;
}
.status-subtitle {
    font-size: 13px;
    color: #777;
    margin-top: 4px;
}

/* Container do QR Code (Estilo "Dash" igual upload) */
.wa-qr-wrapper {
    background-color: #fff;
    border: 2px dashed #d9d9d9;
    border-radius: 16px;
    padding: 40px;
    min-height: 320px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    margin-bottom: 20px;
    transition: all 0.3s;
}
.wa-qr-wrapper img, .wa-qr-wrapper canvas {
    max-width: 260px;
    border-radius: 8px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 15px;
}

/* Botões na mesma linha */
.wa-actions-row {
    display: flex;
    gap: 10px;
}
/* === ESTILO WHATSAPP (CLEAN & PADRONIZADO) === */

/* Caixa de Status */
.wa-status-box {
    background-color: #fff;
    border: 1px solid #f0f0f0;
    border-radius: 16px;
    padding: 20px 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.02);
    margin-bottom: 30px;
    flex-wrap: wrap;
}

/* Bolinha indicadora de status */
.status-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background-color: #ccc; 
    display: inline-block;
    box-shadow: 0 0 0 3px rgba(0,0,0,0.05);
    transition: all 0.3s ease;
    flex-shrink: 0;
}

/* Cores do Status */
.status-dot.ok { background-color: #198754; box-shadow: 0 0 0 4px rgba(25, 135, 84, 0.15); }    /* Verde */
.status-dot.warn { background-color: #ffc107; box-shadow: 0 0 0 4px rgba(255, 193, 7, 0.15); } /* Amarelo */
.status-dot.bad { background-color: #dc3545; box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.15); }  /* Vermelho */

/* Texto do Status */
.status-title {
    font-size: 16px;
    font-weight: 600;
    color: #333;
    line-height: 1.2;
}
.status-subtitle {
    font-size: 13px;
    color: #777;
    margin-top: 4px;
}

/* Área do QR Code (Estilo Tracejado) */
.wa-qr-wrapper {
    background-color: #fff;
    border: 2px dashed #d9d9d9;
    border-radius: 16px;
    padding: 40px;
    min-height: 320px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    margin-bottom: 20px;
    transition: all 0.3s;
}
.wa-qr-wrapper img, .wa-qr-wrapper canvas {
    max-width: 260px;
    border-radius: 8px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 15px;
}

/* Botões alinhados */
.wa-actions-row {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
/*
////////////////
Mensagens (Design Clean)
////////////////
*/

/* --- REDESIGN MENSAGENS (Cinza e 2 Colunas) --- */

/* Grid Principal */
.msg-grid-container {
    display: grid;
    grid-template-columns: 1fr 1fr; /* 2 Colunas Iguais */
    gap: 20px;
    margin-bottom: 20px;
}
@media (max-width: 768px) {
    .msg-grid-container { grid-template-columns: 1fr; }
}

/* Textarea com visual IDÊNTICO ao input cinza da aba de impressão */
textarea.gray-textarea {
    background-color: #d9d9d9 !important; /* Cinza solido */
    border: none !important;
    border-radius: 12px;
    padding: 15px;
    width: 100%;
    font-family: inherit;
    font-size: 14px;
    color: #333;
    font-weight: 500;
    resize: vertical;
    min-height: 100px; /* Altura boa para escrever */
    outline: none;
    box-sizing: border-box;
    display: block;
    box-shadow: none !important;
}

/* Foco (fica levemente mais escuro) */
textarea.gray-textarea:focus {
    background-color: #ccc !important; 
}

/* Barra de Variáveis (Topo) */
.vars-box {
    background-color: #fff;
    border: 1px dashed #ccc;
    border-radius: 12px;
    padding: 15px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.vars-label {
    font-size: 13px;
    font-weight: 700;
    color: #555;
    margin-right: 10px;
}

/* Chips de variáveis */
.var-chip {
    background: #f0f0f0;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    color: #333;
    cursor: pointer;
    transition: all 0.2s;
    border: 1px solid transparent;
}
.var-chip:hover {
    background: #333;
    color: #fff;
}
/* --- CAIXA DE DICAS DE VARIÁVEIS --- */
.tips-box {
    background-color: #eef7fa; /* Azul bem clarinho */
    border: 1px solid #cce5ff;
    border-radius: 12px;
    padding: 15px;
    margin-top: 15px;
    font-size: 13px;
    color: #444;
}

.tips-title {
    font-weight: 700;
    color: #0056b3; /* Azul mais escuro */
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.tips-list {
    list-style-type: none; /* Remove bolinhas padrão */
    padding: 0;
    margin: 0;
}

.tips-list li {
    margin-bottom: 6px;
    padding-left: 15px;
    position: relative;
    line-height: 1.4;
}

.tips-list li::before {
    content: "•";
    color: #0056b3;
    font-weight: bold;
    position: absolute;
    left: 0;
}
/* --- ESTILO PARA MENSAGENS POR STATUS (MODERNO) --- */

/* Grid de Mensagens (2 Colunas) */
.msg-grid-container {
    display: grid;
    grid-template-columns: 1fr 1fr; /* Duas colunas iguais */
    gap: 20px;
    margin-top: 20px;
}
@media (max-width: 900px) {
    .msg-grid-container { grid-template-columns: 1fr; }
}

/* Textarea Cinza (Igual ao da aba de impressão) */
textarea.gray-textarea {
    background-color: #d9d9d9 !important; /* Cinza sólido */
    border: none !important;
    border-radius: 12px;
    padding: 15px;
    width: 100%;
    font-family: inherit;
    font-size: 14px;
    color: #333;
    font-weight: 500;
    resize: vertical;
    min-height: 100px;
    outline: none;
    box-sizing: border-box;
    display: block;
    box-shadow: none !important;
    transition: background-color 0.2s;
}
textarea.gray-textarea:focus {
    background-color: #ccc !important; /* Leve destaque ao focar */
}

/* Barra de Variáveis (Topo) */
.vars-box {
    background-color: #fff;
    border: 1px dashed #ccc;
    border-radius: 12px;
    padding: 15px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.vars-label {
    font-size: 13px;
    font-weight: 700;
    color: #555;
    margin-right: 5px;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* Chips de variáveis */
.var-chip {
    background: #f0f0f0;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    color: #333;
    cursor: pointer;
    transition: all 0.2s;
    border: 1px solid transparent;
}
.var-chip:hover {
    background: #333;
    color: #fff;
    transform: translateY(-1px);
}

/* Caixa de Dicas (Abaixo das variáveis) */
.tips-box {
    background-color: #eef7fa;
    border: 1px solid #cce5ff;
    border-radius: 12px;
    padding: 15px;
    margin-bottom: 25px;
    font-size: 13px;
    color: #444;
}
.tips-title {
    font-weight: 700;
    color: #0056b3;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.tips-list {
    list-style-type: none;
    padding: 0;
    margin: 0;
}
.tips-list li {
    margin-bottom: 4px;
    padding-left: 12px;
    position: relative;
    line-height: 1.4;
}
.tips-list li::before {
    content: "•";
    color: #0056b3;
    font-weight: bold;
    position: absolute;
    left: 0;
}

/* Barra de Ação Inferior (Salvar + Toggle) */
.bottom-action-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 30px;
    background: #fff;
    padding: 15px 20px;
    border-radius: 12px;
    border: 1px solid #eee;
    box-shadow: 0 2px 5px rgba(0,0,0,0.02);
}

</style>

<div class="config-page" data-tenant="<?= htmlspecialchars((string)$tenant_id) ?>" data-shop="<?= htmlspecialchars((string)($shop_id ?? '')) ?>">
  


  <div class="config-layout">
      
      <aside class="config-sidebar">
          <ul class="config-menu">
<li>
    <button class="menu-btn active" onclick="openTab(event, 'tab-print')">
        <svg height="24" width="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 0h24v24H0z" fill="none"></path>
            <path d="M19 8h-1V3H6v5H5c-1.66 0-3 1.34-3 3v6h4v4h12v-4h4v-6c0-1.66-1.34-3-3-3zM8 5h8v3H8V5zm8 12v2H8v-2h8zm2-2v-2H6v2H4v-4c0-.55.45-1 1-1h14c.55 0 1 .45 1 1v4h-2z" fill="currentColor"></path>
        </svg>
        <span>Configurações de impressão</span>
    </button>
</li>
<li>
    <button class="menu-btn" onclick="openTab(event, 'tab-os')">
        <svg height="24" width="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 0h24v24H0z" fill="none"></path>
            <path d="M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.5z" fill="currentColor"></path>
        </svg>
        <span>Serviços de O.S</span>
    </button>
</li>

<li>
    <button class="menu-btn" onclick="openTab(event, 'tab-whatsapp')">
        <svg height="24" width="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 0h24v24H0z" fill="none"></path>
            <path d="M19.05 4.91A9.816 9.816 0 0 0 12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01zm-7.01 15.24c-1.48 0-2.93-.4-4.2-1.15l-.3-.18-3.12.82.83-3.04-.19-.31a8.154 8.154 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.24-8.24 2.2 0 4.27.86 5.82 2.42a8.183 8.183 0 0 1 2.41 5.83c.02 4.54-3.68 8.23-8.23 8.23zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.12-.17.25-.64.81-.78.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.38.11-.51.11-.11.25-.29.37-.43s.17-.25.25-.41c.08-.17.04-.31-.02-.43s-.56-1.34-.76-1.84c-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.22.25-.86.85-.86 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.67-1.18.21-.58.21-1.07.14-1.18s-.22-.16-.47-.28z" fill="currentColor"></path>
        </svg>
        <span>Vinculação com Whatsapp</span>
    </button>
</li>

<li>
    <button class="menu-btn" onclick="openTab(event, 'tab-painel')">
        <svg height="24" width="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 0h24v24H0z" fill="none"></path>
            <path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z" fill="currentColor"></path>
        </svg>
        <span>Painel de serviços</span>
    </button>
</li>

<li>
    <button class="menu-btn" onclick="openTab(event, 'tab-garantia')">
        <svg height="24" width="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 0h24v24H0z" fill="none"></path>
            <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 14H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z" fill="currentColor"></path>
        </svg>
        <span>Termos de Garantia</span>
    </button>
</li>

<li>
    <button class="menu-btn" onclick="openTab(event, 'tab-seguranca')">
        <svg height="24" width="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 0h24v24H0z" fill="none"></path>
            <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z" fill="currentColor"></path>
        </svg>
        <span>Conta e segurança</span>
    </button>
</li>

<li>
    <button class="menu-btn" onclick="openTab(event, 'tab-perfil')">
        <svg height="24" width="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 0h24v24H0z" fill="none"></path>
            <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" fill="currentColor"></path>
        </svg>
        <span>Perfil</span>
    </button>
</li>

<li>
    <button class="menu-btn" onclick="openTab(event, 'tab-pagamentos')">
        <svg height="24" width="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 0h24v24H0z" fill="none"></path>
            <path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z" fill="currentColor"></path>
        </svg>
        <span>Pagamentos e assinaturas</span>
    </button>
</li>
          </ul>
      </aside>

      <main class="config-content-area">

<div id="tab-print" class="tab-pane active">
    <section>
        <h1 class="print-title">Área de impressão</h1>
        <p class="print-warning">Configure o formato de saída dos documentos da sua loja.</p>
        
        <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 20px;">
            <div style="flex: 1; min-width: 250px;">
                <label class="print-label" for="printType">Formato da O.S (Entrada):</label>
                <select id="printType" class="gray-input">
                    <option value="A4" <?= ($printTypeInitial ?? 'A4') === 'A4' ? 'selected' : '' ?>>Documento A4 (Padrão)</option>
                    <option value="TERMICA_80" <?= ($printTypeInitial ?? '') === 'TERMICA_80' ? 'selected' : '' ?>>Térmica (80mm / 8cm)</option>
                </select>
            </div>

            <div style="flex: 1; min-width: 250px;">
                <label class="print-label" for="printTypeWarranty">Formato da Garantia (Saída):</label>
                <select id="printTypeWarranty" class="gray-input">
                    <option value="A4" <?= ($printTypeWarrantyInitial ?? 'A4') === 'A4' ? 'selected' : '' ?>>Documento A4 (Padrão)</option>
                    <option value="TERMICA_80" <?= ($printTypeWarrantyInitial ?? '') === 'TERMICA_80' ? 'selected' : '' ?>>Térmica (80mm / 8cm)</option>
                </select>
            </div>
        </div>

        <div style="margin-bottom: 15px;" id="config_vias_a4">
            <label class="print-label" for="itemsPerPage">Vias por página (Apenas para A4):</label>
            <select id="itemsPerPage" class="gray-input">
                <option value="1" <?= $itemsPerPageInitial === '1' ? 'selected' : '' ?>>1 por página</option>
                <option value="2h" <?= $itemsPerPageInitial === '2h' ? 'selected' : '' ?>>2 por página (horizontal)</option>
                <option value="2v" <?= $itemsPerPageInitial === '2v' ? 'selected' : '' ?>>2 por página (vertical)</option>
                <option value="4" <?= $itemsPerPageInitial === '4' ? 'selected' : '' ?>>4 por página</option>
            </select>
        </div>

        <div style="margin-bottom: 30px;">
            <button id="btnSalvarPrint" class="btn-rounded btn-save" title="Salvar configurações de impressão">
                <i class="fa-solid fa-floppy-disk" style="margin-right:6px;"></i> Salvar preferência
            </button>
        </div>

        <hr style="border:0; border-top:1px solid #eee; margin: 30px 0;">

        <div style="margin-bottom: 30px;">
            <label class="print-label">Essa logo será usada nos PDFs/OS impressos desta loja.</label>
            
            <div class="logo-upload-wrapper">
                <div class="logo-placeholder-box">
                    <img id="printLogoPreview" 
                         src="<?= $hasPrintLogoInitial ? htmlspecialchars((string)$printLogoInitial) : 'https://via.placeholder.com/150x120?text=Sem+Logo' ?>" 
                         alt="Logo Preview">
                </div>
                
                <div class="logo-actions-col">
                    <input type="file" id="printLogoFile" accept="image/*" style="display: none;">
                    
                    <button type="button" class="btn-rounded btn-choose" onclick="document.getElementById('printLogoFile').click()">
                        <i class="fa-solid fa-folder-open" style="margin-right:6px;"></i> Escolher arquivo
                    </button>
                    
                    <button id="btnUploadPrintLogo" class="btn-rounded btn-confirm">
                        <i class="fa-solid fa-cloud-arrow-up" style="margin-right:6px;"></i> Confirmar envio
                    </button>

                    <button id="btnRemovePrintLogo" class="btn-rounded btn-remove" style="<?= $hasPrintLogoInitial ? '' : 'display:none' ?>">
                        <i class="fa-solid fa-trash" style="margin-right:6px;"></i> Remover logo
                    </button>
                </div>
            </div>
        </div>

        <div>
            <label class="print-label">Opcional: Endereço e número de telefone no rodapé</label>
            <div class="optional-row">
                <input type="text" class="gray-input" placeholder="Endereço da loja" id="printAddr" value="<?= htmlspecialchars($printAddrInitial) ?>">
                <input type="text" class="gray-input" placeholder="(00) 0000-0000" id="printPhone" value="<?= htmlspecialchars($printPhoneInitial) ?>">
            </div>
        </div>

    </section>
</div>

<div id="tab-os" class="tab-pane">
            <section>
                <h1 class="print-title">Serviços de O.S</h1>
                <p class="print-label" style="color:#666; margin-bottom:20px;">
                    Cadastre os serviços padrão que aparecem na abertura da OS.
                </p>

                <div id="servicosPadraoList" class="services-grid">
                    <div class="row"><span class="muted">Carregando serviços…</span></div>
                </div>

                <div class="mt-10">
                    <button id="btnAddServicoPadrao" class="btn-rounded" style="border: 1px dashed #999; color: #555;">
                        <i class="fa-solid fa-plus" style="margin-right:6px;"></i> Adicionar novo serviço
                    </button>
                </div>
            </section>
        </div>

<div id="tab-whatsapp" class="tab-pane">
            <section>
                <h1 class="print-title">Conexão WhatsApp</h1>
                <p class="print-label" style="color:#666; margin-bottom:20px;">
                    Gerencie a conexão do bot para envio de mensagens automáticas.
                </p>

                <div class="wa-status-box">
                    <div style="display:flex; align-items:center; gap:15px;">
                        <div id="waStatusDot" class="status-dot"></div>
                        <div>
                            <div id="waStatusText" class="status-title">Verificando conexão...</div>
                            <div id="waMe" class="status-subtitle"></div>
                        </div>
                    </div>
                    <div class="wa-actions-row">
                        <button id="btnWARefresh" class="btn-rounded" title="Atualizar">
                            <i class="fa-solid fa-rotate"></i>
                        </button>
                        <button id="btnWAReconnect" class="btn-rounded" title="Reconectar">
                            <i class="fa-solid fa-plug" style="margin-right:6px;"></i> Reconectar
                        </button>
                        <button id="btnWALogout" class="btn-rounded" title="Sair">
                            <i class="fa-solid fa-right-from-bracket" style="margin-right:6px;"></i> Sair
                        </button>
                    </div>
                </div>

                <div id="waQrBox" style="display:none; margin-bottom:40px;">
                    <div class="wa-qr-wrapper">
                        <div id="waQrLoading" style="color:#999; font-weight:500;">
                            <i class="fa-solid fa-spinner fa-spin"></i> Aguardando QR...
                        </div>
                        <img id="waQrImg" alt="QR Code" style="display:none;" />
                        <div id="waQrCanvas" style="display:none;"></div>
                        <div style="margin-top:10px; font-size:13px; color:#888;">
                            Abra o WhatsApp > Aparelhos Conectados > Conectar.
                        </div>
                    </div>
                    <div style="text-align:center;">
                        <button id="btnWAGenerate" class="btn-rounded">
                            <i class="fa-solid fa-qrcode" style="margin-right:6px;"></i> Gerar novo QR
                        </button>
                    </div>
                </div>

<hr style="border:0; border-top:1px solid #eee; margin: 40px 0;">

                <h1 class="print-title" style="font-size:24px;">Mensagens por Status</h1>
                <p class="print-label" style="color:#666; margin-bottom:20px;">
                    Personalize os textos. Deixe em branco para não enviar.
                </p>

                <div class="vars-box">
                    <span class="vars-label"><i class="fa-solid fa-code"></i> Variáveis:</span>
                    <span class="var-chip" data-insert="{NOME}">{NOME}</span>
                    <span class="var-chip" data-insert="{MODELO}">{MODELO}</span>
                    <span class="var-chip" data-insert="{VALOR}">{VALOR}</span>
                    <span class="var-chip" data-insert="{ID}">{ID}</span>
                    <span class="var-chip" data-insert="{HORA}">{HORA}</span>
                </div>

                <div class="tips-box">
                    <div class="tips-title">
                        <i class="fa-solid fa-lightbulb"></i> Como usar?
                    </div>
                    <ul class="tips-list">
                        <li><strong>{NOME}:</strong> Nome do cliente (ex: "Maria").</li>
                        <li><strong>{MODELO}:</strong> Modelo do aparelho (ex: "iPhone 11").</li>
                        <li><strong>{VALOR}:</strong> Valor do serviço (ex: "R$ 150,00").</li>
                        <li><strong>{ID}:</strong> Número da OS</li>
                        <li><strong>{HORA}:</strong> Horário no momento que a mensagem for enviada</li>
                        <li>Clique na variável acima para inserir no texto.</li>
                    </ul>
                </div>

                <div class="msg-grid-container">
                    
                    <div>
                        <label class="print-label" style="margin-bottom:8px;">Pendente</label>
                        <textarea id="tpl_pendente" class="gray-textarea" rows="3" placeholder="Ex: Olá {NOME}, recebemos seu aparelho..."></textarea>
                    </div>

                    <div>
                        <label class="print-label" style="margin-bottom:8px;">Em andamento</label>
                        <textarea id="tpl_em_andamento" class="gray-textarea" rows="3" placeholder="(vazio = não envia)"></textarea>
                    </div>

                    <div>
                        <label class="print-label" style="margin-bottom:8px;">Orçamento</label>
                        <textarea id="tpl_orcamento" class="gray-textarea" rows="3" placeholder="(vazio = não envia)"></textarea>
                    </div>

                    <div>
                        <label class="print-label" style="margin-bottom:8px;">Aguardando Retirada</label>
                        <textarea id="tpl_aguardando_retirada" class="gray-textarea" rows="3" placeholder="Ex: Seu aparelho {MODELO} está pronto!"></textarea>
                    </div>

                    <div style="grid-column: 1 / -1;">
                        <label class="print-label" style="margin-bottom:8px;">Concluído (Retirado)</label>
                        <textarea id="tpl_concluido" class="gray-textarea" rows="3" placeholder="Obrigado pela preferência!"></textarea>
                    </div>

                </div>

                <div class="bottom-action-bar">
                    
                    <div style="display:flex; align-items:center; gap:10px;">
                        <label class="switch-wrapper">
                            <input type="checkbox" id="toggleNotify">
                            <span class="slider-toggle"></span>
                        </label>
                        <div style="font-size:13px; font-weight:600; color:#555;">
                            Envio automático
                            <div style="font-size:11px; font-weight:400; color:#888;">Ao alterar status</div>
                        </div>
                    </div>

                    <button id="btnSalvarTemplates" class="btn-rounded" title="Salvar mensagens">
                        <i class="fa-solid fa-floppy-disk" style="margin-right:6px;"></i> Salvar alterações
                    </button>
                </div>
            </section>
        </div>
<div id="tab-painel" class="tab-pane">
    <section>
        
        <h1 class="print-title">Painel de serviços</h1>
        <p class="print-label" style="color:#666; margin-bottom:20px;">
            Configure o comportamento e a visualização do painel lateral.
        </p>

        <div style="
            background-color: #fff; 
            border: 1px solid #f0f0f0; 
            border-radius: 16px; 
            padding: 25px; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.02);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        ">
            
            <div>
                <h3 style="font-size: 16px; font-weight: 600; color: #333; margin: 0 0 6px 0;">
                    Mostrar apenas serviços do dia
                </h3>
                <p style="font-size: 13px; color: #777; margin: 0; line-height: 1.4;">
                    Quando ativo, o painel lateral exibirá somente as OS abertas na data de hoje.
                </p>
            </div>

            <div>
                <label class="switch-wrapper">
                    <input type="checkbox" id="sidebarOnlyToday">
                    <span class="slider-toggle"></span>
                </label>
            </div>

        </div>

        <hr style="border: 0; border-top: 1px solid #f5f5f5; margin: 20px 0;">

        <div style="
            background-color: #fff; 
            border: 1px solid #f0f0f0; 
            border-radius: 16px; 
            padding: 25px; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.02);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        ">
            
            <div>
                <h3 style="font-size: 16px; font-weight: 600; color: #333; margin: 0 0 6px 0;">
                    Assinatura do atendente e técnico na OS
                </h3>
                <p style="font-size: 13px; color: #777; margin: 0; line-height: 1.4;">
                    Habilita um campo secundário para assinatura do funcionário no PDF de criação da OS (lado a lado com o cliente).
                </p>
            </div>

            <div>
                <label class="switch-wrapper">
                    <input type="checkbox" id="enableTechSig">
                    <span class="slider-toggle"></span>
                </label>
            </div>

        </div>
        </section>
</div>

<div id="tab-garantia" class="tab-pane">
    <section>
        
        <h1 class="print-title">Termo de Garantia</h1>
        <p class="print-label" style="color:#666; margin-bottom:20px;">
            Configure as regras para a geração automática do PDF de garantia.
        </p>

        <div style="background: #fff; border: 1px solid #f0f0f0; border-radius: 16px; padding: 30px; box-shadow: 0 2px 5px rgba(0,0,0,0.02);">

            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">
                <div>
                    <label for="garantiaEnabled" style="display: block; font-size: 15px; font-weight: 600; color: #333; margin-bottom: 4px; cursor: pointer;">
                        Ativar termo de garantia
                    </label>
                    <div style="font-size: 13px; color: #777;">
                        Habilita a funcionalidade de geração de PDF para esta loja.
                    </div>
                </div>
                <label class="switch-wrapper">
                    <input type="checkbox" id="garantiaEnabled">
                    <span class="slider-toggle"></span>
                </label>
            </div>

            <hr style="border: 0; border-top: 1px solid #f5f5f5; margin: 15px 0 20px 0;">

            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">
                <div>
                    <label for="garantiaAsk" style="display: block; font-size: 15px; font-weight: 600; color: #333; margin-bottom: 4px; cursor: pointer;">
                        Perguntar ao concluir OS
                    </label>
                    <div style="font-size: 13px; color: #777;">
                        Exibe um popup sugerindo imprimir a garantia ao finalizar um serviço.
                    </div>
                </div>
                <label class="switch-wrapper">
                    <input type="checkbox" id="garantiaAsk">
                    <span class="slider-toggle"></span>
                </label>
            </div>

            <hr style="border: 0; border-top: 1px solid #f5f5f5; margin: 15px 0 20px 0;">

            <div style="margin-bottom: 25px;">
                <label class="print-label" for="garantiaDias" style="margin-bottom: 8px;">Prazo padrão (dias)</label>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <input type="number" id="garantiaDias" class="gray-input" style="max-width: 120px;" min="0" step="1" placeholder="Ex: 90">
                    <span style="font-size: 14px; color: #555;">dias de cobertura</span>
                </div>
            </div>

            <div style="text-align: right; margin-top: 10px;">
                <button id="btnGarantiaSalvar" class="btn-rounded" title="Salvar configurações de garantia">
                    <i class="fa-solid fa-floppy-disk" style="margin-right:6px;"></i> Salvar garantia
                </button>
            </div>

        </div>

    </section>
</div>

<div id="tab-seguranca" class="tab-pane">
    <section>
        
        <h1 class="print-title">Conta e Segurança</h1>
        <p class="print-label" style="color:#666; margin-bottom:20px;">
            Gerencie suas credenciais de acesso e monitore dispositivos conectados.
        </p>

        <div style="background: #fff; border: 1px solid #f0f0f0; border-radius: 16px; padding: 30px; box-shadow: 0 2px 5px rgba(0,0,0,0.02);">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; align-items: start;">
                
                <div>
                    <h3 style="font-size: 16px; font-weight: 600; color: #333; margin: 0 0 15px 0; display:flex; align-items:center; gap:8px;">
                        <i class="fa-solid fa-key" style="color:#2979ff;"></i> Alterar senha
                    </h3>
                    
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <div>
                            <label class="print-label" for="pwdAtual" style="font-size:13px; margin-bottom:5px;">Senha atual</label>
                            <input type="password" id="pwdAtual" class="gray-input" placeholder="••••••••">
                        </div>
                        <div>
                            <label class="print-label" for="pwdNova" style="font-size:13px; margin-bottom:5px;">Nova senha</label>
                            <input type="password" id="pwdNova" class="gray-input" placeholder="Mínimo 6 caracteres">
                        </div>
                        <div>
                            <label class="print-label" for="pwdConf" style="font-size:13px; margin-bottom:5px;">Confirmar senha</label>
                            <input type="password" id="pwdConf" class="gray-input" placeholder="Repita a nova senha">
                        </div>
                        
                        <div style="text-align: right; margin-top: 5px;">
                            <button id="btnSenha" class="btn-rounded" title="Atualizar senha">
                                <i class="fa-solid fa-check" style="margin-right:6px;"></i> Atualizar senha
                            </button>
                        </div>
                    </div>
                </div>

                <div style="border-left: 1px solid #f0f0f0; padding-left: 40px;">
                    <h3 style="font-size: 16px; font-weight: 600; color: #333; margin: 0 0 15px 0; display:flex; align-items:center; gap:8px;">
                        <i class="fa-solid fa-address-book" style="color:#2979ff;"></i> Contatos de recuperação
                    </h3>

                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <div>
                            <label class="print-label" for="email" style="font-size:13px; margin-bottom:5px;">E-mail</label>
                            <input type="email" id="email" class="gray-input" placeholder="seu@email.com">
                        </div>
                        <div>
                            <label class="print-label" for="telefone" style="font-size:13px; margin-bottom:5px;">Telefone / WhatsApp</label>
                            <input type="tel" id="telefone" class="gray-input" placeholder="(00) 00000-0000">
                        </div>

                        <div style="text-align: right; margin-top: 5px;">
                            <button id="btnContatos" class="btn-rounded" title="Salvar contatos">
                                <i class="fa-solid fa-floppy-disk" style="margin-right:6px;"></i> Salvar contatos
                            </button>
                        </div>
                    </div>
                </div>

            </div>

            <hr style="border: 0; border-top: 1px solid #f5f5f5; margin: 30px 0;">

            <div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                    <h3 style="font-size: 16px; font-weight: 600; color: #333; margin:0; display:flex; align-items:center; gap:8px;">
                        <i class="fa-solid fa-shield-halved" style="color:#2979ff;"></i> Sessões ativas
                    </h3>
                    <button id="btnLogoutAll" class="btn-rounded" style="color: #dc3545; border-color: #f8d7da; background: #fff;" title="Sair de todos os dispositivos">
                        <i class="fa-solid fa-right-from-bracket" style="margin-right:6px;"></i> Encerrar todas
                    </button>
                </div>

                <div id="sessList" style="border-radius: 12px; padding: 10px;">
                    <div class="row" style="padding:10px; text-align:center;"><span class="muted">Carregando sessões...</span></div>
                </div>
            </div>

        </div>

    </section>
</div>

<style>
@media (max-width: 900px) {
    #tab-seguranca .grid-2, 
    #tab-seguranca div[style*="grid-template-columns"] {
        grid-template-columns: 1fr !important;
        gap: 30px !important;
    }
    #tab-seguranca div[style*="border-left"] {
        border-left: none !important;
        padding-left: 0 !important;
        border-top: 1px solid #f0f0f0;
        padding-top: 30px;
    }
}

</style>

 <div id="tab-perfil" class="tab-pane">
    <section>
        
        <h1 class="print-title">Perfil do Usuário</h1>
        <p class="print-label" style="color:#666; margin-bottom:20px;">
            Gerencie suas informações pessoais e foto de exibição.
        </p>

        <div style="background: #fff; border-radius: 16px; padding: 40px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
            
            <div style="display: flex; flex-wrap: wrap; gap: 60px;">
                
                <div style="flex: 1; min-width: 300px;">
                    
                    <div style="margin-bottom: 25px;">
                        <label class="print-label" for="nome" style="margin-bottom: 8px; font-weight: 600; display:block;">Nome</label>
                        <input type="text" id="nome" placeholder="Seu nome" 
                            style="
                                width: 100%;
                                height: 48px; /* Altura fixa igual ao handle */
                                padding: 0 15px;
                                background: #fff;
                                border: 1px solid #d1d5db;
                                border-radius: 8px;
                                font-size: 14px;
                                color: #333;
                                outline: none;
                                box-sizing: border-box; /* Garante que padding não aumente o tamanho */
                                transition: border-color 0.2s;
                            "
                            onfocus="this.style.borderColor='#2979ff'" 
                            onblur="this.style.borderColor='#d1d5db'"
                        >
                    </div>

                    <div>
                        <label class="print-label" for="handle" style="margin-bottom: 8px; font-weight: 600; display:block;">@handle</label>
                        
                        <div style="
                            display: flex;
                            align-items: stretch;
                            width: 100%;
                            height: 48px; /* Mesma altura do Nome */
                            border: 1px solid #d1d5db;
                            border-radius: 8px;
                            overflow: hidden;
                            background: #fff;
                            box-sizing: border-box;
                            transition: border-color 0.2s;
                        " 
                        onfocuswithin="this.style.borderColor='#2979ff'" 
                        onblurwithin="this.style.borderColor='#d1d5db'">
                            
                            <div style="
                                background-color: #e9ecef;
                                width: 48px;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                border-right: 1px solid #d1d5db;
                                color: #555;
                                font-weight: 600;
                                font-size: 16px;
                                flex-shrink: 0;
                            ">@</div>
                            
                            <input type="text" id="handle" placeholder="v10" 
                                style="
                                    flex-grow: 1;
                                    border: none;
                                    background: transparent;
                                    padding: 0 15px;
                                    height: 100%;
                                    font-size: 14px;
                                    color: #333;
                                    outline: none;
                                "
                            >
                        </div>
                    </div>

                </div>

                <div style="flex: 1; min-width: 320px;">
                    <label class="print-label" style="margin-bottom: 15px; font-weight: 600; display:block;">Foto</label>
                    
                    <div style="display: flex; align-items: flex-start; gap: 30px;">
                        
                        <div style="
                            width: 120px; 
                            height: 120px; 
                            border-radius: 50%; 
                            overflow: hidden; 
                            border: 4px solid #fff; 
                            box-shadow: 0 4px 15px rgba(0,0,0,0.1); 
                            flex-shrink: 0;
                        ">
                            <img id="avatarPreview" src="https://via.placeholder.com/120x120?text=Foto" 
                                 alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 12px; margin-top: 5px;">
                            
                            <input type="file" id="avatarFile" accept="image/*" style="display: none;">
                            
                            <button type="button" onclick="document.getElementById('avatarFile').click()" 
                                class="btn-rounded" 
                                style="padding: 8px 18px; border: 1px solid #d1d5db; justify-content: flex-start;">
                                <i class="fa-solid fa-folder-open" style="margin-right:8px; color:#555;"></i> Escolher arquivo
                            </button>

                            <button id="btnAvatar" class="btn-rounded" 
                                style="padding: 8px 18px; border: 1px solid #d1d5db; justify-content: flex-start;">
                                <i class="fa-solid fa-cloud-arrow-up" style="margin-right:8px; color:#555;"></i> Enviar foto
                            </button>

                            <button id="btnPerfil" class="btn-rounded" 
                                style="
                                    background: #2979ff !important; 
                                    color: #fff !important; 
                                    border: none !important; 
                                    margin-top: 5px; 
                                    box-shadow: 0 4px 10px rgba(41, 121, 255, 0.3);
                                    justify-content: center;
                                ">
                                <i class="fa-solid fa-user-pen" style="margin-right:8px;"></i> Atualizar perfil
                            </button>

                        </div>
                    </div>
                </div>

            </div>
        </div>

    </section>
</div>
<div id="tab-pagamentos" class="tab-pane">
    <section>
        
        <h1 class="print-title" style="display: flex; align-items: center; gap: 10px;">
            <i class="fa-solid fa-credit-card" style="color:#2979ff; font-size: 24px;"></i> 
            Pagamentos e Assinaturas
        </h1>
        
        <p class="print-label" style="color:#666; margin-bottom:25px;">
            Gerencie seus métodos de pagamento, faturas e plano atual.
        </p>

        <div style="background: #fff; border-radius: 16px; padding: 40px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
            
            <div style="display: flex; flex-wrap: wrap; gap: 50px; margin-bottom: 40px;">
                
                <div style="flex: 1; min-width: 300px;">
                    <h3 style="font-size: 16px; font-weight: 600; color: #333; margin: 0 0 15px 0;">
                        Formas de pagamento
                    </h3>
                    
                    <div id="payMethods" style="margin-bottom: 15px;">
                        <div style="
                            padding: 12px 15px;
                            border: 1px solid #e0e0e0;
                            border-radius: 8px;
                            background-color: #fff;
                            color: #999;
                            font-size: 14px;
                        ">
                            Nenhum método cadastrado.
                        </div>
                    </div>

                    <button id="btnAddMethod" class="btn-rounded" style="
                        padding: 8px 16px; 
                        font-weight: 600; 
                        font-size: 13px;
                        background: #f8f9fa;
                        border: 1px solid #ced4da;
                    ">
                        <i class="fa-solid fa-plus" style="margin-right: 6px;"></i> Adicionar cartão
                    </button>
                </div>

                <div style="flex: 1; min-width: 300px;">
                    <h3 style="font-size: 16px; font-weight: 600; color: #333; margin: 0 0 15px 0;">
                        Plano de assinatura
                    </h3>

                    <div id="planBox" style="
                        border: 1px solid #e0e0e0;
                        border-radius: 8px;
                        padding: 20px;
                        background: #fff;
                        margin-bottom: 15px;
                    ">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 5px;">
                            <div>
                                <div style="font-size: 13px; color: #777; margin-bottom: 4px;">Plano atual</div>
                                <div id="planName" style="font-size: 18px; font-weight: 700; color: #333;">Free</div>
                            </div>
                            
                            <button id="btnChangePlan" class="btn-rounded" style="
                                padding: 6px 14px; 
                                font-size: 12px; 
                                border: 1px solid #ced4da;
                                background: #fff;
                            ">
                                Alterar plano
                            </button>
                        </div>
                        
                        <div id="planRenova" style="font-size: 13px; color: #777; margin-top: 10px; border-top: 1px solid #f0f0f0; padding-top: 10px;">
                            Renovação: —
                        </div>
                    </div>

                    <button id="btnCancelAuto" class="btn-rounded" style="
                        padding: 8px 16px; 
                        font-size: 13px;
                        background: #f8f9fa;
                        border: 1px solid #ced4da;
                        color: #555;
                    ">
                        <i class="fa-solid fa-ban" style="margin-right: 6px;"></i> Cancelar renovação
                    </button>
                </div>

            </div>

            <div>
                <h3 style="font-size: 16px; font-weight: 600; color: #333; margin: 0 0 15px 0;">
                    Histórico de faturas
                </h3>
                
                <div id="invoices">
                    <div style="
                        padding: 12px 15px;
                        border: 1px solid #e0e0e0;
                        border-radius: 8px;
                        background-color: #fff;
                        color: #999;
                        font-size: 14px;
                    ">
                        Sem faturas.
                    </div>
                </div>
            </div>

        </div>

    </section>
</div>

      </main> </div> </div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<script>
/* ==== Lógica das Abas ==== */
function openTab(evt, tabId) {
    // 1. Esconder todos os conteúdos
    const panes = document.getElementsByClassName("tab-pane");
    for (let i = 0; i < panes.length; i++) {
        panes[i].classList.remove("active");
    }

    // 2. Remover classe active dos botões
    const buttons = document.getElementsByClassName("menu-btn");
    for (let i = 0; i < buttons.length; i++) {
        buttons[i].classList.remove("active");
    }

    // 3. Mostrar o tab atual e ativar botão
    document.getElementById(tabId).classList.add("active");
    evt.currentTarget.classList.add("active");
    
    // (Opcional) Salvar aba no localStorage para persistir reload
    localStorage.setItem('configActiveTab', tabId);
}

// Recuperar aba salva ou abrir a padrão
document.addEventListener('DOMContentLoaded', () => {
    const savedTab = localStorage.getItem('configActiveTab');
    if (savedTab) {
        const tabEl = document.getElementById(savedTab);
        const btnEl = document.querySelector(`button[onclick="openTab(event, '${savedTab}')"]`);
        if (tabEl && btnEl) {
            btnEl.click();
        }
    }
});


/* ==== Helpers JS Originais ==== */
function toast(msg, ok=true){ alert((ok?'✅ ':'⚠️ ')+msg); }
async function api(action, body, isFormData=false){
  const url = 'includes/config_api.php?action='+encodeURIComponent(action);
  let opt = {};
  if(isFormData){ opt = { method: 'POST', body }; }
  else if(body){ opt = { method: 'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(body) }; }
  const r = await fetch(url, opt);
  let data = {};
  try { data = await r.json(); } catch(_){}
  if(!r.ok || data.ok===false) throw new Error((data && (data.error||data.detail)) || ('Erro API '+action));
  return data;
}
function maskCard(n){ if(!n) return '—'; const s=String(n).replace(/\s+/g,''); return '•••• •••• •••• '+s.slice(-4); }

/* ===== WhatsApp / Cache Elements / Boot ==== */
const el = {
  // Novas referências para o status (Bolinha e Texto)
  dot: document.getElementById('waStatusDot'),
  text: document.getElementById('waStatusText'),
  
  // Referências mantidas
  me: document.getElementById('waMe'),
  qrBox: document.getElementById('waQrBox'),
  qrImg: document.getElementById('waQrImg'),
  qrLoading: document.getElementById('waQrLoading'),
  btnRefresh: document.getElementById('btnWARefresh'),
  btnReconnect: document.getElementById('btnWAReconnect'),
  btnLogout: document.getElementById('btnWALogout'),
  btnGen: document.getElementById('btnWAGenerate'),
};

const $ = (id)=>document.getElementById(id);

const btnSaveAll   = $('btnSaveAll');
const btnExportar  = $('btnExportar');
const btnSalvarPrint = $('btnSalvarPrint');
const servicosPadraoList = $('servicosPadraoList');
const btnAddServicoPadrao = $('btnAddServicoPadrao');
const toggleNotify = $('toggleNotify');
const sidebarOnlyToday = $('sidebarOnlyToday');
const enableTechSig = $('enableTechSig'); // <--- NOVO: Variável do checkbox de assinatura
const email    = $('email');
const telefone = $('telefone');
const nome   = $('nome');
const handle = $('handle');
const avatarPreview = $('avatarPreview');
const avatarFile    = $('avatarFile');
const btnPerfil = $('btnPerfil');
const btnAvatar = $('btnAvatar');
const pwdAtual = $('pwdAtual');
const pwdNova  = $('pwdNova');
const pwdConf  = $('pwdConf');
const btnSenha = $('btnSenha');
const btnContatos  = $('btnContatos');
const sessList     = $('sessList');
const btnLogoutAll = $('btnLogoutAll');
const payMethods = $('payMethods');
const btnAddMethod   = $('btnAddMethod');
const btnChangePlan  = $('btnChangePlan');
const btnCancelAuto  = $('btnCancelAuto');
const planName   = $('planName');
const planRenova = $('planRenova');
const invoices   = $('invoices');
const tpl_pendente             = $('tpl_pendente');
const tpl_em_andamento         = $('tpl_em_andamento');
const tpl_orcamento            = $('tpl_orcamento');
const tpl_aguardando_retirada = $('tpl_aguardando_retirada');
const tpl_concluido            = $('tpl_concluido');
const btnSalvarTemplates       = $('btnSalvarTemplates');
const printLogoPreview    = $('printLogoPreview');
const printLogoFile       = $('printLogoFile');
const btnUploadPrintLogo  = $('btnUploadPrintLogo');
const btnRemovePrintLogo  = $('btnRemovePrintLogo');
const garantiaEnabled    = $('garantiaEnabled');
const garantiaAsk        = $('garantiaAsk');
const garantiaDias       = $('garantiaDias');
const btnGarantiaSalvar  = $('btnGarantiaSalvar');

function hasFocus(el){ return el && document.activeElement === el; }
function anyServicoEditing(){ return !!document.querySelector('.servico-item input:focus'); }
function setIfNotFocused(el, value) {
    if (!el) return;
    // Só atualiza se: não tiver foco E o campo estiver vazio 
    // OU se o valor for exatamente igual ao que já está lá
    if (document.activeElement !== el && (el.value === "" || el.value === value)) {
        el.value = value ?? '';
    }
}

function setTAIfNotFocused(el, value) {
    if (!el) return;
    if (document.activeElement !== el && (el.value === "" || el.value === value)) {
        el.value = value ?? '';
    }
}

let LAST_FOCUS_TA = null;
document.addEventListener('focusin', (e)=>{
  if(e.target && e.target.tagName === 'TEXTAREA' && /^tpl_/.test(e.target.id)){
    LAST_FOCUS_TA = e.target;
  }
});
document.addEventListener('click', (e)=>{
  const btn = e.target.closest('[data-insert]'); if(!btn) return;
  const token = btn.getAttribute('data-insert');
  const ta = LAST_FOCUS_TA || $('tpl_aguardando_retirada') || document.querySelector('textarea');
  if(!ta) return;
  insertAtCursor(ta, token);
  ta.focus();
});
function insertAtCursor(textarea, text){
  const start = textarea.selectionStart ?? textarea.value.length;
  const end   = textarea.selectionEnd ?? textarea.value.length;
  const before = textarea.value.slice(0, start);
  const after  = textarea.value.slice(end);
  textarea.value = before + text + after;
  const pos = start + text.length;
  textarea.setSelectionRange(pos, pos);
}

btnSalvarTemplates?.addEventListener('click', async ()=>{
  try{
    await api('set_msg_templates', {
      pendente: tpl_pendente.value,
      em_andamento: tpl_em_andamento.value,
      orcamento: tpl_orcamento.value,
      aguardando_retirada: tpl_aguardando_retirada.value,
      concluido: tpl_concluido.value
    });
    toast('Mensagens salvas.');
  }catch(err){ toast(err.message,false); }
});

btnGarantiaSalvar?.addEventListener('click', async ()=>{
  try {
    const dias = parseInt(garantiaDias.value, 10);
    await api('set_warranty_term', {
      enabled: garantiaEnabled.checked ? 1 : 0,
      ask_on_complete: garantiaAsk.checked ? 1 : 0,
      dias: isNaN(dias) ? 0 : dias
    });
    toast('Configuração de garantia salva.');
  } catch (err) { toast(err.message, false); }
});

(async function boot(){
  try{
    const r = await api('get_all', {});
    if (email)    email.value      = r.user?.email    || '';
    if (telefone) telefone.value = r.user?.telefone || '';
    if (nome)     nome.value     = r.user?.nome     || '';
    if (handle) handle.value = r.user?.handle || '';
    if (r.user?.avatar_url && avatarPreview) { avatarPreview.src = r.user.avatar_url; }
    if (toggleNotify) { toggleNotify.checked = (r.prefs?.notify_auto ?? 1) === 1; }
    
    if (sidebarOnlyToday) { sidebarOnlyToday.checked = (r.ui_prefs?.sidebar_only_today ?? 0) === 1; }
    if (enableTechSig) { enableTechSig.checked = (r.ui_prefs?.enable_tech_signature ?? 0) === 1; }

    renderSessions(r.sessions || []);
    renderPayMethods(r.pay_methods || []);
    if (planName)   planName.textContent   = r.plan?.name || 'Gratuito';
    if (planRenova) planRenova.textContent = 'Renovação: ' + (r.plan?.renova_em || '—');
    renderInvoices(r.invoices || []);
    const mt = r.msg_templates || {};
    if (tpl_pendente)             tpl_pendente.value             = mt.pendente             ?? '';
    if (tpl_em_andamento)         tpl_em_andamento.value         = mt.em_andamento         ?? '';
    if (tpl_orcamento)            tpl_orcamento.value            = mt.orcamento            ?? '';
    if (tpl_aguardando_retirada) tpl_aguardando_retirada.value = mt.aguardando_retirada ?? '';
    if (tpl_concluido)            tpl_concluido.value            = mt.concluido            ?? '';
    
    // PRINT PREFS
    const pp = r.print_prefs || {};
    const per = Number(pp.per_page ?? 1) || 1;
    const layout2 = String(pp.layout_2 || 'H').toUpperCase();
    let val = '1';
    if (per === 4) val = '4';
    if (per === 2) val = (layout2 === 'V') ? '2v' : '2h';
    const selItems = $('itemsPerPage');
    if (selItems) { selItems.value = val; }

    const selType = $('printType');
    if(selType) selType.value = pp.print_type || 'A4';

    const selTypeW = $('printTypeWarranty');
    if(selTypeW) selTypeW.value = pp.print_type_warranty || 'A4';

    if (r.warranty) {
      if (garantiaEnabled) garantiaEnabled.checked = !!r.warranty.enabled;
      if (garantiaAsk)     garantiaAsk.checked     = !!r.warranty.ask_on_complete;
      if (garantiaDias)    garantiaDias.value      = r.warranty.dias ?? 90;
    }
    await loadWAStatus();
    await loadPrintLogo();
    await loadServicosPadrao();
    setInterval(async ()=>{
      const pillText = el.pill?.textContent || '';
      if(!/Conectado/i.test(pillText)){ await loadWAStatus(); }
    }, 5000);
  }catch(e){ console.error(e); toast(e.message,false); }
})();

async function refreshAll({silent=false} = {}){
  try{
    const r = await api('get_all', {});
    setIfNotFocused(email,    r.user?.email    || '');
    setIfNotFocused(telefone, r.user?.telefone || '');
    setIfNotFocused(nome,   r.user?.nome     || '');
    setIfNotFocused(handle, r.user?.handle || '');
    if(r.user?.avatar_url && !hasFocus(avatarFile)){ avatarPreview.src = r.user.avatar_url + '?ts=' + Date.now(); }
    toggleNotify.checked = (r.prefs?.notify_auto ?? 1) === 1;
    renderSessions(r.sessions || []);
    renderPayMethods(r.pay_methods || []);
    planName.textContent = r.plan?.name || 'Gratuito';
    planRenova.textContent = 'Renovação: ' + (r.plan?.renova_em || '—');
    renderInvoices(r.invoices || []);
    const mt = r.msg_templates || {};
    setTAIfNotFocused(tpl_pendente,             mt.pendente             ?? '');
    setTAIfNotFocused(tpl_em_andamento,         mt.em_andamento         ?? '');
    setTAIfNotFocused(tpl_orcamento,            mt.orcamento            ?? '');
    setTAIfNotFocused(tpl_aguardando_retirada, mt.aguardando_retirada ?? '');
    setTAIfNotFocused(tpl_concluido,            mt.concluido            ?? '');
    
    const pp = r.print_prefs || {};
    const per = Number(pp.per_page ?? 1) || 1;
    const layout2 = String(pp.layout_2 || 'H').toUpperCase();
    let val = '1';
    if (per === 4) val = '4';
    if (per === 2) val = (layout2 === 'V') ? '2v' : '2h';
    const sel = $('itemsPerPage');
    if(sel && !hasFocus(sel)) sel.value = val;

    // --- ATUALIZAÇÃO DO ENDEREÇO E TELEFONE ---
    const inAddr = $('printAddr');
    const inPhone = $('printPhone');
    if (inAddr && !hasFocus(inAddr)) inAddr.value = pp.print_address || '';
    if (inPhone && !hasFocus(inPhone)) inPhone.value = pp.print_phone || '';
    
    // --- ATUALIZAÇÃO DOS SELECTS DE IMPRESSÃO ---
    const inPT = $('printType');
    const inPTW = $('printTypeWarranty');
    if(inPT && !hasFocus(inPT)) inPT.value = pp.print_type || 'A4';
    if(inPTW && !hasFocus(inPTW)) inPTW.value = pp.print_type_warranty || 'A4';
    // ------------------------------------------

    await loadPrintLogo();
    if (r.warranty) {
      garantiaEnabled.checked = !!r.warranty.enabled;
      garantiaAsk.checked     = !!r.warranty.ask_on_complete;
      if (!hasFocus(garantiaDias)) { garantiaDias.value = r.warranty.dias ?? 90; }
    }
    if(!anyServicoEditing()){
      const srv = await api('list_servicos_padrao', {});
      renderServicosPadrao(srv.items || []);
    }
    if(!silent) toast('Config atualizada em tempo real.');
  }catch(e){ if(!silent) console.warn('refreshAll falhou:', e.message); }
}

async function savePrintPrefs(){
  try{
    const print_type = $('printType')?.value || 'A4'; 
    const print_type_warranty = $('printTypeWarranty')?.value || 'A4'; // NOVO

    const raw = $('itemsPerPage')?.value || '1';
    
    let per_page = 1;
    let layout_2 = null;
    if (raw === '4') { per_page = 4; }
    else if (raw === '2h') { per_page = 2; layout_2 = 'H'; }
    else if (raw === '2v') { per_page = 2; layout_2 = 'V'; }

    const print_address = $('printAddr')?.value.trim() || '';
    const print_phone   = $('printPhone')?.value.trim() || '';

    const payload = { 
      print_type, 
      print_type_warranty, // Enviando para API
      per_page,
      print_address,
      print_phone
    };
    if (layout_2) payload.layout_2 = layout_2;

    await api('set_print_prefs', payload);
    toast('Preferências de impressão salvas.');
  }catch(e){ toast(e.message, false); }
}
btnSalvarPrint?.addEventListener('click', savePrintPrefs);

async function loadPrintLogo(){
  try{
    const r = await api('get_print_logo', {});
    if(r.url){
      printLogoPreview.src = r.url + '?ts=' + Date.now();
      btnRemovePrintLogo.style.display = 'inline-flex';
    }else{
      printLogoPreview.src = 'https://via.placeholder.com/220x90?text=Sem+Logo';
      btnRemovePrintLogo.style.display = 'none';
    }
  }catch(e){
    printLogoPreview.src = 'https://via.placeholder.com/220x90?text=Sem+Logo';
    btnRemovePrintLogo.style.display = 'none';
  }
}
btnUploadPrintLogo?.addEventListener('click', async ()=>{
  const f = printLogoFile?.files?.[0];
  if(!f) return toast('Selecione uma imagem de logo.', false);
  try{ const tmp = URL.createObjectURL(f); printLogoPreview.src = tmp; }catch(_){}
  const fd = new FormData(); fd.append('file', f);
  try{
    const r = await api('upload_print_logo', fd, true);
    if(r.url){
      printLogoPreview.src = r.url + '?ts=' + Date.now();
      btnRemovePrintLogo.style.display = 'inline-flex';
    }
    toast('Logo da impressão atualizada.');
  }catch(e){ toast(e.message, false); }
});
btnRemovePrintLogo?.addEventListener('click', async ()=>{
  if(!confirm('Remover a logo de impressão desta loja?')) return;
  try{
    await api('delete_print_logo', {});
    printLogoPreview.src = 'https://via.placeholder.com/220x90?text=Sem+Logo';
    btnRemovePrintLogo.style.display = 'none';
    printLogoFile.value = '';
    toast('Logo removida.');
  }catch(e){ toast(e.message, false); }
});

/* --- FUNÇÃO DE RENDERIZAR ATUALIZADA --- */
function renderServicosPadrao(items){
  const box = servicosPadraoList;
  if (!box) return;
  
  if (!items || !items.length){
    box.innerHTML = `<div style="grid-column: 1 / -1; text-align:center; padding:20px; color:#999; background:#f9f9f9; border-radius:12px; border:1px dashed #ccc;">
        <i class="fa-solid fa-box-open" style="font-size:24px; margin-bottom:10px; display:block;"></i>
        Nenhum serviço cadastrado ainda.
    </div>`;
    return;
  }

  // Gera os Cards Modernos
  box.innerHTML = items.map(s => `
    <div class="service-card servico-item" data-id="${s.id}">
      
      <div style="flex-grow:1;">
        <input type="text" class="service-input srv-nome" 
               value="${(s.nome || '').replace(/"/g,'&quot;')}" 
               placeholder="Nome do serviço...">
      </div>

      <div style="display:flex; align-items:center; gap:15px;">
        
        <label class="switch-wrapper" title="${s.ativo ? 'Ativo' : 'Inativo'}">
          <input type="checkbox" class="srv-ativo" ${s.ativo ? 'checked' : ''}>
          <span class="slider-toggle"></span>
        </label>

        <div class="action-group">
            <button type="button" class="btn-icon-circle save btnSalvarServicoPadrao" title="Salvar Alterações">
                <i class="fa-solid fa-check"></i>
            </button>

            <button type="button" class="btn-icon-circle del btnRemoverServicoPadrao" title="Excluir Serviço">
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>

      </div>
    </div>
  `).join('');
}

async function loadServicosPadrao(){
  if (!servicosPadraoList) return;
  try{ const r = await api('list_servicos_padrao', {}); renderServicosPadrao(r.items || []); }
  catch(e){ servicosPadraoList.innerHTML = `<div class="row"><span class="muted">Erro ao carregar serviços.</span></div>`; }
}
async function salvarServicoPadrao(row){
  if (!row) return;
  const id    = Number(row.dataset.id || 0);
  const nome  = row.querySelector('.srv-nome')?.value.trim() || '';
  const ativo = row.querySelector('.srv-ativo')?.checked ? 1 : 0;
  if (!nome){ toast('Informe o nome do serviço.', false); return; }
  try{ await api('save_servico_padrao', { id, nome, ativo }); toast('Serviço salvo.'); await loadServicosPadrao(); }
  catch(e){ toast(e.message || 'Erro ao salvar serviço.', false); }
}
async function removerServicoPadrao(row){
  if (!row) return;
  const id = Number(row.dataset.id || 0);
  if (!id){ row.remove(); return; }
  if (!confirm('Remover este serviço da lista?')) return;
  try{ await api('delete_servico_padrao', { id }); toast('Serviço removido.'); await loadServicosPadrao(); }
  catch(e){ toast(e.message || 'Erro ao remover serviço.', false); }
}
/* --- BOTÃO ADICIONAR ATUALIZADO --- */
btnAddServicoPadrao?.addEventListener('click', () => {
  if (!servicosPadraoList) return;
  
  // Limpa mensagem de "Nenhum serviço" se existir
  if(servicosPadraoList.innerText.includes('Nenhum serviço')){
      servicosPadraoList.innerHTML = '';
  }

  const div = document.createElement('div');
  div.className = 'service-card servico-item'; // Classes do novo design
  div.dataset.id = '0';
  
  // HTML idêntico ao render
  div.innerHTML = `
      <div style="flex-grow:1;">
        <input type="text" class="service-input srv-nome" value="" placeholder="Digite o nome do novo serviço...">
      </div>
      
      <div style="display:flex; align-items:center; gap:15px;">
        <label class="switch-wrapper">
            <input type="checkbox" class="srv-ativo" checked>
            <span class="slider-toggle"></span>
        </label>

        <div class="action-group">
            <button type="button" class="btn-icon-circle save btnSalvarServicoPadrao" title="Salvar">
                <i class="fa-solid fa-check"></i>
            </button>
            <button type="button" class="btn-icon-circle del btnRemoverServicoPadrao" title="Cancelar/Excluir">
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>
      </div>
  `;
  
  // Adiciona no topo com animação suave se quiser, ou apenas prepend
  servicosPadraoList.prepend(div);
  
  // Foca no input para digitar logo
  const input = div.querySelector('.srv-nome');
  input.focus();
});
servicosPadraoList?.addEventListener('click', (e) => {
  const row = e.target.closest('.servico-item');
  if (!row) return;
  if (e.target.closest('.btnSalvarServicoPadrao')){ salvarServicoPadrao(row); return; }
  if (e.target.closest('.btnRemoverServicoPadrao')){ removerServicoPadrao(row); return; }
});

function renderSessions(list){
  if(!sessList) return;
  if(!list.length){ sessList.innerHTML = '<div class="row"><span class="muted">Nenhuma sessão.</span></div>'; return; }
  sessList.innerHTML = list.map(s=>`
    <div class="row between" data-id="${s.id}">
      <div>
        <div><b>${s.device||'Dispositivo'}</b> <span class="muted">(${s.ip || '—'})</span></div>
        <div class="muted small">Último acesso: ${s.last_seen || '—'}</div>
      </div>
      <div class="actions">
        <button class="btn danger" data-logout="${s.id}"><i class="fa-solid fa-xmark"></i></button>
      </div>
    </div>
  `).join('');
}
sessList?.addEventListener('click', async (e)=>{
  const btn = e.target.closest('[data-logout]'); if(!btn) return;
  const id = Number(btn.dataset.logout);
  try{ await api('logout_session', { id }); const r = await api('list_sessions', {}); renderSessions(r.items||[]); toast('Sessão encerrada.'); }
  catch(err){ toast(err.message,false); }
});
btnLogoutAll?.addEventListener('click', async ()=>{
  if(!confirm('Encerrar TODAS as sessões?')) return;
  try{ await api('logout_all', {}); renderSessions([]); toast('Todas as sessões foram encerradas.'); }
  catch(err){ toast(err.message,false); }
});

btnSenha?.addEventListener('click', async ()=>{
  const atual = pwdAtual.value, nova = pwdNova.value, conf = pwdConf.value;
  if(!nova || nova.length<6) return toast('Nova senha deve ter pelo menos 6 caracteres.', false);
  if(nova!==conf) return toast('Confirmação não confere.', false);
  try{ await api('change_password', { atual, nova }); pwdAtual.value=''; pwdNova.value=''; pwdConf.value=''; toast('Senha atualizada.'); }
  catch(err){ toast(err.message,false); }
});
btnContatos?.addEventListener('click', async ()=>{
  try{ await api('update_contacts', { email: email.value.trim(), telefone: telefone.value.trim() }); toast('Contatos atualizados.'); }
  catch(err){ toast(err.message,false); }
});

btnPerfil?.addEventListener('click', async ()=>{
  try{ await api('update_profile', { nome: nome.value.trim(), handle: handle.value.trim() }); toast('Perfil atualizado.'); }
  catch(err){ toast(err.message,false); }
});
btnAvatar?.addEventListener('click', async ()=>{
  const f = avatarFile.files[0]; if(!f) return toast('Selecione uma imagem.', false);
  const fd = new FormData(); fd.append('file', f);
  try{ const r = await api('upload_avatar', fd, true); if(r.url) avatarPreview.src = r.url; toast('Foto atualizada.'); }
  catch(err){ toast(err.message,false); }
});

function renderPayMethods(items){
  if(!payMethods) return;
  if(!items.length){ payMethods.innerHTML = '<div class="row"><span class="muted">Nenhum método cadastrado.</span></div>'; return; }
  payMethods.innerHTML = items.map(m=>`
    <div class="row between" data-id="${m.id}">
      <div>${m.brand||'Cartão'} — ${maskCard(m.last4||'0000')}</div>
      <div class="actions">
        <button class="btn outline" data-def="${m.id}">Tornar padrão</button>
        <button class="btn danger" data-del="${m.id}"><i class="fa-solid fa-trash"></i></button>
      </div>
    </div>
  `).join('');
}
function renderInvoices(items){
  if(!invoices) return;
  if(!items.length){ invoices.innerHTML = '<div class="row"><span class="muted">Sem faturas.</span></div>'; return; }
  invoices.innerHTML = items.map(i=>`
    <div class="row between">
      <div><div><b>${i.descricao||'Fatura'}</b></div><div class="muted small">${i.data||'—'}</div></div>
      <div><b>${i.total||'R$ 0,00'}</b></div>
    </div>
  `).join('');
}
payMethods?.addEventListener('click', async (e)=>{
  const del = e.target.closest('[data-del]'); const def = e.target.closest('[data-def]');
  if(del){
    const id = Number(del.dataset.del);
    if(!confirm('Remover este cartão?')) return;
    try{ await api('delete_pay_method', { id }); const r = await api('list_pay', {}); renderPayMethods(r.items||[]); toast('Removido.'); }
    catch(err){ toast(err.message,false); }
  }
  if(def){
    const id = Number(def.dataset.def);
    try{ await api('set_default_pay', { id }); toast('Definido como padrão.'); }
    catch(err){ toast(err.message,false); }
  }
});
btnAddMethod?.addEventListener('click', async ()=>{
  try{ await api('add_pay_method', { brand:'VISA', last4:String(Math.floor(1000+Math.random()*8999)) }); const r = await api('list_pay', {}); renderPayMethods(r.items||[]); toast('Cartão adicionado (mock).'); }
  catch(err){ toast(err.message,false); }
});
btnChangePlan?.addEventListener('click', async ()=>{
  try{ await api('change_plan', { plan:'pro' }); const r = await api('get_all', {}); planName.textContent = r.plan?.name || '—'; planRenova.textContent = 'Renovação: ' + (r.plan?.renova_em || '—'); toast('Plano alterado (mock).'); }
  catch(err){ toast(err.message,false); }
});
btnCancelAuto?.addEventListener('click', async ()=>{
  if(!confirm('Cancelar renovação automática?')) return;
  try{ await api('cancel_auto', {}); toast('Renovação automática cancelada.'); }
  catch(err){ toast(err.message,false); }
});

btnExportar?.addEventListener('click', async ()=>{
  try{
    const r = await api('export_data', {});
    const blob = new Blob([JSON.stringify(r.data,null,2)], {type:'application/json'});
    const url  = URL.createObjectURL(blob);
    const a = document.createElement('a'); a.href=url; a.download='export_config.json'; a.click();
    URL.revokeObjectURL(url);
  }catch(err){ toast(err.message,false); }
});

btnSaveAll?.addEventListener('click', async ()=>{
  try{
    await api('update_contacts', { email:email.value.trim(), telefone:telefone.value.trim() });
    await api('update_profile',  { nome:nome.value.trim(), handle:handle.value.trim() });
    await api('set_msg_templates', {
      pendente:             tpl_pendente.value,
      em_andamento:         tpl_em_andamento.value,
      orcamento:            tpl_orcamento.value,
      aguardando_retirada:  tpl_aguardando_retirada.value,
      concluido:            tpl_concluido.value
    });
    const dias = parseInt(garantiaDias.value, 10);
    await api('set_warranty_term', {
      enabled: garantiaEnabled.checked ? 1 : 0,
      ask_on_complete: garantiaAsk.checked ? 1 : 0,
      dias: isNaN(dias) ? 0 : dias
    });
    await savePrintPrefs();
    toast('Tudo salvo.');
  }catch(err){ toast(err.message,false); }
});

toggleNotify?.addEventListener('change', async (e)=>{
  try{ await api('set_notify_auto', { enabled: e.target.checked ? 1 : 0 }); toast(e.target.checked ? 'Mensagens automáticas: ligadas.' : 'Mensagens automáticas: desligadas.'); }
  catch(err){ toast(err.message, false); e.target.checked = !e.target.checked; }
});
sidebarOnlyToday?.addEventListener('change', async (e)=>{
  const val = e.target.checked ? 1 : 0;
  try{ await api('set_ui_prefs', { sidebar_only_today: val }); toast(val ? 'Painel: mostrando apenas serviços do dia.' : 'Painel: mostrando serviços de todo o período.'); }
  catch(err){ toast(err.message, false); e.target.checked = !e.target.checked; }
});

// --- NOVO LISTENER: ASSINATURA DO TÉCNICO ---
enableTechSig?.addEventListener('change', async (e)=>{
    const val = e.target.checked ? 1 : 0;
    try { 
        await api('set_ui_prefs', { enable_tech_signature: val }); 
        toast(val ? 'Assinatura do técnico: ativada.' : 'Assinatura do técnico: desativada.'); 
    } catch(err) { 
        toast(err.message, false); 
        e.target.checked = !e.target.checked; 
    }
});
// ----------------------------------------------

function setPill(state){
  // Remove cores antigas
  el.dot?.classList.remove('ok', 'warn', 'bad');
  
  if(!el.text || !el.dot) return;

  if(state === 'connected'){ 
      el.text.textContent = 'Conectado'; 
      el.dot.classList.add('ok'); // Verde
  }
  else if(state === 'pairing'){ 
      el.text.textContent = 'Aguardando leitura'; 
      el.dot.classList.add('warn'); // Amarelo
  }
  else if(state === 'connecting'){ 
      el.text.textContent = 'Conectando…'; 
      el.dot.classList.add('warn'); // Amarelo
  }
  else { 
      el.text.textContent = 'Desconectado'; 
      el.dot.classList.add('bad'); // Vermelho
  }
}
async function loadWAStatus(){
  try{
    const r = await api('wa_status');
    setPill(r.state || 'disconnected');
    el.me.textContent = r.me ? ('Conectado como: '+r.me) : '';
    el.qrBox.style.display = (r.state==='connected') ? 'none' : 'block';
    if(r.state!=='connected'){ await generateWAQr({ retries: 24, intervalMs: 1000 }); }
  }catch(e){ setPill('disconnected'); el.me.textContent = ''; el.qrBox.style.display = 'block'; }
}
async function generateWAQr(opts={}){
  const retries = opts.retries ?? 18;
  const intervalMs = opts.intervalMs ?? 1200;
  const qrCanvas = $('waQrCanvas');
  el.qrImg.style.display='none'; el.qrImg.removeAttribute('src');
  if(qrCanvas){ qrCanvas.style.display='none'; qrCanvas.innerHTML=''; }
  el.qrLoading.style.display='block'; el.qrLoading.textContent = 'Gerando QR…';

  const tryPngOnce = () => new Promise((resolve) => {
    const src = 'includes/config_api.php?action=wa_qr_img&ts=' + Date.now();
    el.qrImg.onload = () => { el.qrImg.style.display='block'; el.qrLoading.style.display='none'; resolve(true); };
    el.qrImg.onerror = () => resolve(false);
    el.qrImg.src = src;
  });

  for(let i=0;i<Math.min(retries,3);i++){ const ok = await tryPngOnce(); if(ok) return; el.qrLoading.textContent = 'Aguardando QR do serviço…'; await new Promise(r=>setTimeout(r, intervalMs)); }
  for(let i=0;i<retries;i++){
    try{
      const resp = await fetch('includes/config_api.php?action=wa_qr_text&ts='+Date.now());
      if (resp.status === 204) { el.qrLoading.style.display='none'; el.qrImg.style.display='none'; if(qrCanvas) qrCanvas.style.display='none'; return; }
      if (resp.ok) {
        const data = await resp.json();
        if (data && data.qr) {
          if (qrCanvas) {
            qrCanvas.style.display='block'; el.qrLoading.style.display='none';
            new QRCode(qrCanvas, { text: data.qr, width: 300, height: 300, correctLevel: QRCode.CorrectLevel.M });
            return;
          }
        }
      }
    }catch(_e){}
    el.qrLoading.textContent = 'Aguardando QR do serviço…';
    await new Promise(r=>setTimeout(r, intervalMs));
  }
  el.qrLoading.textContent = 'QR ainda indisponível. Use “Reconectar” ou “Desconectar”.';
}
el.btnRefresh?.addEventListener('click', loadWAStatus);
el.btnReconnect?.addEventListener('click', async ()=>{
  try{ await api('wa_reconnect'); toast('Reiniciando sessão…'); setPill('connecting'); el.me.textContent=''; el.qrBox.style.display='block'; await generateWAQr({ retries: 24, intervalMs: 1000 }); }
  catch(e){ toast(e.message,false); }
});
el.btnLogout?.addEventListener('click', async ()=>{
  if(!confirm('Desconectar este WhatsApp e gerar um novo QR?')) return;
  try{ await api('wa_reset_auth'); toast('Sessão zerada. Gerando novo QR…'); setPill('connecting'); el.me.textContent=''; el.qrBox.style.display='block'; await generateWAQr({ retries: 30, intervalMs: 1000 }); }
  catch(e){ toast(e.message,false); }
});
el.btnGen?.addEventListener('click', ()=>{ generateWAQr({ retries: 24, intervalMs: 1000 }); });

setInterval(()=> refreshAll({silent:true}), 6000);
</script>
<style>
/* =========================================================
   FIX DE TEMA DARK (INTEGRAÇÃO COM THEME.CSS)
   Força o uso das variáveis --bg, --card, --text, etc.
   ========================================================= */

/* 1. Reset Global da Página de Configuração */
.config-page, 
.config-layout, 
.config-sidebar, 
.config-content-area {
    background-color: var(--bg) !important;
    color: var(--text) !important;
}

/* 2. Cards e Containers (Elimina o fundo branco hardcoded) */
/* O seletor div[style*="background..."] pega os estilos inline do PHP */
div[style*="background: #fff"], 
div[style*="background-color: #fff"],
.wa-status-box, 
.wa-qr-wrapper, 
.vars-box, 
.bottom-action-bar, 
.service-card, 
.logo-placeholder-box, 
#planBox, 
#invoices > div, 
#payMethods > div,
.tab-pane > section > div {
    background-color: var(--card) !important;
    border: 1px solid var(--border) !important;
    color: var(--text) !important;
    box-shadow: none !important; /* Remove sombras que criam bordas brancas */
    border-radius: 16px !important;
}

/* 3. Correção de Títulos e Textos (Estavam ficando pretos/invisíveis) */
h1, h2, h3, h4, h5, 
.print-title, 
.print-label, 
label, 
strong,
.status-title,
#planName,
#waStatusText {
    color: var(--text) !important;
}

/* Textos secundários */
p, 
.muted, 
.print-warning, 
.status-subtitle, 
.help, 
small,
div[style*="color: #777"] {
    color: var(--text-muted) !important;
}

/* 4. Inputs, Selects e Textareas (Crítico para visibilidade) */
input:not([type="checkbox"]):not([type="radio"]), 
select, 
textarea, 
.gray-input, 
.gray-textarea, 
.service-input,
#nome,
#handle {
    background-color: var(--input-bg) !important;
    color: var(--input-text) !important;
    border: 1px solid var(--input-border) !important;
    outline: none !important;
}

/* Remove o fundo azul/amarelo do autocompletar do Chrome */
input:-webkit-autofill,
input:-webkit-autofill:hover, 
input:-webkit-autofill:focus, 
input:-webkit-autofill:active {
    -webkit-box-shadow: 0 0 0 30px var(--input-bg) inset !important;
    -webkit-text-fill-color: var(--input-text) !important;
    transition: background-color 5000s ease-in-out 0s;
}

::placeholder {
    color: var(--input-placeholder) !important;
    opacity: 1;
}

/* Seta do Select (ficava preta no fundo escuro) */
select {
    background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23aeb4bf' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e") !important;
    background-repeat: no-repeat !important;
    background-position: right 10px center !important;
    background-size: 16px !important;
}

/* 5. Correção Específica: Grupo do Input @Handle */
/* O container ao redor do input */
#tab-perfil div[style*="border: 1px solid"] {
    border-color: var(--input-border) !important;
    background-color: var(--input-bg) !important;
}
/* O quadradinho com o "@" */
#tab-perfil div[style*="background-color: #e9ecef"] {
    background-color: var(--bg-soft) !important;
    border-right: 1px solid var(--border) !important;
    color: var(--text-muted) !important;
}
/* O input transparente em si */
#handle {
    background-color: transparent !important;
    border: none !important;
}

/* 6. Menu Lateral */
.menu-btn {
    background-color: transparent;
    color: var(--text-muted);
    border: 1px solid transparent;
}
.menu-btn svg {
    fill: currentColor;
}
.menu-btn:hover {
    background-color: var(--hover);
    color: var(--text);
}
.menu-btn.active {
    background-color: color-mix(in srgb, var(--primary) 15%, transparent) !important;
    color: var(--primary) !important;
    font-weight: 600;
}

/* 7. Botões e Ações */
.btn-rounded {
    background-color: var(--bg-elev) !important;
    color: var(--text) !important;
    border: 1px solid var(--border) !important;
}
.btn-rounded:hover {
    background-color: var(--hover) !important;
    border-color: var(--text-muted) !important;
}
.btn-icon-circle {
    color: var(--text-muted);
}
.btn-icon-circle:hover {
    background-color: var(--bg-soft);
    color: var(--primary);
}

/* 8. Toggle Switch */
.slider-toggle {
    background-color: var(--input-border);
}
input:checked + .slider-toggle {
    background-color: var(--success);
}

/* 9. Box de Dicas (Azul) - CORRIGIDO AQUI */
.tips-box {
    background-color: color-mix(in srgb, var(--primary) 10%, transparent) !important;
    border: 1px solid color-mix(in srgb, var(--primary) 20%, transparent) !important;
    color: var(--text) !important; /* Adicionado para forçar texto claro */
}
.tips-title { color: var(--primary) !important; }
.tips-list li::before { color: var(--primary) !important; }

/* 10. Divisórias (HR) */
hr {
    border-top-color: var(--border) !important;
}
.menu-btn{
    border: 1px solid #38bdf8 !important;
}
</style>
</body>
</html>