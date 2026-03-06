<?php
// panicfull.php

// 1) Segurança & sessão
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/mysqli.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

if (function_exists('init_session')) {
    init_session();
} else {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

if (!function_exists('require_auth') || !function_exists('require_tenant')) {
    http_response_code(500);
    echo 'auth_guard.php incompleto para uso em panicfull.php.';
    exit;
}

$user_id   = require_auth();
$tenant_id = require_tenant();
$shop_id   = function_exists('current_shop_id') ? current_shop_id() : null;

// usado pela navbar
$pagina = 'panicfull';

// ---------- HELPERS DE LÓGICA (AVANÇADOS) ----------

/** Normaliza string para comparação (remove símbolos) */
function normaliza_chave(string $s): string {
    $s = mb_strtolower($s, 'UTF-8');
    return preg_replace('/[^a-z0-9]+/u', '', $s);
}

/** Define se uma chave é genérica demais (vale menos pontos) */
function is_generico(string $chave): bool {
    $k = normaliza_chave($chave);
    $genericos = [
        'aoppanic', 'kernelpanic', 'paniccpu', 'watchdogtimeout', 
        'userspacewatchdog', 'panic', 'smcpanic', 'checkinterrupts',
        'excguard', 'excresource', 'resetcount', 'bugtype', 'fullpanic'
    ];
    if (in_array($k, $genericos)) return true;
    if (str_starts_with($k, 'paniccpu')) return true;
    return false;
}

/** Identifica nome comercial do iPhone pelo ID */
function iphone_nome_por_identifier(string $id): string {
    static $map = [
        'iPhone8,4'=>'iPhone SE (1ª)', 'iPhone9,1'=>'iPhone 7', 'iPhone9,2'=>'iPhone 7 Plus',
        'iPhone9,3'=>'iPhone 7', 'iPhone9,4'=>'iPhone 7 Plus', 'iPhone10,1'=>'iPhone 8',
        'iPhone10,2'=>'iPhone 8 Plus', 'iPhone10,3'=>'iPhone X', 'iPhone10,4'=>'iPhone 8',
        'iPhone10,5'=>'iPhone 8 Plus', 'iPhone10,6'=>'iPhone X', 'iPhone11,2'=>'iPhone XS',
        'iPhone11,4'=>'iPhone XS Max', 'iPhone11,6'=>'iPhone XS Max', 'iPhone11,8'=>'iPhone XR',
        'iPhone12,1'=>'iPhone 11', 'iPhone12,3'=>'iPhone 11 Pro', 'iPhone12,5'=>'iPhone 11 Pro Max',
        'iPhone12,8'=>'iPhone SE (2ª)', 'iPhone13,1'=>'iPhone 12 mini', 'iPhone13,2'=>'iPhone 12',
        'iPhone13,3'=>'iPhone 12 Pro', 'iPhone13,4'=>'iPhone 12 Pro Max', 'iPhone14,4'=>'iPhone 13 mini',
        'iPhone14,5'=>'iPhone 13', 'iPhone14,2'=>'iPhone 13 Pro', 'iPhone14,3'=>'iPhone 13 Pro Max',
        'iPhone14,6'=>'iPhone SE (3ª)', 'iPhone14,7'=>'iPhone 14', 'iPhone14,8'=>'iPhone 14 Plus',
        'iPhone15,2'=>'iPhone 14 Pro', 'iPhone15,3'=>'iPhone 14 Pro Max', 'iPhone15,4'=>'iPhone 15',
        'iPhone15,5'=>'iPhone 15 Plus', 'iPhone16,1'=>'iPhone 15 Pro', 'iPhone16,2'=>'iPhone 15 Pro Max',
        'iPhone17,1'=>'iPhone 16 Pro', 'iPhone17,2'=>'iPhone 16 Pro Max', 'iPhone17,3'=>'iPhone 16',
        'iPhone17,4'=>'iPhone 16 Plus'
    ];
    $id = trim($id);
    return $map[$id] ?? $id;
}

/** * LÓGICA CENTRAL DE PARSE
 * Extrai tudo que é vital do log de texto
 */
function parse_panic_log(string $content): array {
    $data = [
        'product' => '', 'build' => '', 'panic_headline' => '', 
        'missing_sensors' => [], 'bug_type' => '',
        'bus_context' => ['bus'=>'', 'device'=>'', 'func'=>'']
    ];

    // Regex básicas
    if (preg_match('/"product"\s*:\s*"([^"]+)"/i', $content, $m)) $data['product'] = trim($m[1]);
    if (preg_match('/"build"\s*:\s*"([^"]+)"/i', $content, $m)) $data['build'] = trim($m[1]);
    if (preg_match('/"bug_type"\s*:\s*"([^"]+)"/i', $content, $m)) $data['bug_type'] = trim($m[1]);

    // Extração Panic String (Headline Real)
    if (preg_match('/panicString["\s]*:\s*(.*)/i', $content, $m)) {
        $raw = preg_split('/",\s*"/u', $m[1])[0]; // Limpa fim JSON
        $raw = preg_split("/Debugger message:/i", $raw)[0]; // Corta debugger
        $lines = preg_split("/\\\\n|\n/u", $raw);
        foreach($lines as $line) {
            $t = trim($line, " \t\n\r\0\x0B\"'");
            if (strlen($t) > 5) { $data['panic_headline'] = $t; break; }
        }
    }

    // Contexto BUS na Headline (ex: i2c0, spi1)
    if ($data['panic_headline']) {
        $lower = mb_strtolower($data['panic_headline']);
        if (preg_match('/\b(i2c(m)?\d+|spi\d+|uart\d+)\b/u', $lower, $m)) $data['bus_context']['bus'] = $m[1];
        if (preg_match('/::\s*([_a-z0-9]+)/u', $lower, $m)) $data['bus_context']['func'] = $m[1];
        if (preg_match('/device\s+([a-z0-9_]+)/u', $lower, $m)) $data['bus_context']['device'] = $m[1];
    }

    // Extração Missing Sensors (Suporta Hexadecimal e Listas)
    if (preg_match('/Missing\s+sensor(?:\(s\))?\s*:\s*([^\n]+)/i', $content, $m)) {
        $sensorsRaw = preg_replace('/service:.*/i', '', $m[1]); // Remove lixo 'service:...'
        $parts = preg_split('/[\s,]+/u', $sensorsRaw);
        foreach ($parts as $p) {
            $p = trim($p, " \t\n\r\0\x0B.,");
            // Ignora palavras comuns que aparecem na linha mas não são sensores
            if ($p !== '' && !in_array(strtolower($p), ['detected','no','none','0x0'])) {
                $data['missing_sensors'][] = mb_strtolower($p);
            }
        }
    }
    return $data;
}

/**
 * ALGORITMO DE PONTUAÇÃO
 * 1. Missing Sensor (100 pts)
 * 2. Bus Match (80 pts)
 * 3. Headline Text (20-60 pts)
 */
function diagnosticar_panic(array $logData, mysqli $conn): array {
    $matches = [];
    $allPatterns = [];
    
    // Puxa tudo do banco para comparar em memória (rápido e flexível)
    $res = $conn->query("SELECT * FROM panic_padroes");
    while ($row = $res->fetch_assoc()) $allPatterns[] = $row;

    foreach ($allPatterns as $p) {
        $pKey = normaliza_chave($p['chave']);
        $score = 0;
        $reason = '';

        // 1. MISSING SENSORS (Prioridade Máxima)
        foreach ($logData['missing_sensors'] as $sensor) {
            // Match exato (ex: mic1 == mic1)
            if (normaliza_chave($sensor) === $pKey) {
                $score = 100; $reason = 'sensor_exact'; break;
            }
            // Match Hexadecimal (ex: log tem 0x1000, banco tem 0x1000)
            if (str_starts_with($sensor, '0x') && $sensor === strtolower($p['chave'])) {
                $score = 100; $reason = 'sensor_hex'; break;
            }
        }

        // 2. BUS CONTEXT
        if ($score === 0 && !empty($logData['bus_context']['bus'])) {
            if ($pKey === normaliza_chave($logData['bus_context']['bus'])) {
                $score = 80; $reason = 'bus_match';
            }
        }

        // 3. HEADLINE TEXT
        if ($score === 0 && !empty($logData['panic_headline'])) {
            $headlineNorm = normaliza_chave($logData['panic_headline']);
            if (strpos($headlineNorm, $pKey) !== false) {
                if (is_generico($p['chave'])) {
                    $score = 20; $reason = 'headline_generic'; // Match fraco
                } else {
                    $score = 60; $reason = 'headline_specific'; // Match forte
                }
            }
        }

        if ($score > 0) {
            $p['_score'] = $score;
            $p['_reason'] = $reason;
            $matches[] = $p;
        }
    }

    // Ordena: Maior score > Chave mais longa
    usort($matches, function($a, $b) {
        if ($b['_score'] !== $a['_score']) return $b['_score'] <=> $a['_score'];
        return strlen($b['chave']) <=> strlen($a['chave']);
    });

    // Filtro de Ruído: Se tem match bom (>50), remove os genéricos (<30)
    if (!empty($matches) && $matches[0]['_score'] > 50) {
        $matches = array_filter($matches, fn($m) => $m['_score'] > 30);
    }

    // Fallback dinâmico se achar sensor missing mas não tiver no banco
    if (empty($matches) && !empty($logData['missing_sensors'])) {
        $s = $logData['missing_sensors'][0];
        $matches[] = [
            'componente' => 'Sensor Desconhecido: ' . strtoupper($s),
            'categoria'  => 'Missing Sensor',
            'chave'      => $s,
            'causa_provavel' => "O sistema indicou 'Missing sensor: $s', mas não há cadastro detalhado.",
            'testes_sugeridos' => 'Verificar esquema elétrico para este código.',
            'solucao_sugerida' => 'Inspecionar linha ou flex associado.',
            'escopo' => 'geral',
            '_score' => 90
        ];
    }

    return array_values($matches);
}

// ---------- PROCESSAMENTO ----------

$conteudoArquivo = '';
$resultados = [];
$erroUpload = '';
$parsedLog = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $panicTextPosted = trim($_POST['panic_text'] ?? '');
    
    if ($panicTextPosted !== '') {
        $conteudoArquivo = $panicTextPosted;
    } elseif (isset($_FILES['panic_file']) && $_FILES['panic_file']['error'] === UPLOAD_ERR_OK) {
        if ($_FILES['panic_file']['size'] > 2 * 1024 * 1024) {
            $erroUpload = 'Arquivo muito grande (max 2MB).';
        } else {
            $conteudoArquivo = file_get_contents($_FILES['panic_file']['tmp_name']);
        }
    } elseif (isset($_FILES['panic_file']) && $_FILES['panic_file']['name']) {
        $erroUpload = 'Erro no upload: ' . $_FILES['panic_file']['error'];
    }

    if ($conteudoArquivo && !$erroUpload) {
        $parsedLog = parse_panic_log($conteudoArquivo);
        $resultados = diagnosticar_panic($parsedLog, $conn);
        
        // Variaveis de compatibilidade com sua view antiga
        $productName = iphone_nome_por_identifier($parsedLog['product']);
        $productId = $parsedLog['product'];
        $buildValue = $parsedLog['build'];
        $panicHeadline = $parsedLog['panic_headline'];
        $missingSensors = implode(', ', $parsedLog['missing_sensors']);
        $panicCtx = $parsedLog['bus_context'];
        $bugType = $parsedLog['bug_type'];
    }
}
?>
<!doctype html>
<html lang="pt-br" data-theme="dark">
<head>
  <meta charset="utf-8">
  <title>Panic Full – Diagnóstico</title>
  <link rel="icon" href="./images/favicon2.ico" sizes="any">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="stylesheet" href="css/navbar.css">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <script src="js/theme.js"></script>

  <script>
    (function () {
      const STORAGE_KEY = 'theme';
      if (window.V10Theme && typeof window.V10Theme.get === 'function') {
        try { if(window.V10Theme.get()) document.documentElement.setAttribute('data-theme', window.V10Theme.get()); } catch (e) {}
        return;
      }
      function apply(mode) {
        const next = (mode === 'light') ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        try { localStorage.setItem(STORAGE_KEY, next); } catch (e) {}
      }
      const initial = localStorage.getItem(STORAGE_KEY) || 'dark';
      apply(initial);
    })();
  </script>

  <style>
    /* CSS Original preservado + Badges de Score */
    .sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);border:0;}
    .panic-page-wrap{padding:18px 20px 24px;}
    @media (max-width:768px){.panic-page-wrap{padding:10px 10px 18px;}}
    .dashboard-header p{margin-top:6px;font-size:.85rem;color:#cbd5f5;}
    html[data-theme="light"] .dashboard-header h2{color:#0f172a;}
    html[data-theme="light"] .dashboard-header p{color:#4b5563;}
    .panic-upload-card{background-color:#232832;border-radius:12px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.40);border:1px solid #2e343d;margin-bottom:18px;}
    html[data-theme="light"] .panic-upload-card{background-color:#f8f9fc;border-color:rgba(15,23,42,.12);}
    
    .panic-file-pill{position:relative;display:inline-flex;align-items:center;gap:10px;padding:8px 14px;border-radius:999px;border:1px solid #2e343d;background:#1f2329;cursor:pointer;}
    .panic-file-main{font-size:.8rem;font-weight:600;color:#e5e7eb;}
    .panic-file-sub{font-size:.7rem;color:#9ca3af;}
    html[data-theme="light"] .panic-file-pill{background:#eef1f6;border-color:rgba(15,23,42,.18);color:#0f172a;}
    html[data-theme="light"] .panic-file-main{color:#0f172a;}

    .btn-primary{background-color:#4db3ff;border:none;color:#fff;font-size:.8rem;padding:8px 18px;border-radius:999px;cursor:pointer;font-weight:600;}
    
    .panic-meta{font-size:.75rem;color:#cbd5f5;word-break:break-all;}
    .panic-meta strong{color:#fff;}
    html[data-theme="light"] .panic-meta{color:#4b5563;}
    html[data-theme="light"] .panic-meta strong{color:#111827;}

    .panic-log-preview{margin-top:10px;background:#111419;border-radius:10px;padding:10px;font-family:monospace;font-size:.68rem;max-height:260px;overflow:auto;border:1px solid #2e343d;color:#e5e7eb;white-space:pre-wrap;}
    html[data-theme="light"] .panic-log-preview{background:#fff;border-color:#d1d5db;color:#111827;}
    
    .panic-mode-btn{border-radius:999px;border:1px solid #2e343d;background:#111419;color:#e5e7eb;font-size:.75rem;padding:6px 12px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;}
    .panic-mode-btn.is-active{background:#4db3ff;border-color:#4db3ff;color:#0f172a;}
    html[data-theme="light"] .panic-mode-btn{background:#eef1f6;color:#111827;}

    /* Badges de Certeza */
    .score-badge { font-size: 0.65rem; padding: 2px 6px; border-radius: 4px; font-weight: bold; text-transform: uppercase; float: right; }
    .score-high { background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid #10b981; }
    .score-med { background: rgba(251, 191, 36, 0.2); color: #fbbf24; border: 1px solid #f59e0b; }
    .score-low { background: rgba(59, 130, 246, 0.2); color: #60a5fa; border: 1px solid #3b82f6; }
  </style>
</head>
<body>
<?php if (file_exists(__DIR__ . '/includes/navbar.php')) require __DIR__ . '/includes/navbar.php'; ?>

<div class="content">
  <div class="panic-page-wrap">

    <div class="dashboard-header">
      <h2>Leitor de Panic Full</h2>
      <p>Diagnóstico inteligente: Prioriza <code>Missing Sensors</code> > <code>I2C Bus</code> > <code>Panic String</code>.</p>
    </div>

    <div class="panic-upload-card">
      <form method="post" enctype="multipart/form-data">
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:15px;">
           <button type="button" class="panic-mode-btn is-active" data-mode="file"><i class="fa-solid fa-file-arrow-up"></i> Arquivo</button>
           <button type="button" class="panic-mode-btn" data-mode="paste"><i class="fa-solid fa-clipboard"></i> Colar texto</button>
        </div>

        <div id="panic-input-file">
          <div style="display:flex; gap:12px; flex-wrap:wrap;">
            <label class="panic-file-pill">
               <div><div class="panic-file-main">Selecionar .ips ou .log</div><div class="panic-file-sub">até 2 MB</div></div>
               <input type="file" name="panic_file" accept=".ips,.log,.txt" style="position:absolute;opacity:0;cursor:pointer;inset:0;">
            </label>
            <button type="submit" class="btn-primary">🔍 Analisar</button>
          </div>
          <div class="panic-hint" style="margin-top:8px;">Ajustes → Privacidade → Análise → Dados de Análise</div>
        </div>

        <div id="panic-input-paste" style="display:none;">
           <textarea name="panic_text" placeholder="Cole o conteúdo do log aqui..." style="width:100%;min-height:150px;border-radius:10px;padding:10px;background:#111419;border:1px solid #2e343d;color:#e5e7eb;font-family:monospace;"></textarea>
           <button type="submit" class="btn-primary" style="margin-top:10px;">🔍 Analisar Texto</button>
        </div>
        
        <?php if ($erroUpload): ?><div class="panic-error"><?= htmlspecialchars($erroUpload) ?></div><?php endif; ?>
      </form>
    </div>

    <?php if ($conteudoArquivo && !$erroUpload): ?>
      <div class="grid-layout">
        
        <div class="main-column">
          <div class="card panic-card blue">
            <h4>Resumo do Log</h4>
            <div class="panic-meta">
              <div><strong>Produto:</strong> <?= htmlspecialchars($productName ?: 'Desconhecido') ?> <span style="opacity:.7">(<?= $productId ?>)</span></div>
              <div><strong>Build:</strong> <?= htmlspecialchars($buildValue ?: '-') ?></div>
              <div><strong>Headline:</strong> <?= htmlspecialchars($panicHeadline ?: '-') ?></div>
              
              <?php if (!empty($parsedLog['missing_sensors'])): ?>
                 <div style="margin-top:5px; padding:4px; background:rgba(239,68,68,0.15); border-radius:4px; color:#fca5a5;">
                   <strong>Missing Sensors:</strong> <?= htmlspecialchars(implode(', ', $parsedLog['missing_sensors'])) ?>
                 </div>
              <?php endif; ?>
              
              <?php if (!empty($panicCtx['bus'])): ?>
                 <div><strong>BUS:</strong> <?= htmlspecialchars($panicCtx['bus']) ?></div>
              <?php endif; ?>
            </div>
            
            <div class="panic-log-preview">
                <?= htmlspecialchars(mb_substr($conteudoArquivo, 0, 1500)) . (mb_strlen($conteudoArquivo)>1500?'...':'') ?>
            </div>
          </div>
        </div>

        <div class="side-column">
          <div class="card panic-card cyan">
            <h4>Diagnóstico</h4>
            
            <?php if (empty($resultados)): ?>
               <div class="panic-no-result" style="padding:20px; text-align:center;">
                 <i class="fa-solid fa-microscope" style="font-size:2rem; margin-bottom:10px;"></i><br>
                 Não encontramos um padrão exato na base de dados para este log.<br>
                 <small>Verifique os Missing Sensors manualmente no resumo.</small>
               </div>
            <?php else: ?>
               
               <?php foreach($resultados as $r): ?>
                 <?php 
                    // Definição visual do score
                    $sc = $r['_score'];
                    $badgeClass = ($sc >= 80) ? 'score-high' : (($sc >= 50) ? 'score-med' : 'score-low');
                    $badgeTxt = ($sc >= 80) ? 'Alta Confiança' : (($sc >= 50) ? 'Provável' : 'Possível');
                    
                    // Placeholders
                    $causa = strtr($r['causa_provavel'], ['{{bus}}'=>$panicCtx['bus']??'']);
                 ?>
                 <div style="border-bottom:1px solid #374151; padding-bottom:15px; margin-bottom:15px;">
                    <div style="margin-bottom:6px;">
                       <span class="score-badge <?= $badgeClass ?>"><?= $badgeTxt ?></span>
                       <div class="panic-match-title" style="font-size:1rem;"><?= htmlspecialchars($r['componente']) ?></div>
                       <div class="panic-match-category"><?= htmlspecialchars($r['categoria']) ?></div>
                    </div>
                    
                    <p style="font-size:0.8rem; margin:5px 0;"><strong>Erro:</strong> <?= nl2br(htmlspecialchars($causa)) ?></p>
                    <p style="font-size:0.8rem; margin:5px 0; color:#4db3ff;"><strong>Solução:</strong> <?= nl2br(htmlspecialchars($r['solucao_sugerida'])) ?></p>
                 </div>
               <?php endforeach; ?>

               <button id="btnCopy" class="btn-primary" style="width:100%; justify-content:center; margin-top:10px;">📋 Copiar Resumo</button>
               <script>
                 document.getElementById('btnCopy').onclick = function() {
                    const txt = "Modelo: <?= $productName ?>\nErro: <?= $resultados[0]['componente'] ?>\nSolução: <?= $resultados[0]['solucao_sugerida'] ?>";
                    navigator.clipboard.writeText(txt);
                    this.textContent = "Copiado!";
                    setTimeout(() => this.textContent = "📋 Copiar Resumo", 2000);
                 };
               </script>

            <?php endif; ?>
          </div>
        </div>

      </div>
    <?php endif; ?>

  </div>
</div>

<script>
// Script de Abas (Arquivo vs Colar)
document.addEventListener('DOMContentLoaded', function () {
  const fileBox = document.getElementById('panic-input-file');
  const pasteBox = document.getElementById('panic-input-paste');
  const btns = document.querySelectorAll('.panic-mode-btn');

  btns.forEach(btn => {
    btn.addEventListener('click', () => {
       btns.forEach(b => b.classList.remove('is-active'));
       btn.classList.add('is-active');
       if(btn.dataset.mode === 'file') {
          fileBox.style.display = 'block';
          pasteBox.style.display = 'none';
       } else {
          fileBox.style.display = 'none';
          pasteBox.style.display = 'block';
       }
    });
  });
});
</script>
</body>
</html>