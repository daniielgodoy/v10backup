import time
import os
import sys
import subprocess
import platform
import mysql.connector
from reportlab.pdfgen import canvas
from reportlab.lib.units import mm

# Configuração do seu Banco MariaDB
DB_CONFIG = {
    "host": "localhost",
    "user": "root",
    "password": "", 
    "database": "mercado_pdv",
    "port": 3306
}

ARQUIVO_CONTROLE = "ultimo_impresso.txt"

def ler_ultimo_impresso():
    if not os.path.exists(ARQUIVO_CONTROLE):
        # Se não existe, cria e diz que a última foi a 0 (vai imprimir tudo novo a partir de agora)
        # Para não imprimir todo o passado da loja, vamos pegar o ID mais alto atual
        conn = mysql.connector.connect(**DB_CONFIG)
        try:
            cur = conn.cursor()
            cur.execute("SELECT IFNULL(MAX(id), 0) FROM sales")
            max_id = cur.fetchone()[0]
            salvar_ultimo_impresso(max_id)
            return max_id
        finally:
            conn.close()
            
    with open(ARQUIVO_CONTROLE, "r") as f:
        try:
            return int(f.read().strip())
        except:
            return 0

def salvar_ultimo_impresso(sale_id):
    with open(ARQUIVO_CONTROLE, "w") as f:
        f.write(str(sale_id))

def buscar_novas_vendas(ultimo_id):
    conn = mysql.connector.connect(**DB_CONFIG)
    try:
        cur = conn.cursor(dictionary=True)
        # Busca todas as vendas ATIVAS que tem ID maior que o último impresso
        cur.execute("SELECT * FROM sales WHERE id > %s AND status = 'ATIVA' ORDER BY id ASC", (ultimo_id,))
        vendas = cur.fetchall()
        
        resultados = []
        for venda in vendas:
            cur.execute("SELECT * FROM sale_items WHERE sale_id = %s", (venda['id'],))
            itens = cur.fetchall()
            resultados.append((venda, itens))
            
        return resultados
    finally:
        conn.close()

def imprimir_cupom(sale, items):
    sale_id = sale['id']
    total = float(sale['total'])
    when = sale['created_at'].strftime("%Y-%m-%d %H:%M:%S")
    payment_method = sale.get('payment_method', 'Dinheiro')
    global_discount = float(sale.get('discount', 0.0))

    file_path = os.path.join(os.getcwd(), f"recibo_{sale_id}.pdf")
    
    largura_mm = 80 * mm
    altura_mm = (130 + (len(items) * 12)) * mm 
    
    c = canvas.Canvas(file_path, pagesize=(largura_mm, altura_mm))
    y = altura_mm - (5 * mm)
    
    def linha(texto, fonte="Courier", tamanho=9, align="left"):
        nonlocal y
        c.setFont(fonte, tamanho)
        margem_esq = 2 * mm
        margem_dir = largura_mm - (10 * mm) 
        centro = (margem_dir + margem_esq) / 2 
        if align == "center":
            c.drawCentredString(centro, y, texto)
        elif align == "right":
            c.drawRightString(margem_dir, y, texto)
        else:
            c.drawString(margem_esq, y, texto)
        y -= (tamanho * 0.45) * mm 
        
    def fmt(val):
        return f"{val:,.2f}".replace(',', 'X').replace('.', ',').replace('X', '.')

    linha("V10 ASSISTENCIA TECNICA", "Courier-Bold", 10, "center")
    linha("PRACA CONSELHEIRO RODRIGUES ALVES 158", "Courier", 8, "center")
    linha("GUARATINGUETA - SP", "Courier", 8, "center")
    linha("TEL: (12) 98196-4272 - Insta: @lojasv10aleky", "Courier", 8, "center")
    
    y -= 2 * mm
    linha("-" * 42, "Courier", 9, "center")
    
    subtotal_itens = 0.0

    for idx, it in enumerate(items, start=1):
        desc = str(it['product_name']).upper()[:22]
        qty = float(it['qty'])       
        un_val = float(it['unit_price']) 
        orig_val = float(it.get('original_price', un_val))
        
        tot_val = qty * un_val
        subtotal_itens += tot_val
        qty_str = str(int(qty)) if qty.is_integer() else str(qty).replace(".", ",")
        
        linha(f"{idx:03d} {desc}", "Courier-Bold", 8, "left")
        if orig_val > un_val:
            tot_orig = qty * orig_val
            item_desc = tot_orig - tot_val
            linha(f"    {qty_str} UN X {fmt(orig_val)}", "Courier", 8, "left")
            y += (8 * 0.45) * mm  
            linha(fmt(tot_orig), "Courier", 8, "right")
            linha(f"    Desconto Item", "Courier", 8, "left")
            y += (8 * 0.45) * mm  
            linha(f"-{fmt(item_desc)}", "Courier-Bold", 8, "right")
            y -= 1 * mm
        else:
            linha(f"    {qty_str} UN X {fmt(un_val)}", "Courier", 8, "left")
            y += (8 * 0.45) * mm  
            linha(fmt(tot_val), "Courier-Bold", 8, "right")
            y -= 1 * mm
        y -= 2 * mm 
        
    linha("-" * 42, "Courier", 9, "center")
    
    def total_linha(rotulo, valor, bold=False):
        nonlocal y
        f = "Courier-Bold" if bold else "Courier"
        tam = 10 if bold else 9
        linha(rotulo, f, tam, "left")
        y += (tam * 0.45) * mm
        linha(valor, f, tam, "right")
        y -= 1 * mm

    if global_discount > 0:
        total_linha("Subtotal", fmt(subtotal_itens))
        total_linha("Desconto Geral", f"-{fmt(global_discount)}")
        
    total_linha("Total R$", fmt(total), bold=True)
    y -= 2 * mm
    total_linha("Pagamento", payment_method) 
    
    y -= 2 * mm
    linha("-" * 42, "Courier", 9, "center")
    linha("Documento sem valor fiscal.", "Courier", 8, "center")
    linha(f"Data/Hora: {when}", "Courier", 8, "center")
    y -= 4 * mm
    linha(f"No. Recibo: {sale_id:06d}", "Courier-Bold", 10, "center")
    linha("Desenvolvido por: V10 OS", "Courier", 8, "center")
    
    c.save() 

    printer_name = "POS-80C (copy 1)"
    possiveis_caminhos = [
        r"C:\Program Files\SumatraPDF\SumatraPDF.exe",
        r"C:\Program Files (x86)\SumatraPDF\SumatraPDF.exe",
        os.path.expandvars(r"%LOCALAPPDATA%\SumatraPDF\SumatraPDF.exe")
    ]
    
    sumatra_path = "SumatraPDF.exe"
    for caminho in possiveis_caminhos:
        if os.path.exists(caminho):
            sumatra_path = caminho
            break

    try:
        print(f"[{when}] Mandando Recibo #{sale_id} para a impressora {printer_name}...")
        flags = 0x08000000 if platform.system() == "Windows" else 0
        subprocess.run(
            [sumatra_path, "-print-to", printer_name, "-print-settings", "noscale", "-silent", file_path],
            check=True,
            creationflags=flags
        )
        if os.path.exists(file_path):
            os.remove(file_path)
    except Exception as e:
        print(f"Erro ao imprimir com SumatraPDF: {e}")

def iniciar_robo():
    print("==================================================")
    print("  ROBÔ DE IMPRESSÃO V10 OS - ATIVO E MONITORANDO  ")
    print("==================================================")
    print("Deixe esta janela aberta no PC do balcão.")
    print("Pressione Ctrl+C para fechar se precisar.\n")
    
    while True:
        try:
            ultimo_id = ler_ultimo_impresso()
            novas_vendas = buscar_novas_vendas(ultimo_id)
            
            for venda, itens in novas_vendas:
                imprimir_cupom(venda, itens)
                # Atualiza o contador para não imprimir de novo
                salvar_ultimo_impresso(venda['id'])
                
        except Exception as e:
            print(f"Erro no loop do robô: {e}")
            
        # Espera 3 segundos antes de checar o banco de novo
        time.sleep(3)

if __name__ == "__main__":
    iniciar_robo()