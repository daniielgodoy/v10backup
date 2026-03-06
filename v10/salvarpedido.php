<?php
header("Content-Type: application/json; charset=utf-8");

// === Conexão ===
$mysqli = new mysqli("localhost", "root", "", "v10");
if ($mysqli->connect_error) {
    echo json_encode(["sucesso" => false, "erro" => "Falha na conexão"]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);

    $cliente_id = isset($data["cliente_id"]) ? intval($data["cliente_id"]) : null;
    $itens      = $data["itens"] ?? [];

    if (!$cliente_id || !is_array($itens) || !count($itens)) {
        http_response_code(400);
        echo json_encode(["sucesso" => false, "erro" => "Dados inválidos"]);
        exit;
    }

    // Buscar cliente (nome/numero) para o PDF
    $stmt = $mysqli->prepare("SELECT nome, numero FROM clientes WHERE id = ?");
    $stmt->bind_param("i", $cliente_id);
    $stmt->execute();
    $cli = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$cli) {
        http_response_code(400);
        echo json_encode(["sucesso" => false, "erro" => "Cliente não encontrado"]);
        exit;
    }
    $cliente_nome   = $cli["nome"];
    $cliente_numero = $cli["numero"];

    // === Transação: cria pedido + itens ===
    $mysqli->begin_transaction();
    try {
        // 1) criar pedido (APENAS cliente_id)
        $stmt = $mysqli->prepare("INSERT INTO pedidos (cliente_id) VALUES (?)");
        $stmt->bind_param("i", $cliente_id);
        $stmt->execute();
        $pedido_id = $stmt->insert_id;
        $stmt->close();

        // 2) inserir itens no formato da tabela atual
        // pedido_itens: id, pedido_id, categoria, marca, modelo, qualidade, quantidade, preco
        $stmt = $mysqli->prepare("
            INSERT INTO pedido_itens 
            (pedido_id, categoria, marca, modelo, qualidade, quantidade, preco)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($itens as $i) {
            $categoria  = isset($i["tipo"]) ? (string)$i["tipo"] : (isset($i["categoria"]) ? (string)$i["categoria"] : "");
            $marca      = isset($i["marca"]) ? (string)$i["marca"] : null; // pode não vir do formulário
            $modelo     = isset($i["modelo"]) ? (string)$i["modelo"] : "";
            $qualidade  = isset($i["qualidade"]) && $i["qualidade"] !== "" ? (string)$i["qualidade"] : null;
            $quantidade = isset($i["quantidade"]) ? max(1, intval($i["quantidade"])) : 1;

            // preço unitário pode vir como "120,00" — normaliza
            $preco_unit = isset($i["preco_unit"]) ? (string)$i["preco_unit"] : "0";
            $preco_unit = floatval(str_replace(",", ".", $preco_unit));

            $stmt->bind_param("issssid", $pedido_id, $categoria, $marca, $modelo, $qualidade, $quantidade, $preco_unit);
            $stmt->execute();
        }
        $stmt->close();

        $mysqli->commit();

    } catch (Throwable $e) {
        $mysqli->rollback();
        echo json_encode(["sucesso" => false, "erro" => "Falha ao salvar pedido: " . $e->getMessage()]);
        exit;
    }

    // ============== Geração do PDF ==============
    // Caminho final no /pedidos (igual pedidos.php espera)
    $pdfPath   = __DIR__ . "/pedidos/pedido_" . $pedido_id . ".pdf";
    $logoPath  = __DIR__ . "/images/v10.jpg"; // se existir, imprime no cabeçalho
    // Monta array de itens para o Python (nome, etc)
    // O PDF usa: CATEGORIA + MARCA + MODELO + (QUALIDADE), com preço unitário * quantidade
    $carrinho = [];
    foreach ($itens as $i) {
        $carrinho[] = [
            "categoria"  => isset($i["tipo"]) ? (string)$i["tipo"] : (isset($i["categoria"]) ? (string)$i["categoria"] : ""),
            "marca"      => isset($i["marca"]) ? (string)$i["marca"] : "",
            "modelo"     => isset($i["modelo"]) ? (string)$i["modelo"] : "",
            "qualidade"  => isset($i["qualidade"]) ? (string)$i["qualidade"] : "",
            "quantidade" => isset($i["quantidade"]) ? max(1, intval($i["quantidade"])) : 1,
            "preco"      => isset($i["preco_unit"]) ? floatval(str_replace(",", ".", (string)$i["preco_unit"])) : 0.0
        ];
    }

    $carrinhoJson  = json_encode($carrinho, JSON_UNESCAPED_UNICODE);
    $clienteNomeJs = addslashes($cliente_nome);
    $pdfOutJs      = addslashes($pdfPath);
    $logoJs        = addslashes($logoPath);

    $python = <<<PY
from reportlab.platypus import SimpleDocTemplate, Table, TableStyle, Spacer, Image, Paragraph
from reportlab.lib import colors
from reportlab.lib.units import cm
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.enums import TA_CENTER
from datetime import datetime
import os, json

items = json.loads(r'''$carrinhoJson''')
cliente_nome = "$clienteNomeJs"
out_path = r"$pdfOutJs"
logo_path = r"$logoJs"

# Documento 8cm x 25cm (talão)
doc = SimpleDocTemplate(out_path, pagesize=(8*cm, 25*cm))
elements = []
styles = getSampleStyleSheet()

# Cabeçalho
data_str = datetime.now().strftime("%d/%m/%Y %H:%M")
style_nome = styles['Heading2']; style_nome.alignment = TA_CENTER
style_data = styles['Normal'];   style_data.fontSize = 8; style_data.alignment = TA_CENTER

if os.path.exists(logo_path):
    logo = Image(logo_path, width=2*cm, height=2*cm)
    header = Table([[logo, Paragraph(cliente_nome, style_nome), Paragraph(data_str, style_data)]],
                   colWidths=[2*cm, 4*cm, 2*cm])
else:
    header = Table([["", Paragraph(cliente_nome, style_nome), Paragraph(data_str, style_data)]],
                   colWidths=[2*cm, 4*cm, 2*cm])

header.setStyle(TableStyle([('VALIGN',(0,0),(-1,-1),'MIDDLE')]))
elements.append(header)
elements.append(Spacer(1,12))

# Tabela
data = [["Qtd","Produto","Valor"]]
wrap = ParagraphStyle("wrap", fontName="Helvetica", fontSize=9)

total = 0.0
for it in items:
    cat = (it.get("categoria") or "").strip().upper()
    marca = (it.get("marca") or "").strip()
    marca_txt = (marca + " ") if marca else ""
    modelo = (it.get("modelo") or "").strip()
    qual = (it.get("qualidade") or "").strip()
    qual_txt = f" ({qual})" if qual else ""

    nome_prod = f"{cat} {marca_txt}{modelo}{qual_txt}"

    qtd = int(it.get("quantidade") or 1)
    preco = float(it.get("preco") or 0.0)
    sub = qtd * preco
    total += sub

    data.append([str(qtd), Paragraph(nome_prod, wrap), "R$ %.2f" % sub])

data.append(["", "Valor total", "R$ %.2f" % total])

t = Table(data, colWidths=[1.2*cm, 4.8*cm, 2*cm])
t.setStyle(TableStyle([
  ('GRID',(0,0),(-1,-2),0.5,colors.black),
  ('ALIGN',(0,0),(-1,-2),'CENTER'),
  ('BACKGROUND',(0,0),(-1,0),colors.lightgrey),
  ('FONTNAME',(0,0),(-1,0),'Helvetica-Bold'),
  ('BOX',(0,-1),(-1,-1),0.5,colors.black),
  ('LINEABOVE',(0,-1),(-1,-1),0.5,colors.black),
  ('ALIGN',(2,-1),(2,-1),'RIGHT'),
  ('FONTNAME',(0,-1),(-1,-1),'Helvetica-Bold'),
]))
elements.append(t)

doc.build(elements)
PY;

    // grava e executa
    $pyTmp = __DIR__ . "/tmp_pdf_" . $pedido_id . "_" . time() . ".py";
    file_put_contents($pyTmp, $python);
    exec("python \"$pyTmp\"");
    @unlink($pyTmp);

    echo json_encode([
        "sucesso"   => true,
        "pedido_id" => $pedido_id,
        "pdf"       => "pedido_" . $pedido_id . ".pdf"
    ]);
    exit;
}

echo json_encode(["sucesso" => false, "erro" => "Método inválido"]);
