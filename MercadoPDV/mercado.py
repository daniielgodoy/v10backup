import os
import platform
import subprocess
from datetime import datetime
import tkinter as tk
from tkinter import ttk, messagebox, simpledialog

import mysql.connector
from mysql.connector import Error

# Importação da biblioteca geradora de PDF
try:
    from reportlab.pdfgen import canvas
    from reportlab.lib.units import mm
except ImportError:
    canvas = None

from pdv_layout import (
    PDVLayoutBase,
    COL_BG, COL_WHITE, COL_PANEL_EDGE, COL_SOFT, COL_TEXT_DARK,
    panel_title
)

import pdv_layout
print(">>> pdv_layout carregado de:", pdv_layout.__file__)
print(">>> PDVLayoutBase vem de:", pdv_layout.PDVLayoutBase.__module__)

# =========================
# Config MariaDB
# =========================
DB_CONFIG = {
    "host": "localhost",
    "user": "root",
    "password": "",          # <-- coloque sua senha aqui se existir
    "database": "mercado_pdv",
    "port": 3306,
    "autocommit": False
}

# =========================
# Banco de dados (MariaDB)
# =========================
def get_conn():
    return mysql.connector.connect(**DB_CONFIG)

def fetch_product(barcode: str):
    conn = get_conn()
    try:
        cur = conn.cursor(dictionary=True)
        cur.execute("""
            SELECT barcode, name, price
            FROM products
            WHERE barcode = %s AND active = 1
            LIMIT 1
        """, (barcode,))
        return cur.fetchone()
    finally:
        conn.close()

def upsert_product(barcode: str, name: str, price: float):
    conn = get_conn()
    try:
        cur = conn.cursor()
        cur.execute("""
            INSERT INTO products (barcode, name, price, active)
            VALUES (%s, %s, %s, 1)
            ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                price = VALUES(price),
                active = 1
        """, (barcode, name, price))
        conn.commit()
    except:
        conn.rollback()
        raise
    finally:
        conn.close()

def create_sale(items, payment_method="Dinheiro", global_discount=0.0):
    """
    items: lista de dict
      {barcode, name, qty, unit_price, original_price}
    """
    subtotal = sum(i["qty"] * i["unit_price"] for i in items)
    total = max(0.0, subtotal - global_discount)
    items_count = int(sum(i["qty"] for i in items))
    now = datetime.now().strftime("%Y-%m-%d %H:%M:%S")

    conn = get_conn()
    try:
        cur = conn.cursor()

        cur.execute("""
            INSERT INTO sales (created_at, total, items_count, status, payment_method, discount)
            VALUES (%s, %s, %s, 'ATIVA', %s, %s)
        """, (now, total, items_count, payment_method, global_discount))
        sale_id = cur.lastrowid

        for i in items:
            line_total = i["qty"] * i["unit_price"]
            orig_price = i.get("original_price", i["unit_price"])
            cur.execute("""
                INSERT INTO sale_items
                    (sale_id, barcode, product_name, qty, unit_price, line_total, original_price)
                VALUES
                    (%s, %s, %s, %s, %s, %s, %s)
            """, (
                sale_id,
                i["barcode"],
                i["name"],
                i["qty"],
                i["unit_price"],
                line_total,
                orig_price
            ))

        conn.commit()
        return sale_id, total, now

    except:
        conn.rollback()
        raise
    finally:
        conn.close()

def get_sale_full(sale_id):
    conn = get_conn()
    try:
        cur = conn.cursor(dictionary=True)
        cur.execute("""
            SELECT id, created_at, total, items_count, status, 
                   IFNULL(payment_method, 'Dinheiro') as payment_method, 
                   IFNULL(discount, 0.0) as discount 
            FROM sales WHERE id = %s
        """, (sale_id,))
        sale = cur.fetchone()
        
        cur.execute("""
            SELECT barcode, product_name AS name, qty, unit_price, line_total, 
                   IFNULL(original_price, unit_price) as original_price 
            FROM sale_items 
            WHERE sale_id = %s
        """, (sale_id,))
        items = cur.fetchall()
        
        return sale, items
    finally:
        conn.close()

def cancel_sale_db(sale_id):
    conn = get_conn()
    try:
        cur = conn.cursor()
        cur.execute("UPDATE sales SET status = 'CANCELADA' WHERE id = %s", (sale_id,))
        conn.commit()
    finally:
        conn.close()

def report_daily_totals_filtered(date_start=None, date_end=None):
    conn = get_conn()
    try:
        cur = conn.cursor(dictionary=True)
        query = """
            SELECT DATE(created_at) AS day,
                   SUM(total) AS total_day,
                   COUNT(*) AS sales_count
            FROM sales
            WHERE (status = 'ATIVA' OR status IS NULL)
        """
        params = []
        if date_start:
            query += " AND DATE(created_at) >= %s"
            params.append(date_start)
        if date_end:
            query += " AND DATE(created_at) <= %s"
            params.append(date_end)
            
        if not date_start and not date_end:
            query += " AND created_at >= (NOW() - INTERVAL 30 DAY)"

        query += " GROUP BY DATE(created_at) ORDER BY day DESC"
        cur.execute(query, tuple(params))
        return cur.fetchall()
    finally:
        conn.close()

def report_top_products_filtered(date_start=None, date_end=None, limit=20):
    conn = get_conn()
    try:
        cur = conn.cursor(dictionary=True)
        query = """
            SELECT i.barcode,
                   i.product_name AS name,
                   SUM(i.qty) AS qty_sum,
                   SUM(i.line_total) AS revenue
            FROM sale_items i
            JOIN sales s ON i.sale_id = s.id
            WHERE (s.status = 'ATIVA' OR s.status IS NULL)
        """
        params = []
        if date_start:
            query += " AND DATE(s.created_at) >= %s"
            params.append(date_start)
        if date_end:
            query += " AND DATE(s.created_at) <= %s"
            params.append(date_end)
            
        if not date_start and not date_end:
            query += " AND s.created_at >= (NOW() - INTERVAL 30 DAY)"
            
        query += " GROUP BY i.barcode, i.product_name ORDER BY revenue DESC LIMIT %s"
        params.append(limit)
        cur.execute(query, tuple(params))
        return cur.fetchall()
    finally:
        conn.close()

def report_last_sales(limit=100):
    conn = get_conn()
    try:
        cur = conn.cursor(dictionary=True)
        cur.execute("""
            SELECT id, created_at, total, IFNULL(status, 'ATIVA') as status, IFNULL(payment_method, 'Dinheiro') as payment_method
            FROM sales
            ORDER BY id DESC
            LIMIT %s
        """, (limit,))
        return cur.fetchall()
    finally:
        conn.close()

def recalculate_sale_total_db(sale_id):
    conn = get_conn()
    try:
        cur = conn.cursor()
        cur.execute("SELECT IFNULL(discount, 0) FROM sales WHERE id = %s", (sale_id,))
        disc = float(cur.fetchone()[0])
        
        cur.execute("SELECT IFNULL(SUM(qty), 0), IFNULL(SUM(line_total), 0) FROM sale_items WHERE sale_id = %s", (sale_id,))
        row = cur.fetchone()
        tot_qty, tot_val = float(row[0]), float(row[1])
        
        final_total = max(0.0, tot_val - disc)
        
        cur.execute("UPDATE sales SET total = %s, items_count = %s WHERE id = %s", (final_total, tot_qty, sale_id))
        conn.commit()
    finally:
        conn.close()

def reopen_sale_db(sale_id):
    conn = get_conn()
    try:
        cur = conn.cursor()
        cur.execute("UPDATE sales SET status = 'ATIVA' WHERE id = %s", (sale_id,))
        conn.commit()
    finally:
        conn.close()

def search_sales_db(date_start=None, date_end=None, barcode=None, status="TODAS", limit=100):
    conn = get_conn()
    try:
        cur = conn.cursor(dictionary=True)
        query = "SELECT s.id, s.created_at, s.total, IFNULL(s.status, 'ATIVA') as status, IFNULL(s.payment_method, 'Dinheiro') as payment_method FROM sales s "
        where_clauses = ["1=1"]
        params = []

        if barcode:
            query += " JOIN sale_items i ON s.id = i.sale_id "
            where_clauses.append("i.barcode = %s")
            params.append(barcode)
        if date_start:
            where_clauses.append("DATE(s.created_at) >= %s")
            params.append(date_start)
        if date_end:
            where_clauses.append("DATE(s.created_at) <= %s")
            params.append(date_end)
        if status and status != "TODAS":
            where_clauses.append("IFNULL(s.status, 'ATIVA') = %s")
            params.append(status)

        query += " WHERE " + " AND ".join(where_clauses)
        query += " GROUP BY s.id ORDER BY s.id DESC LIMIT %s"
        params.append(limit)

        cur.execute(query, tuple(params))
        return cur.fetchall()
    finally:
        conn.close()

def add_item_to_sale_db(sale_id, barcode, qty, price):
    product = fetch_product(barcode)
    if not product: raise ValueError("Produto não cadastrado.")
    line_total = qty * price
    orig_price = product["price"]
    conn = get_conn()
    try:
        cur = conn.cursor()
        cur.execute("""
            INSERT INTO sale_items (sale_id, barcode, product_name, qty, unit_price, line_total, original_price)
            VALUES (%s, %s, %s, %s, %s, %s, %s)
        """, (sale_id, barcode, product["name"], qty, price, line_total, orig_price))
        conn.commit()
        recalculate_sale_total_db(sale_id)
    finally:
        conn.close()

def update_item_in_sale_db(sale_id, barcode, qty, price):
    line_total = qty * price
    conn = get_conn()
    try:
        cur = conn.cursor()
        cur.execute("""
            UPDATE sale_items SET qty = %s, unit_price = %s, line_total = %s
            WHERE sale_id = %s AND barcode = %s
        """, (qty, price, line_total, sale_id, barcode))
        conn.commit()
        recalculate_sale_total_db(sale_id)
    finally:
        conn.close()

def delete_item_from_sale_db(sale_id, barcode):
    conn = get_conn()
    try:
        cur = conn.cursor()
        cur.execute("DELETE FROM sale_items WHERE sale_id = %s AND barcode = %s", (sale_id, barcode))
        conn.commit()
        recalculate_sale_total_db(sale_id)
    finally:
        conn.close()

# =========================
# Impressão Rápida e Dimensionada com SumatraPDF e ReportLab
# =========================
def print_receipt(sale_id, items, total, received, change, when, payment_method="Dinheiro", global_discount=0.0):
    if canvas is None:
        print("A biblioteca reportlab não está instalada. Execute: pip install reportlab")
        return

    file_path = os.path.join(os.getcwd(), "recibo_temp.pdf")
    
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
        cod = str(it['barcode'])
        desc = str(it['name']).upper()[:22]
        qty = float(it['qty'])       
        un_val = float(it['unit_price']) 
        orig_val = float(it.get('original_price', un_val))
        
        tot_val = qty * un_val
        subtotal_itens += tot_val
        qty_str = str(int(qty)) if qty.is_integer() else str(qty).replace(".", ",")
        
        linha(f"{idx:03d} {desc}", "Courier-Bold", 8, "left")
        
        # Lógica de Desconto no Item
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
    if payment_method == "Dinheiro":
        total_linha("Dinheiro", fmt(received))
        total_linha("Troco", fmt(change))
    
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
        flags = 0x08000000 if platform.system() == "Windows" else 0
        subprocess.run(
            [sumatra_path, "-print-to", printer_name, "-print-settings", "noscale", "-silent", file_path],
            check=True,
            creationflags=flags
        )
    except FileNotFoundError:
        print(f"Erro: SumatraPDF não encontrado nos caminhos padrões.")
    except Exception as e:
        print(f"Erro ao imprimir com SumatraPDF: {e}")

# =========================
# App com lógica
# =========================
class MercadoPDV(PDVLayoutBase):
    def __init__(self):
        super().__init__()
        self.bind_cart_double_click(self.on_edit_item_price)
        self.cart_items = []   # dict {barcode,name,qty,unit_price,original_price}
        self.next_qty = 1.0

        self.received_amount = None   
        self.change_amount = 0.0

        try:
            c = get_conn()
            c.close()
        except Error as e:
            messagebox.showerror(
                "Erro de conexão",
                "Falha ao conectar no banco.\n\n"
                "Checklist rápido:\n"
                "- XAMPP/MySQL ligado\n"
                "- Banco 'mercado_pdv' existe\n"
                "- Usuário/senha corretos\n\n"
                f"Detalhes técnicos:\n{e}"
            )

        self.focus_scanner()
        self._refresh_ui_totals()

    def _fmt_brl(self, value: float) -> str:
        s = f"{value:,.2f}"
        s = s.replace(",", "X").replace(".", ",").replace("X", ".")
        return f"R$ {s}"

    def _fmt_num_br(self, value: float) -> str:
        s = f"{value:,.2f}"
        return s.replace(",", "X").replace(".", ",").replace("X", ".")

    def _fmt_qty(self, q: float) -> str:
        if abs(q - int(q)) < 1e-9:
            return str(int(q))
        return str(q).replace(".", ",")

    def _parse_brl_to_float(self, s: str) -> float:
        if s is None:
            raise ValueError("vazio")
        t = str(s).strip()
        t = t.replace("R$", "").replace(" ", "")
        t = t.replace(".", "").replace(",", ".")
        return float(t)

    def on_scan_code(self, barcode: str):
        if not barcode:
            self.focus_scanner()
            return

        self.set_code_display(barcode)

        product = fetch_product(barcode)
        if not product:
            if messagebox.askyesno(
                "Produto não encontrado",
                f"Código '{barcode}' não cadastrado.\nDeseja cadastrar agora?"
            ):
                self.on_open_product_register(prefill_barcode=barcode)
            self.clear_inputs()
            self.focus_scanner()
            return

        name = product["name"]
        price = float(product["price"])
        qty = float(self.next_qty)

        self.set_unit_price(self._fmt_brl(price))
        self.set_item_total(self._fmt_brl(price * qty))

        for it in self.cart_items:
            if it["barcode"] == barcode and abs(it["unit_price"] - price) < 1e-9:
                it["qty"] += qty
                self._render_cart()
                self._post_add_reset()
                return

        self.cart_items.append({
            "barcode": barcode,
            "name": name,
            "qty": qty,
            "unit_price": price,
            "original_price": price # Salva o preço de cadastro para cálculos de desconto
        })

        self._render_cart()
        self._post_add_reset()

    def on_open_product_register(self, prefill_barcode=""):
        win = tk.Toplevel(self)
        win.title("Cadastrar/Atualizar Produto")
        win.geometry("420x240")
        win.resizable(False, False)
        win.configure(bg=COL_BG)

        frame = tk.Frame(win, bg=COL_WHITE,
                         highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        frame.pack(fill="both", expand=True, padx=12, pady=12)

        panel_title(frame, "CADASTRO RÁPIDO DE PRODUTO").pack(fill="x")

        form = tk.Frame(frame, bg=COL_WHITE)
        form.pack(fill="both", expand=True, padx=14, pady=14)
        form.columnconfigure(1, weight=1)

        tk.Label(form, text="Código:", bg=COL_WHITE, fg=COL_TEXT_DARK).grid(row=0, column=0, sticky="w", pady=6)
        tk.Label(form, text="Nome:", bg=COL_WHITE, fg=COL_TEXT_DARK).grid(row=1, column=0, sticky="w", pady=6)
        tk.Label(form, text="Preço:", bg=COL_WHITE, fg=COL_TEXT_DARK).grid(row=2, column=0, sticky="w", pady=6)

        v_code = tk.StringVar(value=prefill_barcode)
        v_name = tk.StringVar()
        v_price = tk.StringVar()

        e_code = tk.Entry(form, textvariable=v_code, width=30)
        e_name = tk.Entry(form, textvariable=v_name, width=30)
        e_price = tk.Entry(form, textvariable=v_price, width=30)

        e_code.grid(row=0, column=1, sticky="ew")
        e_name.grid(row=1, column=1, sticky="ew")
        e_price.grid(row=2, column=1, sticky="ew")

        def save():
            barcode = v_code.get().strip()
            name = v_name.get().strip()
            pr = v_price.get().strip().replace("R$", "").replace(" ", "").replace(",", ".")

            if not barcode or not name or not pr:
                messagebox.showwarning("Campos obrigatórios", "Preencha Código, Nome e Preço.", parent=win)
                return
            try:
                price = float(pr)
                if price < 0:
                    raise ValueError()
            except:
                messagebox.showwarning("Preço inválido", "Informe um preço válido.", parent=win)
                return

            try:
                upsert_product(barcode, name, price)
            except Error as e:
                messagebox.showerror("Erro ao salvar", f"Falha ao salvar produto.\n\n{e}", parent=win)
                return

            messagebox.showinfo("OK", "Produto salvo.", parent=win)
            win.destroy()
            self.focus_scanner()

        btns = tk.Frame(form, bg=COL_WHITE)
        btns.grid(row=3, column=0, columnspan=2, sticky="e", pady=(12, 0))

        tk.Button(btns, text="Salvar", command=save,
                  bg="#0d568c", fg="white", relief="flat", padx=14, pady=6).pack(side="right")
        tk.Button(btns, text="Cancelar", command=win.destroy,
                  bg="#e6eef7", fg=COL_TEXT_DARK, relief="flat", padx=14, pady=6).pack(side="right", padx=8)

        e_code.focus_set()

    def on_remove_selected_item(self):
        idx = self.get_selected_index()
        if idx is None:
            self.focus_scanner()
            return
        if 0 <= idx < len(self.cart_items):
            self.cart_items.pop(idx)
        self._render_cart()
        self.focus_scanner()

    def on_edit_item_price(self):
        idx = self.get_selected_index()
        if idx is None or idx < 0 or idx >= len(self.cart_items):
            return

        item = self.cart_items[idx]

        win = tk.Toplevel(self)
        win.title("Editar preço do item")
        win.resizable(False, False)
        win.configure(bg=COL_BG)
        win.transient(self)
        win.grab_set()
        
        w, h = 420, 260
        self.update_idletasks()
        x = self.winfo_rootx() + (self.winfo_width() - w) // 2
        y = self.winfo_rooty() + (self.winfo_height() - h) // 2
        win.geometry(f"{w}x{h}+{x}+{y}")

        frame = tk.Frame(
            win,
            bg=COL_WHITE,
            highlightbackground=COL_PANEL_EDGE,
            highlightthickness=1
        )
        frame.pack(fill="both", expand=True, padx=14, pady=14)

        panel_title(frame, "DESCONTO NO ITEM").pack(fill="x")

        body = tk.Frame(frame, bg=COL_WHITE)
        body.pack(fill="both", expand=True, padx=14, pady=14)

        tk.Label(
            body,
            text=item["name"],
            bg=COL_WHITE,
            fg=COL_TEXT_DARK,
            font=("Segoe UI", 10, "bold"),
            wraplength=300,
            justify="left"
        ).pack(anchor="w", pady=(0, 6))

        tk.Label(
            body,
            text=f"Preço atual: {self._fmt_brl(item['unit_price'])}",
            bg=COL_WHITE,
            fg="#666",
            font=("Segoe UI", 9)
        ).pack(anchor="w", pady=(0, 10))

        tk.Label(
            body,
            text="Novo preço unitário:",
            bg=COL_WHITE,
            fg=COL_TEXT_DARK,
            font=("Segoe UI", 10, "bold")
        ).pack(anchor="w")

        v_price = tk.StringVar(value=self._fmt_num_br(item["unit_price"]))

        entry = tk.Entry(
            body,
            textvariable=v_price,
            font=("Segoe UI", 16),
            justify="right"
        )
        entry.pack(fill="x", pady=(6, 14), ipady=6)
        entry.focus_set()

        first_key = {"done": False}

        def on_first_key(event):
            if not first_key["done"] and event.char and event.char.isdigit():
                entry.delete(0, tk.END)
                first_key["done"] = True

        entry.bind("<KeyPress>", on_first_key)

        def confirm():
            try:
                new_price = self._parse_brl_to_float(v_price.get())
                if new_price < 0:
                    raise ValueError()
            except:
                messagebox.showwarning(
                    "Preço inválido",
                    "Informe um preço válido.",
                    parent=win
                )
                return

            item["unit_price"] = new_price
            self._render_cart()
            win.destroy()

        btns = tk.Frame(body, bg=COL_WHITE)
        btns.pack(fill="x")

        tk.Button(
            btns,
            text="Cancelar",
            command=win.destroy,
            bg="#e6eef7",
            fg=COL_TEXT_DARK,
            relief="flat",
            padx=14,
            pady=6
        ).pack(side="right", padx=(8, 0))

        tk.Button(
            btns,
            text="Aplicar",
            command=confirm,
            bg="#0d568c",
            fg="white",
            relief="flat",
            padx=16,
            pady=6
        ).pack(side="right")

        win.bind("<Return>", lambda e: confirm())
        win.bind("<Escape>", lambda e: win.destroy())

        self.wait_window(win)

    def on_set_next_quantity(self):
        val = simpledialog.askstring(
            "Quantidade",
            "Digite a quantidade para o PRÓXIMO item:\n(ex: 1, 2, 0,5)",
            parent=self
        )
        if not val:
            self.focus_scanner()
            return
        try:
            q = float(val.replace(",", "."))
            if q <= 0:
                raise ValueError()
            self.next_qty = q
        except:
            messagebox.showwarning("Quantidade inválida", "Informe um número maior que zero.")
            self.next_qty = 1.0
        self.focus_scanner()

    def on_new_sale(self):
        self.cart_items = []
        self.next_qty = 1.0

        self.received_amount = None
        self.change_amount = 0.0

        self.set_unit_price("R$ 0,00")
        self.set_item_total("R$ 0,00")
        self.set_code_display("00000")
        self._render_cart()
        self.clear_inputs()
        self.focus_scanner()

    def on_open_reports(self):
        win = tk.Toplevel(self)
        win.title("Gestão Avançada de Vendas (V10 OS)")
        win.geometry("1150x650")
        win.configure(bg=COL_BG)

        container = tk.Frame(win, bg=COL_WHITE, highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        container.pack(fill="both", expand=True, padx=12, pady=12)
        panel_title(container, "CENTRAL DE RELATÓRIOS E GESTÃO").pack(fill="x")

        style = ttk.Style()
        style.theme_use('default')
        style.configure('TNotebook.Tab', padding=[15, 5], font=('Segoe UI', 10, 'bold'))
        
        notebook = ttk.Notebook(container)
        notebook.pack(fill="both", expand=True, padx=12, pady=12)

        tab_dash = tk.Frame(notebook, bg=COL_WHITE)
        tab_manage = tk.Frame(notebook, bg=COL_WHITE)
        
        notebook.add(tab_dash, text="Dashboard Geral")
        notebook.add(tab_manage, text="Gerenciar Vendas & Filtros")

        # ==========================================
        # ABA 1: DASHBOARD GERAL (Com Filtros e Faturamento)
        # ==========================================
        dash_filter_frame = tk.Frame(tab_dash, bg="#f0f4f8", highlightbackground="#ddd", highlightthickness=1)
        dash_filter_frame.pack(fill="x", padx=10, pady=(10, 0), ipadx=5, ipady=8)

        tk.Label(dash_filter_frame, text="Início (DD/MM/AAAA):", bg="#f0f4f8", font=("Segoe UI", 9, "bold")).pack(side="left", padx=(10, 2))
        v_dash_dt_ini = tk.StringVar()
        tk.Entry(dash_filter_frame, textvariable=v_dash_dt_ini, width=12).pack(side="left", padx=(0, 15))

        tk.Label(dash_filter_frame, text="Fim (DD/MM/AAAA):", bg="#f0f4f8", font=("Segoe UI", 9, "bold")).pack(side="left", padx=(0, 2))
        v_dash_dt_fim = tk.StringVar()
        tk.Entry(dash_filter_frame, textvariable=v_dash_dt_fim, width=12).pack(side="left", padx=(0, 15))

        lbl_faturamento_total = tk.Label(dash_filter_frame, text="Faturamento no Período: R$ 0,00", bg="#f0f4f8", fg="#0d568c", font=("Segoe UI", 14, "bold"))
        lbl_faturamento_total.pack(side="right", padx=15)

        dash_trees_frame = tk.Frame(tab_dash, bg=COL_WHITE)
        dash_trees_frame.pack(fill="both", expand=True, padx=10, pady=10)
        dash_trees_frame.columnconfigure(0, weight=1)
        dash_trees_frame.columnconfigure(1, weight=1)

        tk.Label(dash_trees_frame, text="Vendas por Dia", bg=COL_WHITE, fg=COL_TEXT_DARK, font=("Segoe UI", 10, "bold")).grid(row=0, column=0, sticky="w", pady=(5,0))
        tree_day = ttk.Treeview(dash_trees_frame, columns=("day", "count", "total"), show="headings", height=15)
        tree_day.heading("day", text="Data")
        tree_day.heading("count", text="Qtd Vendas")
        tree_day.heading("total", text="Faturamento")
        tree_day.column("day", width=120, anchor="w")
        tree_day.column("count", width=100, anchor="center")
        tree_day.column("total", width=120, anchor="e")
        tree_day.grid(row=1, column=0, sticky="nsew", padx=(0,5), pady=(6, 0))

        tk.Label(dash_trees_frame, text="Top Produtos (Mais rentáveis)", bg=COL_WHITE, fg=COL_TEXT_DARK, font=("Segoe UI", 10, "bold")).grid(row=0, column=1, sticky="w", pady=(5,0), padx=5)
        tree_top = ttk.Treeview(dash_trees_frame, columns=("barcode", "name", "qty", "rev"), show="headings", height=15)
        tree_top.heading("barcode", text="Código")
        tree_top.heading("name", text="Produto")
        tree_top.heading("qty", text="Qtd")
        tree_top.heading("rev", text="Faturamento")
        tree_top.column("barcode", width=120, anchor="w")
        tree_top.column("name", width=220, anchor="w")
        tree_top.column("qty", width=60, anchor="center")
        tree_top.column("rev", width=120, anchor="e")
        tree_top.grid(row=1, column=1, sticky="nsew", padx=5, pady=(6, 0))

        # ==========================================
        # ABA 2: GERENCIAMENTO E FILTROS (VENDAS)
        # ==========================================
        left_panel = tk.Frame(tab_manage, bg=COL_WHITE, width=350)
        left_panel.pack(side="left", fill="y", padx=10, pady=10)
        
        right_panel = tk.Frame(tab_manage, bg="#f9f9f9", highlightbackground="#ddd", highlightthickness=1)
        right_panel.pack(side="right", fill="both", expand=True, padx=10, pady=10)

        # ---- PAINEL DE FILTROS (Esquerda Superior) ----
        frame_filters = tk.LabelFrame(left_panel, text="Filtros de Busca", bg=COL_WHITE, font=("Segoe UI", 9, "bold"), padx=10, pady=10)
        frame_filters.pack(fill="x", pady=(0, 10))

        tk.Label(frame_filters, text="Início (DD/MM/AAAA):", bg=COL_WHITE).grid(row=0, column=0, sticky="w", pady=2)
        v_dt_ini = tk.StringVar()
        tk.Entry(frame_filters, textvariable=v_dt_ini, width=14).grid(row=0, column=1, padx=5, pady=2)

        tk.Label(frame_filters, text="Fim (DD/MM/AAAA):", bg=COL_WHITE).grid(row=1, column=0, sticky="w", pady=2)
        v_dt_fim = tk.StringVar()
        tk.Entry(frame_filters, textvariable=v_dt_fim, width=14).grid(row=1, column=1, padx=5, pady=2)

        tk.Label(frame_filters, text="Cód. Produto:", bg=COL_WHITE).grid(row=2, column=0, sticky="w", pady=2)
        v_cod_filtro = tk.StringVar()
        tk.Entry(frame_filters, textvariable=v_cod_filtro, width=14).grid(row=2, column=1, padx=5, pady=2)

        tk.Label(frame_filters, text="Status:", bg=COL_WHITE).grid(row=3, column=0, sticky="w", pady=2)
        cb_status = ttk.Combobox(frame_filters, values=["TODAS", "ATIVA", "CANCELADA"], width=11, state="readonly")
        cb_status.current(0)
        cb_status.grid(row=3, column=1, padx=5, pady=2)

        # ---- LISTA DE VENDAS (Esquerda Inferior) ----
        tree_sales = ttk.Treeview(left_panel, columns=("id", "when", "total", "status"), show="headings", height=15)
        tree_sales.heading("id", text="#")
        tree_sales.heading("when", text="Data/Hora")
        tree_sales.heading("total", text="Total")
        tree_sales.heading("status", text="Status")
        tree_sales.column("id", width=40, anchor="center")
        tree_sales.column("when", width=130, anchor="center")
        tree_sales.column("total", width=80, anchor="e")
        tree_sales.column("status", width=80, anchor="center")
        tree_sales.pack(fill="both", expand=True, pady=(6,0))

        # ---- PAINEL DE DETALHES (Direita) ----
        lbl_det_title = tk.Label(right_panel, text="Selecione ou filtre uma venda", bg="#f9f9f9", fg="#666", font=("Segoe UI", 14, "bold"))
        lbl_det_title.pack(pady=20)

        frame_det_info = tk.Frame(right_panel, bg="#f9f9f9")
        lbl_det_id = tk.Label(frame_det_info, text="", bg="#f9f9f9", font=("Segoe UI", 11))
        lbl_det_id.grid(row=0, column=0, sticky="w", padx=10, pady=2)
        lbl_det_date = tk.Label(frame_det_info, text="", bg="#f9f9f9", font=("Segoe UI", 11))
        lbl_det_date.grid(row=1, column=0, sticky="w", padx=10, pady=2)
        lbl_det_status = tk.Label(frame_det_info, text="", bg="#f9f9f9", font=("Segoe UI", 11, "bold"))
        lbl_det_status.grid(row=2, column=0, sticky="w", padx=10, pady=2)
        lbl_det_pay = tk.Label(frame_det_info, text="", bg="#f9f9f9", font=("Segoe UI", 10, "italic"), fg="#444")
        lbl_det_pay.grid(row=3, column=0, sticky="w", padx=10, pady=(2, 10))

        frame_item_actions = tk.Frame(right_panel, bg="#f9f9f9")
        
        tree_items = ttk.Treeview(right_panel, columns=("cod", "desc", "qty", "un", "tot"), show="headings", height=8)
        tree_items.heading("cod", text="Código")
        tree_items.heading("desc", text="Descrição")
        tree_items.heading("qty", text="Qtd")
        tree_items.heading("un", text="Vl. Un")
        tree_items.heading("tot", text="Vl. Tot")
        tree_items.column("cod", width=100)
        tree_items.column("desc", width=200)
        tree_items.column("qty", width=60, anchor="center")
        tree_items.column("un", width=80, anchor="e")
        tree_items.column("tot", width=80, anchor="e")

        frame_main_actions = tk.Frame(right_panel, bg="#f9f9f9")
        current_sale_data = {"id": None, "items": [], "total": 0, "date": "", "status": "", "payment_method": "", "discount": 0.0}

        def parse_br_date(d_str):
            if not d_str: return None
            try:
                return datetime.strptime(d_str.strip(), "%d/%m/%Y").strftime("%Y-%m-%d")
            except:
                return None

        def load_dashboard():
            ds = parse_br_date(v_dash_dt_ini.get())
            de = parse_br_date(v_dash_dt_fim.get())

            if v_dash_dt_ini.get() and not ds:
                messagebox.showwarning("Data", "Data inicial inválida no Dashboard. Use DD/MM/AAAA", parent=win)
                return

            for i in tree_day.get_children(): tree_day.delete(i)
            for i in tree_top.get_children(): tree_top.delete(i)
            
            faturamento_total = 0.0

            try:
                for r in report_daily_totals_filtered(ds, de):
                    val = float(r["total_day"])
                    faturamento_total += val
                    tree_day.insert("", "end", values=(r["day"], int(r["sales_count"]), self._fmt_brl(val)))
                
                for r in report_top_products_filtered(ds, de, 20):
                    tree_top.insert("", "end", values=(r["barcode"], r["name"], self._fmt_qty(float(r["qty_sum"])), self._fmt_brl(float(r["revenue"]))))
                
                lbl_faturamento_total.config(text=f"Faturamento no Período: {self._fmt_brl(faturamento_total)}")

            except Exception as e:
                messagebox.showerror("Erro Dashboard", str(e), parent=win)

        tk.Button(dash_filter_frame, text="🔍 Filtrar Dashboard", command=load_dashboard, bg="#0d568c", fg="white", font=("Segoe UI", 9, "bold"), relief="flat", padx=10).pack(side="left", padx=5)

        def action_filter():
            ds = parse_br_date(v_dt_ini.get())
            de = parse_br_date(v_dt_fim.get())
            bc = v_cod_filtro.get().strip()
            st = cb_status.get()
            
            if v_dt_ini.get() and not ds:
                messagebox.showwarning("Data", "Data inicial inválida. Use DD/MM/AAAA", parent=win)
                return

            for i in tree_sales.get_children(): tree_sales.delete(i)
            try:
                results = search_sales_db(ds, de, bc, st)
                for r in results:
                    tag = "cancelada" if r["status"] == "CANCELADA" else "ativa"
                    tree_sales.insert("", "end", values=(r["id"], r["created_at"], self._fmt_brl(float(r["total"])), r["status"]), tags=(tag,))
                tree_sales.tag_configure("cancelada", foreground="#c62828", font=("Segoe UI", 9, "overstrike"))
            except Exception as e:
                messagebox.showerror("Erro", str(e), parent=win)

        tk.Button(frame_filters, text="🔍 Aplicar Filtros", command=action_filter, bg="#e6eef7", relief="flat").grid(row=4, column=0, columnspan=2, pady=(10,0), sticky="ew")

        def refresh_sale_details(sale_id):
            try:
                sale, items = get_sale_full(sale_id)
                current_sale_data["id"] = sale_id
                current_sale_data["items"] = items
                current_sale_data["total"] = sale["total"]
                current_sale_data["date"] = sale["created_at"]
                current_sale_data["status"] = sale.get("status", "ATIVA") or "ATIVA"
                current_sale_data["payment_method"] = sale.get("payment_method", "Dinheiro")
                current_sale_data["discount"] = float(sale.get("discount", 0.0))

                lbl_det_title.pack_forget()
                frame_det_info.pack(fill="x", pady=5)
                
                if current_sale_data["status"] == "ATIVA":
                    frame_item_actions.pack(fill="x", padx=10, pady=(5,0))
                else:
                    frame_item_actions.pack_forget()
                    
                tree_items.pack(fill="both", expand=True, padx=10, pady=5)
                frame_main_actions.pack(fill="x", pady=15, padx=10)

                str_desc = f" | Desc. Geral: -{self._fmt_brl(current_sale_data['discount'])}" if current_sale_data['discount'] > 0 else ""
                lbl_det_id.config(text=f"Venda No: {sale_id:06d}  |  Total Pago: {self._fmt_brl(float(sale['total']))}{str_desc}")
                lbl_det_date.config(text=f"Data/Hora: {sale['created_at']}")
                lbl_det_pay.config(text=f"Forma de Pagamento: {current_sale_data['payment_method']}")
                
                if current_sale_data["status"] == "CANCELADA":
                    lbl_det_status.config(text="Status: CANCELADA", fg="#c62828")
                    btn_toggle_status.config(text="🔄 Reabrir Venda", bg="#f57c00")
                else:
                    lbl_det_status.config(text="Status: ATIVA", fg="#2e7d32")
                    btn_toggle_status.config(text="❌ Cancelar Venda", bg="#c62828")

                for i in tree_items.get_children(): tree_items.delete(i)
                for it in items:
                    tree_items.insert("", "end", values=(
                        it["barcode"], it["name"], self._fmt_qty(float(it["qty"])),
                        self._fmt_brl(float(it["unit_price"])), self._fmt_brl(float(it["line_total"]))
                    ))
            except Exception as e:
                messagebox.showerror("Erro", str(e), parent=win)

        def on_sale_select(event):
            selected = tree_sales.selection()
            if not selected: return
            refresh_sale_details(tree_sales.item(selected[0])['values'][0])

        tree_sales.bind("<<TreeviewSelect>>", on_sale_select)

        def action_add_item():
            b_str = simpledialog.askstring("Adicionar Produto", "Digite o CÓDIGO DE BARRAS:", parent=win)
            if not b_str: return
            try:
                q_str = simpledialog.askstring("Adicionar Produto", "Quantidade:", initialvalue="1", parent=win)
                if not q_str: return
                new_q = float(q_str.replace(",", "."))
                prod = fetch_product(b_str)
                if not prod: raise ValueError("Produto não encontrado no cadastro.")
                
                p_str = simpledialog.askstring("Adicionar Produto", f"Preço Unitário ({prod['name']}):", initialvalue=self._fmt_num_br(prod['price']), parent=win)
                if not p_str: return
                new_p = self._parse_brl_to_float(p_str)
                
                add_item_to_sale_db(current_sale_data["id"], b_str, new_q, new_p)
                refresh_sale_details(current_sale_data["id"]) 
                action_filter() 
                load_dashboard()
            except Exception as e:
                messagebox.showerror("Erro", f"Falha ao adicionar:\n{e}", parent=win)

        def action_edit_item():
            sel = tree_items.selection()
            if not sel: return messagebox.showwarning("Aviso", "Selecione um item da lista primeiro.", parent=win)
            item = tree_items.item(sel[0])['values']
            barcode, desc, old_q, old_p = str(item[0]), item[1], str(item[2]), str(item[3])
            try:
                q_str = simpledialog.askstring("Editar Item", f"Nova Quantidade para {desc}:", initialvalue=old_q, parent=win)
                if not q_str: return
                new_q = float(q_str.replace(",", "."))
                
                p_str = simpledialog.askstring("Editar Item", f"Novo Preço Un. para {desc}:", initialvalue=old_p.replace("R$ ", ""), parent=win)
                if not p_str: return
                new_p = self._parse_brl_to_float(p_str)
                
                update_item_in_sale_db(current_sale_data["id"], barcode, new_q, new_p)
                refresh_sale_details(current_sale_data["id"])
                action_filter()
                load_dashboard()
            except Exception as e:
                messagebox.showerror("Erro", f"Falha ao editar:\n{e}", parent=win)

        def action_del_item():
            sel = tree_items.selection()
            if not sel: return
            barcode, desc = str(tree_items.item(sel[0])['values'][0]), tree_items.item(sel[0])['values'][1]
            if messagebox.askyesno("Remover", f"Remover o item '{desc}' desta venda?", parent=win):
                try:
                    delete_item_from_sale_db(current_sale_data["id"], barcode)
                    refresh_sale_details(current_sale_data["id"])
                    action_filter()
                    load_dashboard()
                except Exception as e:
                    messagebox.showerror("Erro", f"Falha ao remover:\n{e}", parent=win)

        tk.Button(frame_item_actions, text="➕ Adicionar Produto", command=action_add_item, bg="#e6eef7", relief="flat").pack(side="left", padx=2)
        tk.Button(frame_item_actions, text="✏️ Editar Selecionado", command=action_edit_item, bg="#e6eef7", relief="flat").pack(side="left", padx=2)
        tk.Button(frame_item_actions, text="🗑️ Remover Selecionado", command=action_del_item, bg="#ffebee", fg="#c62828", relief="flat").pack(side="left", padx=2)

        def action_reprint():
            if not current_sale_data["id"]: return
            print_receipt(
                current_sale_data["id"], 
                current_sale_data["items"], 
                current_sale_data["total"], 
                current_sale_data["total"], 
                0.0, 
                current_sale_data["date"], 
                current_sale_data["payment_method"],
                current_sale_data["discount"]
            )
            messagebox.showinfo("Reimpressão", f"Recibo {current_sale_data['id']} enviado para impressão.", parent=win)

        def action_toggle_status():
            if not current_sale_data["id"]: return
            if current_sale_data["status"] == "ATIVA":
                if messagebox.askyesno("Cancelar", "Deseja CANCELAR esta venda?", parent=win):
                    cancel_sale_db(current_sale_data["id"])
            else:
                if messagebox.askyesno("Reabrir", "Deseja REABRIR (Ativar) esta venda cancelada?", parent=win):
                    reopen_sale_db(current_sale_data["id"])
            
            refresh_sale_details(current_sale_data["id"])
            action_filter()
            load_dashboard()

        btn_reprint = tk.Button(frame_main_actions, text="🖨️ Reimprimir Recibo", command=action_reprint, bg="#0d568c", fg="white", relief="flat", padx=15, pady=8, font=("Segoe UI", 10, "bold"))
        btn_reprint.pack(side="left", padx=5)

        btn_toggle_status = tk.Button(frame_main_actions, text="Ação Status", command=action_toggle_status, fg="white", relief="flat", padx=15, pady=8, font=("Segoe UI", 10, "bold"))
        btn_toggle_status.pack(side="right", padx=5)

        load_dashboard()
        action_filter()

    def _open_method_selection_modal(self, subtotal_sale: float):
        result = {"method": None, "discount": 0.0}
        current_total = [subtotal_sale]

        win = tk.Toplevel(self)
        win.title("Forma de Pagamento")
        win.resizable(False, False)
        win.configure(bg=COL_BG)
        win.transient(self)
        win.grab_set()

        w, h = 450, 430
        x = self.winfo_rootx() + (self.winfo_width() - w) // 2
        y = self.winfo_rooty() + (self.winfo_height() - h) // 2
        win.geometry(f"{w}x{h}+{x}+{y}")

        card = tk.Frame(win, bg=COL_WHITE, highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        card.pack(fill="both", expand=True, padx=16, pady=16)

        panel_title(card, "SELECIONE A FORMA DE PAGAMENTO").pack(fill="x")

        body = tk.Frame(card, bg=COL_WHITE)
        body.pack(fill="both", expand=True, padx=20, pady=10)

        lbl_sub = tk.Label(body, text=f"Subtotal: {self._fmt_brl(subtotal_sale)}", bg=COL_WHITE, fg="#666", font=("Segoe UI", 11))
        lbl_sub.pack(pady=(0, 2))
        
        lbl_total = tk.Label(body, text=f"Total: {self._fmt_brl(current_total[0])}", bg=COL_WHITE, fg="#0d568c", font=("Segoe UI", 22, "bold"))
        lbl_total.pack(pady=(0, 15))

        def select(method):
            result["method"] = method
            win.destroy()

        btn_dinheiro = tk.Button(body, text="[ 1 ]  Dinheiro", command=lambda: select("Dinheiro"), bg="#2e7d32", fg="white", font=("Segoe UI", 12, "bold"), relief="flat", pady=8)
        btn_dinheiro.pack(fill="x", pady=4)

        btn_credito = tk.Button(body, text="[ 2 ]  Cartão de Crédito", command=lambda: select("Cartão de Crédito"), bg="#0d568c", fg="white", font=("Segoe UI", 12, "bold"), relief="flat", pady=8)
        btn_credito.pack(fill="x", pady=4)

        btn_debito = tk.Button(body, text="[ 3 ]  Cartão de Débito", command=lambda: select("Cartão de Débito"), bg="#1976d2", fg="white", font=("Segoe UI", 12, "bold"), relief="flat", pady=8)
        btn_debito.pack(fill="x", pady=4)

        btn_pix = tk.Button(body, text="[ 4 ]  PIX", command=lambda: select("PIX"), bg="#00897b", fg="white", font=("Segoe UI", 12, "bold"), relief="flat", pady=8)
        btn_pix.pack(fill="x", pady=4)

        def apply_discount(*_):
            val = simpledialog.askstring(
                "Desconto Geral", 
                f"Subtotal: {self._fmt_brl(subtotal_sale)}\n\nDigite o NOVO VALOR FINAL a ser cobrado (R$):", 
                parent=win
            )
            if val:
                try:
                    # Usa a função nativa para aceitar "R$ 90,00", "90.00" ou "90"
                    new_total = self._parse_brl_to_float(val) 
                    
                    if new_total < 0 or new_total > subtotal_sale:
                        raise ValueError()
                    
                    # O sistema calcula automaticamente de quanto foi o desconto
                    desc = subtotal_sale - new_total
                    
                    result["discount"] = desc
                    current_total[0] = new_total
                    
                    if desc > 0:
                        lbl_sub.config(text=f"Subtotal: {self._fmt_brl(subtotal_sale)} | Desc: -{self._fmt_brl(desc)}")
                    else:
                        lbl_sub.config(text=f"Subtotal: {self._fmt_brl(subtotal_sale)}")
                        
                    lbl_total.config(text=f"Total a Pagar: {self._fmt_brl(current_total[0])}")
                except:
                    messagebox.showwarning("Erro", "Valor inválido. Informe um valor que seja menor ou igual ao subtotal da compra.", parent=win)

        tk.Label(body, text="[ F8 ] Aplicar Desconto Geral", bg=COL_WHITE, fg="#d84315", font=("Segoe UI", 9, "bold")).pack(pady=(15, 0))

        win.bind("1", lambda e: select("Dinheiro"))
        win.bind("2", lambda e: select("Cartão de Crédito"))
        win.bind("3", lambda e: select("Cartão de Débito"))
        win.bind("4", lambda e: select("PIX"))
        win.bind("<KP_1>", lambda e: select("Dinheiro")) 
        win.bind("<KP_2>", lambda e: select("Cartão de Crédito"))
        win.bind("<KP_3>", lambda e: select("Cartão de Débito"))
        win.bind("<KP_4>", lambda e: select("PIX"))
        win.bind("<F8>", apply_discount)
        win.bind("<Escape>", lambda e: win.destroy())

        win.focus_force()  
        self.wait_window(win)
        return result

    def _open_payment_modal(self, total_sale: float, method: str):
        result = {"received": None}

        win = tk.Toplevel(self)
        win.title("Confirmar Pagamento")
        win.resizable(False, False)
        win.configure(bg=COL_BG)
        win.transient(self)
        win.grab_set()

        w, h = 420, 360
        x = self.winfo_rootx() + (self.winfo_width() - w) // 2
        y = self.winfo_rooty() + (self.winfo_height() - h) // 2
        win.geometry(f"{w}x{h}+{x}+{y}")

        card = tk.Frame(win, bg=COL_WHITE, highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        card.pack(fill="both", expand=True, padx=16, pady=16)

        panel_title(card, "PAGAMENTO / TROCO").pack(fill="x")

        body = tk.Frame(card, bg=COL_WHITE)
        body.pack(fill="both", expand=True, padx=20, pady=20)

        tk.Label(body, text="TOTAL A PAGAR", bg=COL_WHITE, fg="#666", font=("Segoe UI", 10, "bold")).pack()
        tk.Label(body, text=self._fmt_brl(total_sale), bg=COL_WHITE, fg="#0d568c", font=("Segoe UI", 26, "bold")).pack(pady=(0, 10))

        tk.Label(body, text=f"Forma escolhida: {method}", bg=COL_WHITE, fg="#ff9800", font=("Segoe UI", 11, "bold")).pack(pady=(0, 15))

        tk.Label(body, text="VALOR RECEBIDO", bg=COL_WHITE, fg=COL_TEXT_DARK, font=("Segoe UI", 10, "bold")).pack(anchor="w")

        v_received = tk.StringVar(value=self._fmt_num_br(total_sale))
        
        entry_box = tk.Frame(body, bg=COL_WHITE, highlightbackground="#ccc", highlightthickness=1)
        entry_box.pack(fill="x", pady=(6, 10))

        entry = tk.Entry(entry_box, textvariable=v_received, font=("Segoe UI", 18), bd=0, relief="flat", justify="right")
        entry.pack(fill="x", padx=10, ipady=10)
        
        v_change_text = tk.StringVar(value="TROCO R$ 0,00")
        lbl_change = tk.Label(body, textvariable=v_change_text, bg=COL_WHITE, fg="#666", font=("Segoe UI", 10, "bold"))
        lbl_change.pack(anchor="w", pady=(2, 10))

        if method != "Dinheiro":
            entry.config(state="disabled")

        def recalc(*_):
            txt = v_received.get().strip()
            if not txt:
                v_change_text.set("TROCO R$ 0,00")
                lbl_change.config(fg="#666")
                return
            try:
                val = float(txt.replace(".", "").replace(",", "."))
                change = val - total_sale
                if change < 0:
                    v_change_text.set(f"FALTA {self._fmt_brl(abs(change))}")
                    lbl_change.config(fg="#c62828")  
                else:
                    v_change_text.set(f"TROCO {self._fmt_brl(change)}")
                    lbl_change.config(fg="#2e7d32")  
            except:
                v_change_text.set("TROCO R$ 0,00")
                lbl_change.config(fg="#666")

        v_received.trace_add("write", recalc)
        
        first_key = {"done": False}
        def on_first_key(event):
            if not first_key["done"] and event.char and event.char.isdigit() and method == "Dinheiro":
                entry.delete(0, tk.END)
                first_key["done"] = True

        entry.bind("<KeyPress>", on_first_key)
        entry.bind("<KeyRelease>", lambda e: recalc())

        btns = tk.Frame(body, bg=COL_WHITE)
        btns.pack(fill="x", pady=(10, 0))

        def confirm():
            try:
                val = self._parse_brl_to_float(v_received.get())
                if val < 0: raise ValueError()
            except:
                messagebox.showwarning("Valor inválido", "Informe um valor recebido válido.", parent=win)
                return
            result["received"] = val
            win.destroy()

        def cancel():
            win.destroy()

        tk.Button(btns, text="Voltar (Esc)", command=cancel, bg="#e6eef7", fg=COL_TEXT_DARK, relief="flat", padx=14, pady=8).pack(side="right", padx=(8, 0))
        tk.Button(btns, text="Confirmar (Enter)", command=confirm, bg="#0d568c", fg="white", relief="flat", padx=16, pady=8).pack(side="right")

        win.bind("<Return>", lambda e: confirm())
        win.bind("<Escape>", lambda e: cancel())

        if method == "Dinheiro":
            entry.focus_set()
        else:
            win.focus_force() 
            
        self.wait_window(win)
        return result["received"]

    def on_finalize_sale(self):
        if not self.cart_items:
            messagebox.showinfo("Venda vazia", "Não há itens para finalizar.")
            self.focus_scanner()
            return

        subtotal_sale = sum(i["qty"] * i["unit_price"] for i in self.cart_items)

        selection = self._open_method_selection_modal(subtotal_sale)
        
        if not selection["method"]:
            self.focus_scanner()
            return

        method = selection["method"]
        global_discount = selection["discount"]
        
        total_sale = subtotal_sale - global_discount

        received = self._open_payment_modal(total_sale, method)
        
        if received is None:
            self.focus_scanner()
            return

        if received < total_sale:
            ok = messagebox.askyesno(
                "Valor menor que o total",
                f"O valor recebido ({self._fmt_brl(received)}) é menor que o total ({self._fmt_brl(total_sale)}).\n\n"
                "Deseja registrar mesmo assim?",
                parent=self
            )
            if not ok:
                self.focus_scanner()
                return

        change = max(0.0, received - total_sale)

        self.received_amount = received
        self.change_amount = change
        self.set_received(self._fmt_brl(received))
        self.set_change(self._fmt_brl(change))

        try:
            sale_id, total_db, when = create_sale(self.cart_items, method, global_discount)
            
            print_receipt(sale_id, self.cart_items, total_db, received, change, when, method, global_discount)
            
        except Error as e:
            messagebox.showerror("Erro ao salvar venda", f"Falha ao registrar venda.\n\n{e}")
            return

        self._open_sale_confirmed(
            sale_id=sale_id,
            total=total_db,
            received=received,
            change=change,
            when=when,
            method=method
        )

        self.on_new_sale()
        
    def _open_sale_confirmed(self, sale_id, total, received, change, when, method):
        win = tk.Toplevel(self)
        win.title("Venda confirmada")
        win.resizable(False, False)
        win.configure(bg=COL_BG)
        win.transient(self)
        win.grab_set()

        w, h = 420, 360
        x = self.winfo_rootx() + (self.winfo_width() - w) // 2
        y = self.winfo_rooty() + (self.winfo_height() - h) // 2
        win.geometry(f"{w}x{h}+{x}+{y}")

        card = tk.Frame(
            win,
            bg=COL_WHITE,
            highlightbackground=COL_PANEL_EDGE,
            highlightthickness=1
        )
        card.pack(fill="both", expand=True, padx=16, pady=16)

        panel_title(card, "VENDA CONFIRMADA").pack(fill="x")

        body = tk.Frame(card, bg=COL_WHITE)
        body.pack(fill="both", expand=True, padx=20, pady=10)

        tk.Label(
            body,
            text="✔",
            bg=COL_WHITE,
            fg="#2e7d32",
            font=("Segoe UI", 28, "bold")
        ).pack()

        tk.Label(
            body,
            text=self._fmt_brl(total),
            bg=COL_WHITE,
            fg="#0d568c",
            font=("Segoe UI", 26, "bold")
        ).pack(pady=(4, 0))

        tk.Label(
            body,
            text=f"Pagamento: {method}",
            bg=COL_WHITE,
            fg="#666",
            font=("Segoe UI", 10, "italic")
        ).pack(pady=(0, 10))

        info = tk.Frame(body, bg=COL_WHITE)
        info.pack(fill="x", pady=(0, 10))

        def row(label, value):
            r = tk.Frame(info, bg=COL_WHITE)
            r.pack(fill="x", pady=2)
            tk.Label(
                r, text=label,
                bg=COL_WHITE, fg="#666",
                font=("Segoe UI", 10)
            ).pack(side="left")
            tk.Label(
                r, text=value,
                bg=COL_WHITE, fg=COL_TEXT_DARK,
                font=("Segoe UI", 10, "bold")
            ).pack(side="right")

        if method == "Dinheiro":
            row("Recebido", self._fmt_brl(received))
            row("Troco", self._fmt_brl(change))

        sep = tk.Frame(body, bg="#e0e0e0", height=1)
        sep.pack(fill="x", pady=(4, 8))

        tk.Label(
            body,
            text=when,
            bg=COL_WHITE,
            fg="#555",
            font=("Segoe UI", 9)
        ).pack(pady=(0, 8))

        btn = tk.Button(
            body,
            text="Iniciando nova venda...", 
            command=win.destroy,
            bg="#0d568c",
            fg="white",
            relief="flat",
            padx=24,
            pady=10
        )
        btn.pack()

        win.bind("<Return>", lambda e: win.destroy())
        win.bind("<Escape>", lambda e: win.destroy())

        btn.focus_set()
        
        # O segredo do fechamento automático:
        win.after(1500, win.destroy) 
        
        self.wait_window(win)

    def _render_cart(self):
        items_for_ui = []
        total_sale = 0.0

        for it in self.cart_items:
            line_total = it["qty"] * it["unit_price"]
            total_sale += line_total

            items_for_ui.append({
                "barcode": it["barcode"],
                "name": it["name"],
                "qty": it["qty"],
                "unit_price": it["unit_price"],
                "line_total": line_total,
                "qty_str": self._fmt_qty(it["qty"]),
                "unit_str": self._fmt_brl(it["unit_price"]),
                "total_str": self._fmt_brl(line_total),
            })

        self.render_items(items_for_ui)
        self.set_subtotal(self._fmt_num_br(total_sale))

        if self.received_amount is None:
            received = total_sale
        else:
            received = float(self.received_amount)

        change = max(0.0, received - total_sale)

        self.set_received(self._fmt_brl(received))
        self.set_change(self._fmt_brl(change))

    def _post_add_reset(self):
        self.next_qty = 1.0
        self.clear_inputs()
        self.focus_scanner()

    def _refresh_ui_totals(self):
        self._render_cart()

# =========================
# Main
# =========================
def main():
    app = MercadoPDV()
    app.mainloop()

if __name__ == "__main__":
    main()