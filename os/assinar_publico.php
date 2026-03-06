<?php
// assinar_publico.php
declare(strict_types=1);

require_once __DIR__ . '/includes/mysqli.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');
date_default_timezone_set('America/Sao_Paulo');

$token = trim((string)($_GET['token'] ?? ''));

if ($token === '') {
    http_response_code(400);
    echo "Link inválido.";
    exit;
}

/* =========================
   1. Mapeamento de Colunas (Evita erro SQL se coluna não existir)
   ========================= */
$validCols = [];
$resCols = $conn->query("SHOW COLUMNS FROM ordens_servico");
if ($resCols) {
    while ($c = $resCols->fetch_assoc()) {
        $validCols[] = $c['Field'];
    }
}

// Monta o SELECT dinâmico baseado no que existe no banco
$extraSelect = "";
// OS
if (in_array('assinatura_path', $validCols)) $extraSelect .= ", o.assinatura_path";
// Garantia (suporta nomes variados para compatibilidade)
if (in_array('assinatura_garantia_path', $validCols)) $extraSelect .= ", o.assinatura_garantia_path";
if (in_array('garantia_assinatura_path', $validCols)) $extraSelect .= ", o.garantia_assinatura_path";

/* =========================
   2. Busca Link + Dados da OS
   ========================= */
$st = $conn->prepare("
    SELECT
        l.id,
        l.tenant_id,
        l.shop_id,
        l.os_id,
        l.tipo,
        l.expires_at,
        l.used_at,
        o.nome,
        o.modelo,
        o.servico
        $extraSelect
    FROM os_signature_links l
    JOIN ordens_servico o ON o.id = l.os_id
    WHERE l.token = ?
    LIMIT 1
");
$st->bind_param("s", $token);
$st->execute();
$row = $st->get_result()->fetch_assoc();
$st->close();

if (!$row) {
    http_response_code(404);
    echo "Link não encontrado.";
    exit;
}

/* =========================
   3. Validações de Uso e Expiração
   ========================= */
if (!empty($row['used_at'])) {
    echo "Este link já foi finalizado e utilizado.";
    exit;
}

$expiresRaw = (string)($row['expires_at'] ?? '');
if ($expiresRaw !== '') {
    try {
        $now = new DateTime('now', new DateTimeZone('America/Sao_Paulo'));
        $exp = new DateTime($expiresRaw, new DateTimeZone('America/Sao_Paulo'));
        if ($now > $exp) {
            echo "Este link expirou.";
            exit;
        }
    } catch (Throwable $e) {
        echo "Este link está inválido.";
        exit;
    }
}

/* =========================
   4. Verifica Configuração de Assinatura do Técnico
   ========================= */
$enableTechSig = 0;
if (!empty($row['tenant_id']) && !empty($row['shop_id'])) {
    $checkTable = $conn->query("SHOW TABLES LIKE 'shop_ui_prefs'");
    if ($checkTable && $checkTable->num_rows > 0) {
        $checkCol = $conn->query("SHOW COLUMNS FROM shop_ui_prefs LIKE 'enable_tech_signature'");
        if ($checkCol && $checkCol->num_rows > 0) {
            $q = $conn->prepare("SELECT enable_tech_signature FROM shop_ui_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1");
            $q->bind_param('ii', $row['tenant_id'], $row['shop_id']);
            $q->execute();
            $q->bind_result($ets);
            if ($q->fetch()) {
                $enableTechSig = (int)$ets;
            }
            $q->close();
        }
    }
}

/* =========================
   5. Define Tipo e Estado Inicial (Lógica Dupla)
   ========================= */
// Normaliza tipo
$tipoRaw = strtolower(trim((string)($row['tipo'] ?? 'os')));
$tipo = ($tipoRaw === 'garantia' || $tipoRaw === 'g' || $tipoRaw === 'gar') ? 'garantia' : 'os';

// Verifica se CLIENTE já assinou (depende do tipo)
$clientSigned = false;

if ($tipo === 'garantia') {
    // Tenta as variações de coluna de garantia
    if (!empty($row['assinatura_garantia_path'])) {
        $clientSigned = true;
    } elseif (!empty($row['garantia_assinatura_path'])) {
        $clientSigned = true;
    }
} else {
    // Tipo OS
    if (!empty($row['assinatura_path'])) {
        $clientSigned = true;
    }
}

// Define o passo atual
$initialStep = 'client';

if ($clientSigned) {
    if ($enableTechSig === 1) {
        // Cliente já assinou + Técnico ativado -> Vai para técnico
        $initialStep = 'tech';
    } else {
        // Cliente já assinou + Técnico desligado -> Já deveria estar closed, exibe mensagem
        echo "Documento já assinado pelo cliente.";
        exit;
    }
}

/* =========================
   6. Variáveis para HTML
   ========================= */
$nome   = htmlspecialchars((string)($row['nome'] ?? ''), ENT_QUOTES, 'UTF-8');
$modelo = htmlspecialchars((string)($row['modelo'] ?? ''), ENT_QUOTES, 'UTF-8');
$serv   = htmlspecialchars((string)($row['servico'] ?? ''), ENT_QUOTES, 'UTF-8');

$osId      = (int)$row['os_id'];
$tipoLabel = $tipo === 'garantia' ? 'Termo de Garantia' : 'Ordem de Serviço';
?>
<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Assinatura • <?= $tipoLabel ?> • OS #<?= $osId ?></title>
<style>
  :root{
    --bg:#0e1117;
    --card:#141922;
    --card2:#1a1f27;
    --txt:#e8edf2;
    --muted:rgba(232,237,242,.78);
    --line:#2b3342;
    --acc:#4db3ff;
    --ok:#43d17c;
  }
  *{box-sizing:border-box}
  body{
    margin:0;
    padding:18px;
    font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,"Helvetica Neue",Arial;
    background:
      radial-gradient(900px 400px at 10% -10%, rgba(77,179,255,.10), transparent 60%),
      radial-gradient(900px 600px at 110% 10%, rgba(67,209,124,.10), transparent 60%),
      var(--bg);
    color:var(--txt);
  }
  .wrap{max-width:760px;margin:0 auto;}
  .card{
    background:linear-gradient(180deg, var(--card), var(--card2));
    border:1px solid var(--line);
    border-radius:16px;
    padding:18px;
    box-shadow: 0 10px 28px rgba(0,0,0,.28);
    transition: border-color 0.3s ease;
  }
  h1{font-size:20px;margin:0 0 6px 0;letter-spacing:.2px;}
  .sub{font-size:12.5px;color:var(--muted);margin-bottom:14px;}
  .info{
    display:flex;gap:12px;flex-wrap:wrap;
    padding:12px;border:1px solid var(--line);
    border-radius:12px;background:rgba(255,255,255,.03);
  }
  .pill{
    display:inline-flex;align-items:center;gap:8px;
    padding:6px 10px;border-radius:999px;font-size:11.5px;
    border:1px solid rgba(255,255,255,.08);
    background:rgba(255,255,255,.04);
  }
  .pill strong{font-weight:700}
  .meta{margin-top:12px;font-size:14px;line-height:1.35;}
  .meta strong{font-size:16px}
  .muted{color:var(--muted)}

  .box{
    margin-top:14px;border-radius:14px;
    border:1px dashed rgba(255,255,255,.18);
    background:linear-gradient(180deg, rgba(255,255,255,.03), rgba(255,255,255,.01));
    padding:12px;
  }
  .canvas-wrap{
    background:#fff;border-radius:10px;overflow:hidden;
    border: 4px solid #38bdf8 !important;
    box-shadow: 0 0 30px rgba(56, 189, 248, 0.3) !important;
    transition: all 0.3s ease;
  }
  
  /* Estilo diferente para etapa do técnico */
  .tech-mode .canvas-wrap {
      border-color: #a78bfa !important; /* Roxo */
      box-shadow: 0 0 30px rgba(167, 139, 250, 0.3) !important;
  }
  
  canvas{
    width:100%;height:240px;display:block;touch-action:none;
  }
  .hint{font-size:11.5px;color:var(--muted);margin-top:8px}

  .row{
    display:flex;gap:10px;justify-content:space-between;
    align-items:center;margin-top:12px;flex-wrap:wrap;
  }
  .left-actions{display:flex;gap:8px;flex-wrap:wrap;}
  button{
    border-radius:10px;padding:10px 12px;
    border:1px solid var(--line);
    background:#202633;color:var(--txt);
    font-weight:650;cursor:pointer;transition:.15s ease;
  }
  button:hover{transform: translateY(-1px); border-color: rgba(77,179,255,.35)}
  button:active{transform: translateY(0)}
  button.primary{
    background: linear-gradient(135deg, rgba(77,179,255,.16), rgba(77,179,255,.04));
    border-color: rgba(77,179,255,.55);
  }
  button.success{
    background: linear-gradient(135deg, rgba(67,209,124,.18), rgba(67,209,124,.05));
    border-color: rgba(67,209,124,.55);
  }
  button[disabled]{opacity:.55;cursor:not-allowed;transform:none !important;}

  .msg{margin-top:10px;font-size:12.5px;color:var(--muted);min-height:18px;}
  .ok{color: #bff3d4;}
  .err{color: #ffb3b3;}

@media (max-width: 1024px) and (orientation: landscape) {
  body{ padding: 10px; }
  .wrap{ max-width: none; width: 100%; margin: 0 auto; }
  .card{ padding: 14px; }
  h1{ font-size: 18px; }
  .sub{ margin-bottom: 10px; }
  .info{ padding: 10px; gap: 8px; }
  .pill{ font-size: 10.5px; padding: 5px 8px; }
  .meta{ margin-top: 10px; }
  .box{ margin-top: 10px; padding: 10px; }
  canvas{ width: 100%; height: clamp(180px, 45vh, 280px); }
  .row{ gap: 8px; }
  button{ padding: 9px 11px; }
}
</style>
</head>
<body>
<div class="wrap">
  <div class="card" id="mainCard">
    <h1 id="titleLabel">Assinatura do Cliente</h1>
    <div class="sub"><?= $tipoLabel ?> • OS #<?= $osId ?></div>

    <div class="info">
      <span class="pill"><strong><?= $tipoLabel ?></strong></span>
      <span class="pill">ID: <strong>#<?= $osId ?></strong></span>
      <?php if ($expiresRaw !== ''): ?>
        <span class="pill">Expira em: <strong><?= htmlspecialchars($expiresRaw, ENT_QUOTES, 'UTF-8') ?></strong></span>
      <?php endif; ?>
    </div>

    <div class="meta">
      <strong><?= $nome ?></strong><br>
      <span class="muted"><?= $modelo ?><?= ($modelo && $serv) ? ' • ' : '' ?><?= $serv ?></span>
    </div>

    <div class="box">
      <div class="canvas-wrap">
        <canvas id="sign"></canvas>
      </div>
      <div class="hint" id="hintLabel">Assine dentro da área branca. Use o dedo ou mouse.</div>
    </div>

    <div class="row">
      <div class="left-actions">
        <button id="clear">Limpar</button>
        <button id="undo">Desfazer último traço</button>
      </div>
      <div class="right-actions">
        <button class="primary" id="save">Salvar assinatura</button>
      </div>
    </div>

    <div id="msg" class="msg"></div>
  </div>
</div>

<script>
/* ========================
   CONFIGURAÇÃO DINÂMICA
   ======================== */
const HAS_TECH_SIG = <?= $enableTechSig === 1 ? 'true' : 'false' ?>;
let currentStep = '<?= $initialStep ?>'; // Estado inicial (client ou tech)

const canvas = document.getElementById('sign');
const ctx = canvas.getContext('2d', { willReadFrequently: false });

let drawing = false;
let strokes = [];
let current = null;

const PEN = { width: 5.2, color: '#0f172a' };

function setPen(){
  ctx.lineCap = 'round';
  ctx.lineJoin = 'round';
  ctx.lineWidth = PEN.width;
  ctx.strokeStyle = PEN.color;
}

function resize(){
  const dpr = window.devicePixelRatio || 1;
  const w = canvas.clientWidth;
  const h = canvas.clientHeight;

  canvas.width  = Math.max(1, Math.floor(w * dpr));
  canvas.height = Math.max(1, Math.floor(h * dpr));

  ctx.setTransform(1,0,0,1,0,0);
  ctx.scale(dpr, dpr);

  setPen();
  redraw();
}

function pos(e){
  const r = canvas.getBoundingClientRect();
  return { x: e.clientX - r.left, y: e.clientY - r.top };
}

function drawStroke(pts){
  if (!pts || pts.length < 2) return;

  setPen();
  ctx.beginPath();
  ctx.moveTo(pts[0].x, pts[0].y);

  for (let i = 1; i < pts.length - 1; i++){
    const p = pts[i];
    const n = pts[i+1];
    ctx.quadraticCurveTo(p.x, p.y, (p.x + n.x)/2, (p.y + n.y)/2);
  }

  const last = pts[pts.length - 1];
  ctx.lineTo(last.x, last.y);
  ctx.stroke();
}

function redraw(){
  ctx.clearRect(0, 0, canvas.clientWidth, canvas.clientHeight);
  for (const s of strokes) drawStroke(s);
  if (current && drawing) drawStroke(current);
}

// Event Listeners de Desenho
canvas.addEventListener('pointerdown', e => {
  if(currentStep === 'done') return;
  drawing = true;
  current = [pos(e)];
  strokes.push(current);
  canvas.setPointerCapture(e.pointerId);
  redraw();
});

canvas.addEventListener('pointermove', e => {
  if (!drawing || !current) return;
  const p = pos(e);
  const last = current[current.length - 1];
  const dx = p.x - last.x;
  const dy = p.y - last.y;
  if ((dx*dx + dy*dy) < 1.2) return;
  current.push(p);
  redraw();
});

function endPointer(e){
  drawing = false;
  current = null;
  redraw();
  try { canvas.releasePointerCapture(e.pointerId); } catch(_) {}
}

canvas.addEventListener('pointerup', endPointer);
canvas.addEventListener('pointercancel', endPointer);
canvas.addEventListener('pointerleave', () => {
  if(drawing){ drawing = false; current = null; redraw(); }
});

// Ações de Botões
document.getElementById('clear').onclick = () => {
  strokes = [];
  current = null;
  redraw();
  setMessage('');
};

document.getElementById('undo').onclick = () => {
  strokes.pop();
  redraw();
  setMessage('');
};

const msgEl = document.getElementById('msg');
function setMessage(text, cls=''){
  msgEl.className = 'msg ' + cls;
  msgEl.textContent = text || '';
}

const saveBtn = document.getElementById('save');
const titleLabel = document.getElementById('titleLabel');
const mainCard = document.getElementById('mainCard');

// Inicializa UI baseado no estado do PHP
function initUI() {
    if (currentStep === 'tech') {
        titleLabel.innerText = "Assinatura do Técnico";
        titleLabel.style.color = "#a78bfa";
        mainCard.classList.add('tech-mode');
        saveBtn.innerText = "Salvar e Finalizar";
        setMessage('Cliente já assinou. Aguardando assinatura do técnico.', 'ok');
    }
}

function hasSignature(){
  return strokes.some(s => s && s.length >= 2);
}

saveBtn.onclick = async () => {
  if (!hasSignature()){
    alert('Por favor, assine antes de continuar.');
    return;
  }

  // 1. Prepara para salvar
  saveBtn.disabled = true;
  const roleText = currentStep === 'client' ? 'do Cliente' : 'do Técnico';
  setMessage(`Salvando assinatura ${roleText}...`, '');

  const dataUrl = canvas.toDataURL('image/png');

  const body = new URLSearchParams({
    os_id: <?= json_encode((string)$osId) ?>,
    token: <?= json_encode($token) ?>,
    tipo: <?= json_encode($tipo) ?>,
    data: dataUrl,
    role: currentStep // Enviamos qual assinatura é (client ou tech)
  });

  const endpoint = <?= json_encode(
    $tipo === 'garantia'
      ? 'includes/salvar_assinatura_garantia.php'
      : 'includes/salvar_assinatura_os.php'
  ) ?>;

  try {
    const r = await fetch(endpoint, {
      method: 'POST',
      headers: {'Content-Type':'application/x-www-form-urlencoded'},
      body
    });

    const j = await r.json().catch(() => null);

    if (!r.ok || !j || j.ok === false){
      const err = j?.msg || j?.error || 'Erro ao salvar.';
      setMessage(err, 'err');
      alert(err);
      saveBtn.disabled = false;
      return;
    }

    // --- SUCESSO ---

    if (currentStep === 'client' && HAS_TECH_SIG) {
        // Transição para Etapa 2: Técnico
        currentStep = 'tech';
        
        // Limpa a tela
        strokes = [];
        current = null;
        redraw();
        
        // Atualiza UI para modo técnico
        initUI();
        
        // Mensagem de transição
        setMessage('Assinatura do Cliente salva! Agora, assinatura do TÉCNICO.', 'ok');
        saveBtn.disabled = false; // Reabilita botão
        
        // Pequeno delay para usuário notar a mudança
        setTimeout(() => {
            alert('Assinatura do cliente registrada.\nAgora solicite a assinatura do técnico/responsável.');
        }, 100);

    } else {
        // Finaliza tudo (ou porque só tinha cliente, ou porque técnico acabou de assinar)
        currentStep = 'done';
        setMessage('Processo finalizado com sucesso. Pode fechar esta página.', 'ok');
        
        saveBtn.textContent = 'Finalizado';
        saveBtn.classList.remove('primary');
        saveBtn.classList.add('success');
        
        // Desabilita tudo
        saveBtn.disabled = true;
        document.getElementById('clear').disabled = true;
        document.getElementById('undo').disabled = true;
    }

  } catch (e){
    setMessage('Falha de conexão ao salvar.', 'err');
    alert('Falha de conexão ao salvar.');
    saveBtn.disabled = false;
  }
};

window.addEventListener('load', () => {
    resize();
    initUI(); // Configura interface inicial
});
window.addEventListener('resize', resize);
</script>
</body>
</html>