# pdv_layout.py
import os
import tkinter as tk
from tkinter import ttk
from tkinter import ttk, messagebox

# Pillow opcional (logo)
try:
    from PIL import Image, ImageTk
    PIL_OK = True
except Exception:
    PIL_OK = False


# =========================
# Paleta e fontes (estilo da referência)
# =========================
COL_BG = "#577aa6"
COL_HEADER = "#0b4f82"
COL_PANEL = "#0d568c"
COL_PANEL_EDGE = "#2b6ea1"
COL_WHITE = "#ffffff"
COL_SOFT = "#eef3f9"
COL_TEXT_DARK = "#0b2d4a"

FONT_TITLE = ("Segoe UI", 22, "bold")
FONT_PANEL = ("Segoe UI", 10, "bold")
FONT_VALUE = ("Segoe UI", 14, "bold")
FONT_BIGTOTAL = ("Segoe UI", 24, "bold")
FONT_VALUE_PAY = ("Segoe UI", 18, "bold")


def panel_title(parent, text):
    """Barra de título azul dos painéis."""
    f = tk.Frame(parent, bg=COL_PANEL,
                 highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
    lbl = tk.Label(f, text=text, bg=COL_PANEL, fg="white",
                   font=FONT_PANEL, anchor="w", padx=8)
    lbl.pack(fill="both", expand=True)
    return f


class PDVLayoutBase(tk.Tk):
    """
    Layout inspirado no design da imagem.
    Esta classe NÃO implementa regras de negócio.
    Ela expõe callbacks para serem implementados no arquivo de lógica.
    """

    def __init__(self):
        super().__init__()
        self.title("PDV • Layout")
        self.geometry("1100x720")
        self.minsize(980, 640)
        self.configure(bg=COL_BG)

        self.logo_img = None

        # controle do auto-fit
        self._fit_running = True
        self._fit_started = False

        self._style_ttk()
        self._build_ui()
        self._bind_ui_events()

        base_dir = os.path.dirname(os.path.abspath(__file__))
        logo_path = os.path.join(base_dir, "logo.png")
        if os.path.exists(logo_path):
            self.set_logo(logo_path)
        else:
            self._set_logo_fallback(text="logo.png não encontrado")


    # -----------------
    # Style
    # -----------------
    def bind_cart_double_click(self, callback):
        self.tree.bind("<Double-1>", lambda e: callback())


    def _style_ttk(self):
        style = ttk.Style(self)
        try:
            style.theme_use("clam")
        except:
            pass

        style.configure("Treeview",
                        background=COL_WHITE,
                        fieldbackground=COL_WHITE,
                        foreground=COL_TEXT_DARK,
                        rowheight=24)

        style.configure("Treeview.Heading",
                        background="#dfe9f5",
                        foreground=COL_TEXT_DARK,
                        font=("Segoe UI", 9, "bold"))

    # -----------------
    # UI
    # -----------------
    def _build_ui(self):
        # HEADER
        header = tk.Frame(self, bg=COL_HEADER, height=70)
        header.pack(fill="x", side="top")

        tk.Label(header, text="V10 • PDV",
                 bg=COL_HEADER, fg="white",
                 font=("Segoe UI", 26, "bold"),
                 padx=18).pack(side="left")

        tk.Label(header, text="SISTEMA DE MERCADO",
                 bg=COL_HEADER, fg="#cfe3f7",
                 font=("Segoe UI", 10, "bold")).pack(side="left", padx=(0, 20))

        # BARRA "CAIXA ABERTO"
        bar_wrap = tk.Frame(self, bg=COL_BG)
        bar_wrap.pack(fill="x", padx=14, pady=(12, 6))

        caixa_bar = tk.Frame(bar_wrap, bg=COL_WHITE, height=70,
                             highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        caixa_bar.pack(fill="x")

        tk.Label(caixa_bar, text="CAIXA ABERTO",
                 bg=COL_WHITE, fg=COL_TEXT_DARK,
                 font=FONT_TITLE).pack(expand=True)

        # MAIN GRID
        main = tk.Frame(self, bg=COL_BG)
        main.pack(fill="both", expand=True, padx=14, pady=8)

        # Mantém o layout original: 3 / 3 / 6
        main.columnconfigure(0, weight=3, uniform="col")
        main.columnconfigure(1, weight=3, uniform="col")
        main.columnconfigure(2, weight=6, uniform="col")
        main.rowconfigure(0, weight=8)
        main.rowconfigure(1, weight=2)
        main.rowconfigure(2, weight=3)  # mais altura pro rodapé


        # LEFT: LOGO
        left_logo = tk.Frame(main, bg=COL_WHITE,
                             highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        left_logo.grid(row=0, column=0, sticky="nsew", padx=(0, 8), pady=(0, 8))

        self.logo_label = tk.Label(left_logo, bg=COL_WHITE)
        self.logo_label.pack(fill="both", expand=True, padx=18, pady=18)
        self._set_logo_fallback()

        # MIDDLE: BARCODE + VALUES
        mid = tk.Frame(main, bg=COL_BG)
        mid.grid(row=0, column=1, sticky="nsew", padx=(0, 8), pady=(0, 8))
        mid.columnconfigure(0, weight=1)  # <<< ESSENCIAL: estica as 3 caixas pra largura total
        mid.rowconfigure(0, weight=2)
        mid.rowconfigure(1, weight=3)
        mid.rowconfigure(2, weight=3)

        # Código de Barras
        p_cb = tk.Frame(mid, bg=COL_WHITE,
                        highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        p_cb.grid(row=0, column=0, sticky="nsew", pady=(0, 8))
        panel_title(p_cb, "CÓDIGO DE BARRAS").pack(fill="x")

        self.barcode_var = tk.StringVar()
        self.entry_barcode = tk.Entry(p_cb, textvariable=self.barcode_var,
                                      font=("Segoe UI", 16),
                                      relief="flat", bg=COL_WHITE)
        self.entry_barcode.pack(fill="both", expand=True, padx=10, pady=10)

        # Valor unitário
        p_vu = tk.Frame(mid, bg=COL_WHITE,
                        highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        p_vu.grid(row=1, column=0, sticky="nsew", pady=(0, 8))
        panel_title(p_vu, "VALOR UNITÁRIO").pack(fill="x")

        self.vu_var = tk.StringVar(value="R$ 0,00")
        box_vu = tk.Frame(p_vu, bg=COL_SOFT)
        box_vu.pack(fill="both", expand=True, padx=10, pady=10)
        tk.Label(box_vu, textvariable=self.vu_var,
                 bg=COL_SOFT, fg=COL_TEXT_DARK,
                 font=FONT_VALUE, anchor="e").pack(fill="both", expand=True, padx=10)

        # Total do item
        p_ti = tk.Frame(mid, bg=COL_WHITE,
                        highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        p_ti.grid(row=2, column=0, sticky="nsew")
        panel_title(p_ti, "TOTAL DO ITEM").pack(fill="x")

        self.ti_var = tk.StringVar(value="R$ 0,00")
        box_ti = tk.Frame(p_ti, bg=COL_SOFT)
        box_ti.pack(fill="both", expand=True, padx=10, pady=10)
        tk.Label(box_ti, textvariable=self.ti_var,
                 bg=COL_SOFT, fg=COL_TEXT_DARK,
                 font=FONT_VALUE, anchor="e").pack(fill="both", expand=True, padx=10)

        # RIGHT: LISTA DE PRODUTOS
        right = tk.Frame(main, bg=COL_WHITE,
                         highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        right.grid(row=0, column=2, sticky="nsew", pady=(0, 8))
        panel_title(right, "LISTA DE PRODUTOS").pack(fill="x")

        cols = ("n", "codigo", "descricao", "qtd", "unit", "total")
        self.tree = ttk.Treeview(right, columns=cols, show="headings")
        self.tree.pack(fill="both", expand=True, padx=8, pady=8)

        self.tree.heading("n", text="Nº Item")
        self.tree.heading("codigo", text="Código")
        self.tree.heading("descricao", text="Descrição")
        self.tree.heading("qtd", text="Qtd")
        self.tree.heading("unit", text="Vr. Unit.")
        self.tree.heading("total", text="Total")

        # Fixos (não mudam)
        self._w_n = 60
        self._w_qtd = 70
        self._w_unit = 90
        self._w_total = 90

        # Base mínima (a gente recalcula)
        self._min_codigo = 140
        self._min_desc = 260

        self.tree.column("n", width=self._w_n, anchor="center", stretch=False)
        self.tree.column("qtd", width=self._w_qtd, anchor="center", stretch=False)
        self.tree.column("unit", width=self._w_unit, anchor="e", stretch=False)
        self.tree.column("total", width=self._w_total, anchor="e", stretch=False)

        # estes dois vão ser reajustados pra “encostar no fim”
        self.tree.column("codigo", width=self._min_codigo, anchor="w", stretch=False)
        self.tree.column("descricao", width=self._min_desc, anchor="w", stretch=False)

        # ROW 1: CÓDIGO (col 0) + entrada lateral (col 1) -> alinhado com as colunas do topo
        p_code_label = tk.Frame(main, bg=COL_WHITE,
                                highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        p_code_label.grid(row=1, column=0, sticky="nsew", padx=(0, 8), pady=(0, 8))
        panel_title(p_code_label, "CÓDIGO").pack(fill="x")

        self.codigo_var = tk.StringVar(value="00000")
        box_code = tk.Frame(p_code_label, bg=COL_SOFT)
        box_code.pack(fill="both", expand=True, padx=10, pady=10)
        tk.Label(box_code, textvariable=self.codigo_var,
                bg=COL_SOFT, fg=COL_TEXT_DARK,
                font=("Segoe UI", 16, "bold"),
                anchor="center").pack(fill="both", expand=True)

        p_code_entry = tk.Frame(main, bg=COL_WHITE,
                                highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        p_code_entry.grid(row=1, column=1, sticky="nsew", padx=(0, 8), pady=(0, 8))
        panel_title(p_code_entry, "").pack(fill="x")

        self.side_var = tk.StringVar()
        self.entry_side = tk.Entry(p_code_entry, textvariable=self.side_var,
                                font=("Segoe UI", 16),
                                relief="flat", bg=COL_WHITE)
        self.entry_side.pack(fill="both", expand=True, padx=10, pady=10)


        # ROW 1 RIGHT: SUBTOTAL
        subtotal = tk.Frame(main, bg=COL_WHITE,
                            highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        subtotal.grid(row=1, column=2, sticky="nsew", pady=(0, 8))

        panel_title(subtotal, "SUBTOTAL").pack(fill="x")
        body_sub = tk.Frame(subtotal, bg=COL_SOFT)
        body_sub.pack(fill="both", expand=True, padx=10, pady=10)

        self.sub_var = tk.StringVar(value="0,00")
        tk.Label(body_sub, textvariable=self.sub_var,
                 bg=COL_SOFT, fg=COL_TEXT_DARK,
                 font=FONT_BIGTOTAL, anchor="e").pack(fill="both", expand=True, padx=10)

        # ROW 2 LEFT/MID: atalhos (visual)
        shortcuts = tk.Frame(main, bg=COL_WHITE,
                             highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        shortcuts.grid(row=2, column=0, columnspan=2, sticky="nsew", padx=(0, 8))
        shortcuts.columnconfigure((0, 1, 2), weight=1)

        self._shortcut_box(shortcuts, 0, [
            "F2 - Cadastro Produto",
            "F3/DEL - Excluir Item",
            "F4 - Inserir Quantidade",
            "F5 - Nova Venda",
        ])
        self._shortcut_box(shortcuts, 1, [
            "F7 - Relatórios",
            "",
            "Enter - Adicionar Item",
        ])
        self._shortcut_box(shortcuts, 2, [
            "F12 - Finalizar Venda",
        ])

        # ROW 2 RIGHT: TOTAL RECEBIDO + TROCO
        bottom_right = tk.Frame(main, bg=COL_BG)
        bottom_right.grid(row=2, column=2, sticky="nsew")

        bottom_right.columnconfigure(0, weight=1)
        bottom_right.columnconfigure(1, weight=1)
        bottom_right.rowconfigure(0, weight=1)  # faz esticar na vertical

        # --- TOTAL RECEBIDO ---
        recebido = tk.Frame(bottom_right, bg=COL_WHITE,
                            highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        recebido.grid(row=0, column=0, sticky="nsew", padx=(0, 8))

        panel_title(recebido, "TOTAL RECEBIDO").pack(fill="x")
        body_rec = tk.Frame(recebido, bg=COL_SOFT)
        body_rec.pack(fill="both", expand=True, padx=10, pady=10)

        self.recebido_var = tk.StringVar(value="R$ 0,00")
        tk.Label(body_rec, textvariable=self.recebido_var,
                bg=COL_SOFT, fg=COL_TEXT_DARK,
                font=FONT_VALUE_PAY, anchor="e").pack(fill="both", expand=True, padx=10)

        # --- TROCO ---
        troco = tk.Frame(bottom_right, bg=COL_WHITE,
                        highlightbackground=COL_PANEL_EDGE, highlightthickness=1)
        troco.grid(row=0, column=1, sticky="nsew")

        panel_title(troco, "TROCO").pack(fill="x")
        body_tr = tk.Frame(troco, bg=COL_SOFT)
        body_tr.pack(fill="both", expand=True, padx=10, pady=10)

        self.troco_var = tk.StringVar(value="R$ 0,00")
        tk.Label(body_tr, textvariable=self.troco_var,
                bg=COL_SOFT, fg=COL_TEXT_DARK,
                font=FONT_VALUE_PAY, anchor="e").pack(fill="both", expand=True, padx=10)


    def _shortcut_box(self, parent, col, lines):
        box = tk.Frame(parent, bg=COL_WHITE)
        box.grid(row=0, column=col, sticky="nsew", padx=8, pady=8)

        inner = tk.Frame(box, bg=COL_WHITE,
                         highlightbackground="#c9d8ea", highlightthickness=1)
        inner.pack(fill="both", expand=True, padx=6, pady=6)

        txt = "\n".join([l for l in lines if l is not None])
        tk.Label(inner, text=txt, bg=COL_WHITE, fg="#2b3e55",
                 font=("Segoe UI", 9), justify="left",
                 anchor="nw", padx=8, pady=8).pack(fill="both", expand=True)

    # =========================
    # >>> AUTO-FIT REAL (resolve o espaço vazio)
    # - roda em loop e força as colunas a ocuparem 100% do Treeview
    # =========================
    def _start_autofit(self):
        if self._fit_started:
            return
        self._fit_started = True
        self._autofit_tick()

    def _autofit_tick(self):
        if not self._fit_running:
            return
        self._fit_tree_columns()
        self.after(250, self._autofit_tick)  # roda sempre (leve e funciona)

    def _fit_tree_columns(self):
        if not hasattr(self, "tree") or not self.tree.winfo_exists():
            return

        self.update_idletasks()
        w = self.tree.winfo_width()
        if w < 300:
            return

        # sobra pra codigo+descricao
        fixed = self._w_n + self._w_qtd + self._w_unit + self._w_total

        # desconta um pouco (borda/padding/scrollbar quando aparecer)
        rem = w - fixed - 24
        if rem < (self._min_codigo + self._min_desc):
            # mínimo pra não quebrar
            codigo_w = self._min_codigo
            desc_w = max(self._min_desc, rem - codigo_w)
        else:
            # divide a sobra: 30% código / 70% descrição (fica bonito)
            codigo_w = max(self._min_codigo, int(rem * 0.30))
            desc_w = max(self._min_desc, rem - codigo_w)

        self.tree.column("n", width=self._w_n)
        self.tree.column("qtd", width=self._w_qtd)
        self.tree.column("unit", width=self._w_unit)
        self.tree.column("total", width=self._w_total)

        self.tree.column("codigo", width=codigo_w)
        self.tree.column("descricao", width=desc_w)

    # -----------------
    # Events/Shortcuts -> callbacks
    # -----------------
    def _bind_ui_events(self):
        self.entry_barcode.bind("<Return>", self._evt_barcode_enter)
        self.entry_side.bind("<Return>", self._evt_side_enter)

        self.bind("<F2>", lambda e: self.on_open_product_register())
        self.bind("<F3>", lambda e: self._confirm_remove_selected_item())
        self.bind("<Delete>", lambda e: self._confirm_remove_selected_item())
        self.bind("<F4>", lambda e: self.on_set_next_quantity())
        self.bind("<F5>", lambda e: self._confirm_new_sale())
        self.bind("<F7>", lambda e: self.on_open_reports())
        self.bind("<F12>", lambda e: self.on_finalize_sale())

    def _evt_barcode_enter(self, _=None):
        code = self.barcode_var.get().strip()
        if code:
            self.on_scan_code(code)
        return "break"

    def _evt_side_enter(self, _=None):
        code = self.side_var.get().strip()
        if code:
            self.on_scan_code(code)
        return "break"

    # =========================
    # Callbacks (sobrescreva no mercado.py)
    # =========================
    def on_scan_code(self, barcode: str):
        pass

    def on_open_product_register(self):
        pass

    def on_remove_selected_item(self):
        pass
    def _confirm_remove_selected_item(self):
        idx = self.get_selected_index()
        if idx is None:
            return

        if messagebox.askyesno(
            "Remover item",
            "Deseja remover o item selecionado?"
        ):
            self.on_remove_selected_item()
            
    def _confirm_new_sale(self):
        if not self.tree.get_children():
            self.on_new_sale()
            return

        if messagebox.askyesno(
            "Nova venda",
            "Deseja cancelar a venda atual e iniciar uma nova?"
        ):
            self.on_new_sale()


    def on_set_next_quantity(self):
        pass

    def on_new_sale(self):
        pass

    def on_open_reports(self):
        pass

    def on_finalize_sale(self):
        pass

    # =========================
    # Métodos utilitários p/ lógica atualizar UI
    # =========================
    def focus_scanner(self):
        self.entry_barcode.focus_set()
        self.entry_barcode.selection_range(0, "end")

    def clear_inputs(self):
        self.barcode_var.set("")
        self.side_var.set("")

    def set_code_display(self, code: str):
        self.codigo_var.set(code or "00000")

    def set_unit_price(self, value_brl: str):
        self.vu_var.set(value_brl)

    def set_item_total(self, value_brl: str):
        self.ti_var.set(value_brl)

    def set_subtotal(self, value_num_br: str):
        self.sub_var.set(value_num_br)

    def set_received(self, value_brl: str):
        self.recebido_var.set(value_brl)

    def set_change(self, value_brl: str):
        self.troco_var.set(value_brl)

    def render_items(self, items):
        for row in self.tree.get_children():
            self.tree.delete(row)

        for idx, it in enumerate(items, start=1):
            self.tree.insert("", "end", values=(
                idx,
                it.get("barcode", ""),
                it.get("name", ""),
                it.get("qty_str", it.get("qty", "")),
                it.get("unit_str", it.get("unit_price", "")),
                it.get("total_str", it.get("line_total", "")),
            ))

        # força ajuste logo após inserir
        self.after_idle(self._fit_tree_columns)

    def get_selected_index(self):
        sel = self.tree.selection()
        if not sel:
            return None
        return self.tree.index(sel[0])

    # =========================
    # Logo
    # =========================
    def set_logo(self, image_path, max_size=(360, 360)):
        if not PIL_OK:
            self._set_logo_fallback(text="Instale Pillow p/ logo")
            return
        if not os.path.exists(image_path):
            self._set_logo_fallback()
            return

        img = Image.open(image_path).convert("RGBA")
        img.thumbnail(max_size)
        self.logo_img = ImageTk.PhotoImage(img)
        self.logo_label.configure(image=self.logo_img, text="")

    def _set_logo_fallback(self, text="SUA LOGO AQUI"):
        self.logo_label.configure(
            image="",
            text=text,
            fg=COL_TEXT_DARK,
            font=("Segoe UI", 18, "bold")
        )
