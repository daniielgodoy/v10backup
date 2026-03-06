# v10/gerar_pdf.py
# CLONE EXATO DA LÓGICA DO PDF.JS

import sys
import json
import os
import traceback
from datetime import datetime

# Importações do ReportLab (Iguais ao JS)
try:
    from reportlab.platypus import SimpleDocTemplate, Table, TableStyle, Spacer, Image, Paragraph
    from reportlab.lib import colors
    from reportlab.lib.units import cm
    from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
    from reportlab.lib.enums import TA_CENTER
except ImportError:
    # Grava erro se faltar lib
    if len(sys.argv) > 1:
        with open(sys.argv[1] + ".err.txt", "w") as f:
            f.write("Biblioteca ReportLab nao instalada.")
    sys.exit(1)

def main():
    try:
        # 1. Ler dados do JSON (substitui a injeção de variaveis do JS)
        if len(sys.argv) < 2: raise Exception("JSON path missing")
        
        json_path = sys.argv[1]
        with open(json_path, 'r', encoding='utf-8') as f:
            d = json.load(f)

        # Mapeando variáveis para ficar igual ao script do JS
        # No JS: pedido_id = ${Number(pedidoId)}
        pedido_id = d['pid']
        # No JS: cliente_nome = ${JSON.stringify(clienteNome)}
        cliente_nome = d['cliente']
        # No JS: items = ...
        items = d['itens']
        # No JS: out_path = ...
        out_path = d['out_path']
        # No JS: logo_path = ...
        logo_path = d['logo_path']

        # --- INÍCIO DA LÓGICA DO PDF.JS ---
        
        # Documento alto e estreito (talão): 8cm x 25cm
        # NOTA: O JS não define margens explicitamente, usa o padrão.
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
        # --- FIM DA LÓGICA DO PDF.JS ---

    except Exception as e:
        # Tratamento de erro para o PHP ler
        if len(sys.argv) > 1:
            with open(sys.argv[1] + ".err.txt", "w") as ferr:
                ferr.write(str(e))
                traceback.print_exc(file=ferr)
        sys.exit(1)

if __name__ == "__main__":
    main()