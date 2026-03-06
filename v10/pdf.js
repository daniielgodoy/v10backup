// v10/pdf.js
import fs from "fs"
import path from "path"
import { exec } from "child_process"

/**
 * Gera um PDF do pedido usando ReportLab (Python).
 * @param {number} pedidoId
 * @param {string} clienteNome
 * @param {Array<{
 *   categoria:string,
 *   marca?:string,
 *   modelo:string,
 *   armazenamento?:string,
 *   qualidade?:string,
 *   descricao?:string,
 *   cor?:string,
 *   condicao?:string,
 *   observacao?:string,
 *   saude_bateria?:string,
 *   quantidade:number,
 *   preco:number
 * }>} itens
 * @param {string} outputPath - Caminho COMPLETO do arquivo .pdf a ser gerado
 * @returns {Promise<boolean>} true se gerou com sucesso
 */
export async function gerarPDF(pedidoId, clienteNome, itens, outputPath) {
  // garante diretório de saída
  try {
    const dir = path.dirname(outputPath)
    await fs.promises.mkdir(dir, { recursive: true })
  } catch (e) {
    console.error("❌ Não foi possível criar diretório para o PDF:", e)
    return false
  }

  // normaliza itens (inclusive descricao, cor, condicao, observacao, saude_bateria, armazenamento)
  const safeItems = (Array.isArray(itens) ? itens : []).map(i => ({
    categoria: (i.categoria || "").toString(),
    marca: (i.marca || "").toString(),
    modelo: (i.modelo || "").toString(),
    armazenamento: (i.armazenamento || "").toString(),
    qualidade: (i.qualidade || "").toString(),
    descricao: (i.descricao || "").toString(),
    cor: (i.cor || "").toString(),
    condicao: (i.condicao || "").toString(),
    observacao: (i.observacao || "").toString(),
    saude_bateria: (i.saude_bateria || "").toString(),
    quantidade: Number(i.quantidade || 1),
    preco: Number(i.preco || 0)
  }))

  // caminho absoluto da logo em /images/v10.jpg (caso exista)
  const logoAbs = path.resolve(process.cwd(), "images", "v10.jpg")

  // Monta código Python
  const pyCode = `
from reportlab.platypus import SimpleDocTemplate, Table, TableStyle, Spacer, Image, Paragraph
from reportlab.lib import colors
from reportlab.lib.units import cm
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.enums import TA_CENTER
from datetime import datetime
import os

pedido_id = ${Number(pedidoId)}
cliente_nome = ${JSON.stringify(clienteNome)}
items = ${JSON.stringify(safeItems).replace(/null/g, "None")}
out_path = r${JSON.stringify(outputPath)}
logo_path = r${JSON.stringify(logoAbs)}

# Documento alto e estreito (talão): 8cm x 25cm
doc = SimpleDocTemplate(out_path, pagesize=(8*cm, 25*cm))
elements = []
styles = getSampleStyleSheet()

# Cabeçalho
data_str = datetime.now().strftime("%d/%m/%Y %H:%M")
style_nome = styles['Heading2']; style_nome.alignment = TA_CENTER
style_data = styles['Normal'];   style_data.fontSize = 8; style_data.alignment = TA_CENTER

if os.path.exists(logo_path):
    logo = Image(logo_path, width=2*cm, height=2*cm)
    header = Table(
        [[logo, Paragraph(f"{cliente_nome}", style_nome), Paragraph(data_str, style_data)]],
        colWidths=[2*cm, 4*cm, 2*cm]
    )
else:
    header = Table(
        [["", Paragraph(f"{cliente_nome}", style_nome), Paragraph(data_str, style_data)]],
        colWidths=[2*cm, 4*cm, 2*cm]
    )
header.setStyle(TableStyle([('VALIGN',(0,0),(-1,-1),'MIDDLE')]))
elements.append(header)
elements.append(Spacer(1, 12))

# Tabela de itens
data = [["Qtd","Produto","Valor"]]
wrap = ParagraphStyle("wrap", fontName="Helvetica", fontSize=9)

total = 0.0
for it in items:
    # Base igual ao carrinho: CATEGORIA MARCA MODELO (QUALIDADE)
    detalhe = (it.get("qualidade") or "").strip()
    q = f" ({detalhe})" if detalhe else ""

    marca = (it.get("marca") or "").strip()
    marca_txt = (marca + " ") if marca else ""

    categoria = (it.get("categoria") or "").upper().strip()
    modelo = (it.get("modelo") or "").strip()

    # Extras (armazenamento, descricao, cor, condicao, observacao, saude_bateria)
    armazenamento = (it.get("armazenamento") or "").strip()
    descricao = (it.get("descricao") or "").strip()
    cor = (it.get("cor") or "").strip()
    condicao = (it.get("condicao") or "").strip()
    observacao = (it.get("observacao") or "").strip()
    saude_bateria = (it.get("saude_bateria") or "").strip()

    extras = []
    if armazenamento:
        extras.append(armazenamento)                          # ex: 256GB
    if descricao:
        extras.append(descricao)
    if cor:
        extras.append(f"Cor: {cor}")
    if condicao:
        extras.append(condicao)
    if saude_bateria:
        extras.append(f"Saúde bateria: {saude_bateria}")
    if observacao:
        extras.append(f"Obs: {observacao}")

    extras_txt = " — " + " | ".join(extras) if extras else ""

    nome_prod = f"{categoria} {marca_txt}{modelo}{q}{extras_txt}"

    qtd = int(it.get("quantidade") or 1)
    preco = float(it.get("preco") or 0)
    subtotal = preco * qtd
    total += subtotal

    data.append([str(qtd), Paragraph(nome_prod, wrap), "R$ %.2f" % subtotal])

# Linha de total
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

# Constrói PDF
doc.build(elements)
`

  // grava arquivo .py temporário ao lado do PDF (garante path válido no Windows)
  const tmpPy = outputPath + ".py"
  try {
    await fs.promises.writeFile(tmpPy, pyCode, "utf8")
  } catch (e) {
    console.error("❌ Falha ao escrever script Python temporário:", e)
    return false
  }

  // executa Python
  const ok = await new Promise(resolve => {
    exec(`python "${tmpPy}"`, (err) => {
      try { fs.unlinkSync(tmpPy) } catch {}
      if (err) {
        console.error("❌ Erro ao gerar PDF:", err)
        resolve(false)
      } else {
        resolve(true)
      }
    })
  })

  return ok
}
