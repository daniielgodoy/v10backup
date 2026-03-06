<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>V10 • PDV Mobile</title>
    <script src="https://unpkg.com/@zxing/library@latest"></script>
    <style>
        :root {
            --col-bg: #0d568c; --col-white: #ffffff; --col-soft: #f0f4f8; 
            --col-text-dark: #333333; --col-success: #2e7d32; --col-danger: #c62828;
            --col-overlay: rgba(0,0,0,0.7);
        }
        * { box-sizing: border-box; }
        
        /* A SOLUÇÃO DO LAYOUT MOBILE: Trava o body exatamente na área visível, sem rolar a página inteira */
        body { 
            font-family: 'Segoe UI', Tahoma, sans-serif; margin: 0; padding: 0; 
            background: var(--col-soft); color: var(--col-text-dark); 
            position: fixed; top: 0; bottom: 0; left: 0; right: 0;
            display: flex; flex-direction: column;
        }
        
        /* ================= CABEÇALHO ================= */
        .header { background: var(--col-bg); color: var(--col-white); padding: 10px 15px; display: flex; justify-content: space-between; align-items: center; z-index: 10; box-shadow: 0 2px 5px rgba(0,0,0,0.2);}
        .brand-area { display: flex; align-items: center; gap: 10px; font-weight: bold; font-size: 1.2rem; }
        .brand-area img { height: 35px; border-radius: 4px; background: white; padding: 2px; }
        .btn-header { background: rgba(255,255,255,0.2); border: 1px solid white; color: white; padding: 6px 12px; border-radius: 4px; font-weight: bold; cursor: pointer; }
        
        /* ================= CÂMERA ================= */
        .scanner-section { background: #111; display: flex; flex-direction: column; }
        .scannerFrame { position: relative; width: 100%; background: #000; height: 26vh; display: flex; justify-content: center; overflow: hidden; }
        #preview { width: 100%; height: 100%; object-fit: cover; }
        .overlay { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; }
        .scanBox { width: 70%; height: 50%; border: 2px solid rgba(255,255,255,0.7); border-radius: 10px; box-shadow: 0 0 0 9999px rgba(0,0,0,0.5); }
        .scanLine { position: absolute; left: 10px; right: 10px; top: 50%; height: 2px; background: rgba(29,122,252,0.9); box-shadow: 0 0 8px rgba(29,122,252,0.7); transform: translateY(-50%); animation: sweep 1.4s ease-in-out infinite alternate; }
        @keyframes sweep { from { top: 20%; opacity: 0.5; } to { top: 80%; opacity: 1; } }
        
        /* Controles da Câmera */
        .cam-controls { padding: 8px 15px; background: #222; color: white; display: flex; flex-wrap: wrap; gap: 10px; font-size: 0.85rem; align-items: center; justify-content: center; }
        .cam-controls button { background: #333; color: white; border: 1px solid #555; padding: 5px 10px; border-radius: 4px; cursor: pointer; }
        .cam-controls button.active-btn { background: var(--col-bg); border-color: #666; }
        .control-group { display: flex; align-items: center; gap: 5px; flex: 1; min-width: 120px; }
        .control-group input[type="range"] { flex: 1; }

        /* ================= AÇÕES RÁPIDAS & STATUS ================= */
        .action-bar { padding: 10px; background: var(--col-white); display: flex; gap: 8px; border-bottom: 1px solid #ddd; }
        .btn-qty { background: #e6eef7; color: var(--col-bg); border: 1px solid var(--col-bg); padding: 10px; border-radius: 5px; font-weight: bold; white-space: nowrap; cursor: pointer;}
        .action-bar input { flex: 1; padding: 10px; border: 1px solid #ccc; border-radius: 5px; font-size: 1rem; }
        .action-bar button.add { background: var(--col-bg); color: white; border: none; padding: 10px 15px; border-radius: 5px; font-weight: bold; cursor: pointer;}
        
        .status-panel { background: var(--col-white); padding: 8px; text-align: center; border-bottom: 1px solid #ddd; }
        .status-panel div:first-child { font-weight: bold; color: #666; font-size: 0.9rem;}
        .status-panel div:last-child { font-size: 1.3rem; color: var(--col-bg); font-weight: bold; }

        /* ================= CARRINHO ================= */
        .cart-container { flex: 1; overflow-y: auto; padding: 10px; background: var(--col-soft); }
        .cart-item { background: var(--col-white); padding: 12px; border-radius: 8px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; border-left: 4px solid var(--col-bg); box-shadow: 0 1px 3px rgba(0,0,0,0.1); cursor: pointer; }
        .cart-item:active { background: #f0f0f0; }
        .cart-item-title { font-weight: bold; font-size: 0.95rem; display: block; }
        .cart-item-qty { font-size: 0.85rem; color: #666; }
        .cart-item-total { font-weight: bold; font-size: 1.1rem; }

        /* ================= RODAPÉ (BARRA DE FINALIZAR) ================= */
        .bottom-bar { 
            background: var(--col-white); 
            padding: 15px; 
            /* env(safe-area) previne que a barra fique em cima do risco do iPhone ou navegação do Android */
            padding-bottom: calc(15px + env(safe-area-inset-bottom)); 
            display: flex; justify-content: space-between; align-items: center; 
            box-shadow: 0 -5px 15px rgba(0,0,0,0.1); z-index: 10;
        }
        .total-label { font-size: 0.9rem; color: #666; font-weight: bold; }
        .total-value { font-size: 1.6rem; font-weight: bold; color: var(--col-success); }
        .btn-pay { background: var(--col-success); color: white; border: none; padding: 15px 25px; font-size: 1.1rem; font-weight: bold; border-radius: 8px; cursor: pointer; flex: 1; margin-left: 20px;}

        /* ================= MODAIS ================= */
        .modal-bg { display: none; position: fixed; inset: 0; background: var(--col-overlay); z-index: 9999; justify-content: center; align-items: center; padding: 10px; }
        .modal-card { background: var(--col-white); width: 100%; max-width: 500px; max-height: 90vh; border-radius: 10px; padding: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); display: flex; flex-direction: column; overflow-y: auto;}
        .modal-title { font-size: 1.2rem; font-weight: bold; text-align: center; margin-bottom: 15px; color: var(--col-bg); border-bottom: 2px solid #eee; padding-bottom: 10px; }
        .modal-input { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px; font-size: 1rem; margin-bottom: 10px; }
        .btn-row { display: flex; gap: 10px; margin-top: 10px;}
        .btn-modal { flex: 1; padding: 12px; border: none; border-radius: 5px; font-weight: bold; font-size: 1rem; color: white; cursor: pointer; text-align: center;}
        .btn-cancel { background: #999; } .btn-confirm { background: var(--col-success); } .btn-danger { background: var(--col-danger); } .btn-primary { background: var(--col-bg); }
        .btn-method { display: block; width: 100%; margin-bottom: 10px; padding: 15px; font-size: 1.1rem;}
        
        .huge-text { font-size: 2rem; font-weight: bold; text-align: center; margin: 10px 0; color: var(--col-text-dark); }
        .text-center { text-align: center; }

        /* ================= TABELAS RELATÓRIOS ================= */
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; margin-bottom: 15px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: var(--col-soft); font-weight: bold; color: var(--col-bg);}
        .status-cancelada { color: var(--col-danger); text-decoration: line-through; }

        /* ================= IMPRESSÃO (Térmica 80mm) ================= */
        #print-area { display: none; }
        @media print {
            body * { visibility: hidden; }
            #print-area, #print-area * { visibility: visible; }
            #print-area { display: block; position: absolute; left: 0; top: 0; width: 80mm; font-family: 'Courier New', Courier, monospace; font-size: 12px; color: black; background: white; margin: 0; padding: 0; }
            .print-center { text-align: center; }
            .print-flex { display: flex; justify-content: space-between; }
            .print-line { border-top: 1px dashed black; margin: 5px 0; }
        }
    </style>
</head>
<body>

    <div class="header">
        <div class="brand-area">
            <img src="image_22b384.png" alt="Mascote" id="mascote-loja" onerror="this.src='https://via.placeholder.com/35x35?text=V10'">
            <span>V10 PDV</span>
        </div>
        <div style="display:flex; gap:8px;">
            <button class="btn-header" onclick="startCamera()">📷 Cam</button>
            <button class="btn-header" onclick="openModal('modal-menu')">☰ Menu</button>
        </div>
    </div>

    <div class="scanner-section">
        <div class="scannerFrame">
            <video id="preview" muted playsinline autoplay></video>
            <div class="overlay"><div class="scanBox"><div class="scanLine"></div></div></div>
        </div>
        <div class="cam-controls" id="camCtl" style="display: none;">
            <button id="btnTorch" style="display:none;">🔦 Flash</button>
            <button id="btnRefocus">🎯 Refocar</button>
            <div class="control-group" id="zoomGroup" style="display:none;">
                <label>Zoom</label>
                <input id="zoomCtl" type="range" min="1" max="1" step="0.1" value="1">
            </div>
        </div>
    </div>

    <div class="action-bar">
        <button class="btn-qty" onclick="askNextQty()" id="btn-qty-display">Qtd: 1</button>
        <input type="number" id="manual-code" placeholder="Cód. manual..." onkeypress="if(event.key === 'Enter') checkManualCode()">
        <button class="add" onclick="checkManualCode()">Adicionar</button>
    </div>

    <div class="status-panel">
        <div id="current-name">Aguardando leitura...</div>
        <div id="current-price">R$ 0,00</div>
    </div>

    <div class="cart-container" id="cart-list"></div>

    <div class="bottom-bar">
        <div>
            <div class="total-label">TOTAL COMPRA</div>
            <div class="total-value" id="final-total">R$ 0,00</div>
        </div>
        <button class="btn-pay" onclick="openPaymentModal()">✅ FINALIZAR VENDA</button>
    </div>


    <div class="modal-bg" id="modal-menu">
        <div class="modal-card">
            <div class="modal-title">Gestão V10 OS</div>
            <button class="btn-modal btn-primary" style="margin-bottom:10px;" onclick="closeModal('modal-menu'); openModal('modal-cadastro')">📦 Cadastrar Produto</button>
            <button class="btn-modal btn-primary" style="margin-bottom:10px;" onclick="closeModal('modal-menu'); openDashboard()">📊 Dashboard de Vendas</button>
            <button class="btn-modal btn-primary" style="margin-bottom:10px;" onclick="closeModal('modal-menu'); openGestaoVendas()">🧾 Gerenciar Vendas Antigas</button>
            <button class="btn-modal btn-cancel" onclick="closeModal('modal-menu')">Fechar Menu</button>
        </div>
    </div>

    <div class="modal-bg" id="modal-edit-item">
        <div class="modal-card">
            <div class="modal-title" id="edit-item-title">Editar Produto</div>
            <label>Quantidade:</label>
            <input type="number" class="modal-input" id="edit-qty" step="0.1">
            <label>Preço Unitário (R$):</label>
            <input type="number" class="modal-input" id="edit-price" step="0.01">
            <div class="btn-row">
                <button class="btn-modal btn-danger" onclick="removeItem()">Excluir Item</button>
                <button class="btn-modal btn-cancel" onclick="closeModal('modal-edit-item')">Sair</button>
                <button class="btn-modal btn-confirm" onclick="confirmEditItem()">Salvar</button>
            </div>
        </div>
    </div>

    <div class="modal-bg" id="modal-payment">
        <div class="modal-card">
            <div class="modal-title">Forma de Pagamento</div>
            <div class="huge-text" id="pay-total-display">R$ 0,00</div>
            <label style="color: #666; font-size: 0.9rem;">Desconto Global (R$):</label>
            <input type="number" class="modal-input" id="global-discount" value="0" step="0.01" oninput="updatePaymentTotal()">
            
            <button class="btn-modal btn-method" style="background: #2e7d32;" onclick="selectMethod('Dinheiro')">💵 Dinheiro (Troco)</button>
            <button class="btn-modal btn-method" style="background: #0d568c;" onclick="selectMethod('Cartão de Crédito')">💳 Cartão de Crédito</button>
            <button class="btn-modal btn-method" style="background: #1976d2;" onclick="selectMethod('Cartão de Débito')">💳 Cartão de Débito</button>
            <button class="btn-modal btn-method" style="background: #00897b;" onclick="selectMethod('PIX')">💠 PIX</button>
            <button class="btn-modal btn-cancel" style="width: 100%; margin-top: 10px;" onclick="closeModal('modal-payment')">Cancelar / Voltar</button>
        </div>
    </div>

    <div class="modal-bg" id="modal-cash">
        <div class="modal-card">
            <div class="modal-title">Dinheiro Recebido</div>
            <div class="text-center" style="color: #666;">Total a Pagar: <b id="cash-total-req">R$ 0,00</b></div>
            <input type="number" class="modal-input" id="cash-received" style="margin-top:10px; font-size: 1.5rem;" placeholder="Valor que o cliente deu..." oninput="calculateChange()">
            <div class="huge-text" id="cash-change" style="color: var(--col-bg);">Troco: R$ 0,00</div>
            <div class="btn-row">
                <button class="btn-modal btn-cancel" onclick="closeModal('modal-cash'); openModal('modal-payment');">Voltar</button>
                <button class="btn-modal btn-confirm" onclick="finishSale()">✔ Confirmar Venda</button>
            </div>
        </div>
    </div>

    <div class="modal-bg" id="modal-success">
        <div class="modal-card text-center">
            <div style="font-size: 4rem; color: var(--col-success); margin-bottom: -10px;">✔</div>
            <div class="modal-title" style="border: none;">Venda Salva com Sucesso!</div>
            <div id="success-change-info" style="font-size: 1.2rem; font-weight: bold; margin-bottom: 20px;"></div>
            <div class="btn-row">
                <button class="btn-modal btn-cancel" onclick="startNewSale()">Nova Venda</button>
                <button class="btn-modal btn-primary" onclick="printCurrentReceipt()">🖨️ Imprimir Recibo</button>
            </div>
        </div>
    </div>

    <div class="modal-bg" id="modal-cadastro">
        <div class="modal-card">
            <div class="modal-title">Cadastro Rápido de Produto</div>
            <label>Código de Barras:</label>
            <input type="text" class="modal-input" id="cad-codigo">
            <label>Nome do Produto:</label>
            <input type="text" class="modal-input" id="cad-nome">
            <label>Preço Unitário (R$):</label>
            <input type="number" class="modal-input" id="cad-preco" step="0.01">
            <div class="btn-row">
                <button class="btn-modal btn-cancel" onclick="closeModal('modal-cadastro')">Cancelar</button>
                <button class="btn-modal btn-confirm" onclick="salvarProduto()">Salvar Produto</button>
            </div>
        </div>
    </div>

    <div class="modal-bg" id="modal-dashboard">
        <div class="modal-card">
            <div class="modal-title">Dashboard V10</div>
            <div style="display:flex; gap:5px; margin-bottom:10px;">
                <input type="date" class="modal-input" id="dash-ini" style="margin:0; padding:8px;">
                <input type="date" class="modal-input" id="dash-fim" style="margin:0; padding:8px;">
                <button class="btn-modal btn-primary" style="padding:8px 15px;" onclick="loadDashboard()">🔍</button>
            </div>
            <h4 style="margin:0 0 5px 0;">Vendas por Dia</h4>
            <table id="table-daily"></table>
            <h4 style="margin:10px 0 5px 0;">Top Produtos</h4>
            <table id="table-top"></table>
            <button class="btn-modal btn-cancel" style="margin-top:10px;" onclick="closeModal('modal-dashboard')">Sair</button>
        </div>
    </div>

    <div class="modal-bg" id="modal-gestao">
        <div class="modal-card">
            <div class="modal-title">Histórico de Vendas</div>
            <div style="display:flex; gap:5px; margin-bottom:10px;">
                <input type="date" class="modal-input" id="gest-ini" style="margin:0; padding:5px;">
                <input type="date" class="modal-input" id="gest-fim" style="margin:0; padding:5px;">
                <select class="modal-input" id="gest-status" style="margin:0; padding:5px;"><option>TODAS</option><option>ATIVA</option><option>CANCELADA</option></select>
                <button class="btn-modal btn-primary" style="padding:5px 10px;" onclick="loadVendas()">🔍</button>
            </div>
            <table id="table-vendas">
                <thead><tr><th>ID</th><th>Data</th><th>Status</th><th>Total</th><th></th></tr></thead>
                <tbody id="tbody-vendas"></tbody>
            </table>
            <button class="btn-modal btn-cancel" style="margin-top:10px;" onclick="closeModal('modal-gestao')">Sair</button>
        </div>
    </div>

    <div class="modal-bg" id="modal-detalhe-venda">
        <div class="modal-card">
            <div class="modal-title" id="det-titulo">Venda #000000</div>
            <div style="font-size: 0.95rem; margin-bottom: 10px; background:#f9f9f9; padding:10px; border-radius:5px;">
                <b>Total Pago:</b> <span id="det-total"></span><br>
                <b>Pagamento:</b> <span id="det-pag"></span><br>
                <b>Desconto:</b> <span id="det-desc"></span><br>
                <b>Status:</b> <span id="det-status" style="font-weight:bold;"></span>
            </div>
            <table id="table-detalhe-itens"></table>
            <div class="btn-row" style="margin-top:15px;">
                <button class="btn-modal btn-cancel" onclick="closeModal('modal-detalhe-venda')">Sair</button>
                <button class="btn-modal btn-primary" id="btn-reprint-old" onclick="reprintSale()">🖨️ Imprimir</button>
                <button class="btn-modal btn-danger" id="btn-toggle-status" onclick="toggleSaleStatus()">❌ Cancelar</button>
            </div>
        </div>
    </div>

    <div id="print-area"></div>

    <script>
        let cart = [];
        let nextQty = 1.0;
        let editingIndex = -1;
        let saleData = { subtotal: 0, discount: 0, total: 0, method: '', received: 0, change: 0 };
        let lastFinishedSale = null;

        function formatBRL(val) { return `R$ ${parseFloat(val).toFixed(2).replace('.', ',')}`; }
        function openModal(id) { document.getElementById(id).style.display = 'flex'; }
        function closeModal(id) { document.getElementById(id).style.display = 'none'; }

        // ==========================================
        // FLUXO DO CARRINHO
        // ==========================================
        function askNextQty() {
            let q = prompt("Quantidade (Ex: 2 ou 0.5):", "1");
            if (q && parseFloat(q.replace(',', '.')) > 0) {
                nextQty = parseFloat(q.replace(',', '.'));
                document.getElementById('btn-qty-display').innerText = `Qtd: ${nextQty}`;
            }
        }

        function checkManualCode() {
            const inp = document.getElementById("manual-code");
            if(inp.value.trim()) { fetchProduct(inp.value.trim()); inp.value = ""; }
        }

        function fetchProduct(barcode) {
            if (navigator.vibrate) navigator.vibrate(80);
            document.getElementById('current-name').innerText = "Buscando...";

            fetch(`api.php?action=get_product&barcode=${barcode}`)
                .then(r => r.json())
                .then(data => {
                    if(data.success) {
                        addProductToCart(data.product);
                    } else {
                        document.getElementById('current-name').innerText = "❌ Código não cadastrado";
                        document.getElementById('current-price').innerText = barcode;
                        if (navigator.vibrate) navigator.vibrate([200, 100, 200]);
                    }
                }).catch(e => console.error(e));
        }

        function addProductToCart(p) {
            const price = parseFloat(p.price);
            document.getElementById('current-name').innerText = p.name;
            document.getElementById('current-price').innerText = formatBRL(price * nextQty);

            let existing = cart.find(i => i.barcode === p.barcode && i.price === price);
            if(existing) existing.qty += nextQty;
            else cart.push({ barcode: p.barcode, name: p.name, price: price, original_price: price, qty: nextQty });
            
            nextQty = 1.0; 
            document.getElementById('btn-qty-display').innerText = `Qtd: 1`;
            renderCart();
        }

        function renderCart() {
            const list = document.getElementById('cart-list'); list.innerHTML = "";
            let total = 0;

            [...cart].reverse().forEach((item, reverseIdx) => {
                const realIdx = cart.length - 1 - reverseIdx;
                const lineTotal = item.price * item.qty;
                total += lineTotal;
                
                list.innerHTML += `
                    <div class="cart-item" onclick="openEditItem(${realIdx})">
                        <div class="cart-item-info">
                            <span class="cart-item-title">${item.name}</span>
                            <span class="cart-item-qty">${item.qty} UN x ${formatBRL(item.price)}</span>
                        </div>
                        <div class="cart-item-total">${formatBRL(lineTotal)}</div>
                    </div>
                `;
            });

            saleData.subtotal = total;
            document.getElementById('final-total').innerText = formatBRL(total);
        }

        function openEditItem(index) {
            editingIndex = index; let item = cart[index];
            document.getElementById('edit-item-title').innerText = item.name;
            document.getElementById('edit-qty').value = item.qty;
            document.getElementById('edit-price').value = item.price.toFixed(2);
            openModal('modal-edit-item');
        }

        function confirmEditItem() {
            let nQty = parseFloat(document.getElementById('edit-qty').value);
            let nPrice = parseFloat(document.getElementById('edit-price').value);
            if(nQty > 0 && nPrice >= 0) {
                cart[editingIndex].qty = nQty; cart[editingIndex].price = nPrice;
                renderCart(); closeModal('modal-edit-item');
            } else alert("Valores inválidos!");
        }

        function removeItem() {
            cart.splice(editingIndex, 1);
            renderCart(); closeModal('modal-edit-item');
        }

        // ==========================================
        // PROCESSO DE VENDA (PAGAMENTO E BANCO)
        // ==========================================
        function openPaymentModal() {
            if(cart.length === 0) return alert("O carrinho está vazio!");
            saleData.discount = 0; document.getElementById('global-discount').value = "0";
            updatePaymentTotal(); openModal('modal-payment');
        }

        function updatePaymentTotal() {
            saleData.discount = Math.max(0, parseFloat(document.getElementById('global-discount').value) || 0);
            saleData.total = Math.max(0, saleData.subtotal - saleData.discount);
            document.getElementById('pay-total-display').innerText = formatBRL(saleData.total);
        }

        function selectMethod(method) {
            saleData.method = method; closeModal('modal-payment');
            if(method === 'Dinheiro') {
                document.getElementById('cash-total-req').innerText = formatBRL(saleData.total);
                document.getElementById('cash-received').value = saleData.total.toFixed(2);
                calculateChange(); openModal('modal-cash');
            } else {
                saleData.received = saleData.total; saleData.change = 0; finishSale();
            }
        }

        function calculateChange() {
            let rec = parseFloat(document.getElementById('cash-received').value) || 0;
            saleData.received = rec; saleData.change = Math.max(0, rec - saleData.total);
            let display = document.getElementById('cash-change');
            if(rec < saleData.total) { display.innerText = `Falta: ${formatBRL(saleData.total - rec)}`; display.style.color = "var(--col-danger)"; } 
            else { display.innerText = `Troco: ${formatBRL(saleData.change)}`; display.style.color = "var(--col-bg)"; }
        }

        function finishSale() {
            if(saleData.method === 'Dinheiro' && saleData.received < saleData.total) {
                if(!confirm("O valor recebido é menor que o total. Deseja registrar a venda assim mesmo?")) return;
            }
            closeModal('modal-cash');

            const payload = { items: cart, payment_method: saleData.method, global_discount: saleData.discount };

            fetch('api.php?action=create_sale', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
            .then(r => r.json())
            .then(res => {
                if(res.success) {
                    lastFinishedSale = res;
                    document.getElementById('success-change-info').innerText = saleData.method === 'Dinheiro' ? `Troco do Cliente: ${formatBRL(saleData.change)}` : `Pago via ${saleData.method}`;
                    
                    // 1. Mostra a tela verde de sucesso
                    openModal('modal-success');

                    // 2. IMPRESSÃO AUTOMÁTICA
                    // Se você não estiver usando o robo_impressora.py e quiser que o CELULAR abra a tela de impressão sozinho, descomente (remova as //) da linha abaixo:
                    // printCurrentReceipt();

                    // 3. NOVA VENDA AUTOMÁTICA
                    // Aguarda 2 segundos (tempo de olhar o troco) e zera o PDV automaticamente
                    setTimeout(() => {
                        startNewSale();
                    }, 2000); 

                } else alert("Falha no Banco de Dados: " + res.message);
            }).catch(e => alert("Falha na comunicação com o servidor PHP."));
        }

        function startNewSale() {
            cart = []; nextQty = 1.0; document.getElementById('btn-qty-display').innerText = `Qtd: 1`;
            renderCart(); document.getElementById('current-name').innerText = "Aguardando leitura...";
            document.getElementById('current-price').innerText = "R$ 0,00"; closeModal('modal-success');
        }

        // ==========================================
        // GESTÃO V10 (Menu Lateral)
        // ==========================================
        function salvarProduto() {
            let b = document.getElementById('cad-codigo').value, n = document.getElementById('cad-nome').value, p = document.getElementById('cad-preco').value;
            if(!b || !n || !p) return alert("Preencha todos os campos!");
            fetch('api.php?action=upsert_product', { method:'POST', body:JSON.stringify({barcode:b, name:n, price:parseFloat(p)}) }).then(r=>r.json()).then(res=>{
                if(res.success){ alert("Produto salvo!"); closeModal('modal-cadastro'); document.getElementById('cad-codigo').value=""; document.getElementById('cad-nome').value=""; document.getElementById('cad-preco').value=""; }
            });
        }

        function openDashboard() {
            let d = new Date(); document.getElementById('dash-fim').valueAsDate = d;
            d.setDate(d.getDate()-30); document.getElementById('dash-ini').valueAsDate = d;
            loadDashboard(); openModal('modal-dashboard');
        }

        function loadDashboard() {
            let i = document.getElementById('dash-ini').value, f = document.getElementById('dash-fim').value;
            fetch(`api.php?action=get_dashboard&ini=${i}&fim=${f}`).then(r=>r.json()).then(res=>{
                let tbD = document.getElementById('table-daily'); tbD.innerHTML = "<tr><th>Data</th><th>Qtd</th><th>Faturamento</th></tr>";
                res.daily.forEach(r => tbD.innerHTML += `<tr><td>${r.day}</td><td>${r.sales_count}</td><td>${formatBRL(r.total_day)}</td></tr>`);
                let tbT = document.getElementById('table-top'); tbT.innerHTML = "<tr><th>Produto</th><th>Vendidos</th><th>Total (R$)</th></tr>";
                res.top.forEach(r => tbT.innerHTML += `<tr><td>${r.name.substring(0,15)}</td><td>${parseFloat(r.qty_sum)}</td><td>${formatBRL(r.revenue)}</td></tr>`);
            });
        }

        function openGestaoVendas() {
            let d = new Date(); document.getElementById('gest-ini').valueAsDate = d; document.getElementById('gest-fim').valueAsDate = d;
            loadVendas(); openModal('modal-gestao');
        }

        function loadVendas() {
            let i = document.getElementById('gest-ini').value, f = document.getElementById('gest-fim').value, s = document.getElementById('gest-status').value;
            fetch(`api.php?action=search_sales&ini=${i}&fim=${f}&status=${s}`).then(r=>r.json()).then(res=>{
                let tb = document.getElementById('tbody-vendas'); tb.innerHTML = "";
                res.sales.forEach(r => {
                    let cls = r.status === 'CANCELADA' ? 'status-cancelada' : '';
                    tb.innerHTML += `<tr class="${cls}"><td>#${r.id}</td><td>${r.created_at.split(' ')[0]}</td><td>${r.status}</td><td>${formatBRL(r.total)}</td><td><button style="padding:5px;" onclick="openDetalheVenda(${r.id})">🔍</button></td></tr>`;
                });
            });
        }

        let currentSaleIdManage = null; let currentSaleDataManage = null;
        function openDetalheVenda(id) {
            currentSaleIdManage = id;
            fetch(`api.php?action=get_sale_details&id=${id}`).then(r=>r.json()).then(res=>{
                currentSaleDataManage = res;
                document.getElementById('det-titulo').innerText = `Venda #${String(id).padStart(6,'0')}`;
                document.getElementById('det-total').innerText = formatBRL(res.sale.total);
                document.getElementById('det-pag').innerText = res.sale.payment_method;
                document.getElementById('det-desc').innerText = formatBRL(res.sale.discount);
                document.getElementById('det-status').innerText = res.sale.status;
                document.getElementById('det-status').style.color = res.sale.status === 'CANCELADA' ? 'var(--col-danger)' : 'var(--col-success)';
                
                let tb = document.getElementById('table-detalhe-itens'); tb.innerHTML = "<tr><th>Qtd</th><th>Item</th><th>Un.</th></tr>";
                res.items.forEach(i => tb.innerHTML += `<tr><td>${parseFloat(i.qty)}</td><td>${i.name}</td><td>${formatBRL(i.price)}</td></tr>`);

                let btnS = document.getElementById('btn-toggle-status');
                if(res.sale.status === 'ATIVA') { btnS.innerText = "❌ Cancelar"; btnS.style.background = "var(--col-danger)"; } 
                else { btnS.innerText = "🔄 Reabrir"; btnS.style.background = "#f57c00"; }
                
                openModal('modal-detalhe-venda');
            });
        }

        function toggleSaleStatus() {
            if(!confirm("Mudar o status desta venda?")) return;
            fetch('api.php?action=toggle_status', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id: currentSaleIdManage, status: currentSaleDataManage.sale.status}) }).then(r=>r.json()).then(res=>{
                if(res.success) { alert("Status atualizado!"); openDetalheVenda(currentSaleIdManage); loadVendas(); }
            });
        }

        // ==========================================
        // IMPRESSÃO
        // ==========================================
        function printCurrentReceipt() { buildAndPrintReceipt(lastFinishedSale.sale_id, lastFinishedSale.items, lastFinishedSale.total, saleData.received, saleData.change, lastFinishedSale.created_at, saleData.method, lastFinishedSale.discount); }
        function reprintSale() { buildAndPrintReceipt(currentSaleIdManage, currentSaleDataManage.items, currentSaleDataManage.sale.total, currentSaleDataManage.sale.total, 0, currentSaleDataManage.sale.created_at, currentSaleDataManage.sale.payment_method, currentSaleDataManage.sale.discount); }

        function buildAndPrintReceipt(id, items, total, rec, chg, date, method, desc) {
            let html = `<div class="print-center"><b>V10 ASSISTENCIA TECNICA</b><br>PRACA CONSELHEIRO RODRIGUES ALVES 158<br>GUARATINGUETA - SP<br>TEL: (12) 98196-4272 - Insta: @lojasv10aleky</div><div class="print-line"></div>`;
            let sub = 0;
            items.forEach((i, idx) => {
                let p = parseFloat(i.price || i.unit_price); let lt = parseFloat(i.qty) * p; sub += lt;
                html += `<div>${String(idx+1).padStart(3,'0')} ${i.name.substring(0,22)}</div><div class="print-flex"><span>  ${parseFloat(i.qty)}x ${formatBRL(p)}</span><span>${formatBRL(lt)}</span></div>`;
            });
            html += `<div class="print-line"></div>`;
            if (desc > 0) html += `<div class="print-flex"><span>Subtotal</span><span>${formatBRL(sub)}</span></div><div class="print-flex"><span>Desconto</span><span>-${formatBRL(desc)}</span></div>`;
            html += `<div class="print-flex"><b>Total R$</b><b>${formatBRL(total)}</b></div><br><div class="print-flex"><span>Pagamento</span><span>${method}</span></div>`;
            if (method === 'Dinheiro') html += `<div class="print-flex"><span>Dinheiro</span><span>${formatBRL(rec)}</span></div><div class="print-flex"><span>Troco</span><span>${formatBRL(chg)}</span></div>`;
            html += `<div class="print-line"></div><div class="print-center">Documento sem valor fiscal.<br>Data: ${date}<br><b>No. Recibo: ${String(id).padStart(6,'0')}</b><br>Desenvolvido por: V10 OS</div>`;
            document.getElementById('print-area').innerHTML = html;
            window.print(); 
        }

        // ==========================================
        // ZXING CÂMERA
        // ==========================================
        const codeReader = new ZXing.BrowserMultiFormatReader();
        const video = document.getElementById("preview");
        let cameraStarted = false, lastCode = "", lastReadAt = 0, activeTrack = null, afPulseTimer = null;

        async function startCamera() {
            if (cameraStarted) return;
            try {
                cameraStarted = true;
                document.getElementById('current-name').innerText = "Câmera ligada...";
                await codeReader.decodeFromConstraints({
                    video: { facingMode: { ideal: "environment" }, width: { ideal: 1920 }, height: { ideal: 1080 }, advanced: [{ focusMode: "continuous" }] }
                }, video, (result, err) => {
                    if (!result) return;
                    const code = result.getText(); const now = Date.now();
                    if (code === lastCode && (now - lastReadAt) < 1500) return; 
                    lastCode = code; lastReadAt = now;
                    fetchProduct(code);
                });
                await setupBetterFocusControls(); startAutofocusPulse(); tryEnableTorch();
            } catch (e) {
                cameraStarted = false;
                document.getElementById('current-name').innerText = "Câmera indisponível.";
            }
        }

        async function setupBetterFocusControls() {
            try {
                const stream = video.srcObject; if (!stream) return; activeTrack = stream.getVideoTracks()[0]; if (!activeTrack) return;
                const caps = activeTrack.getCapabilities?.() || {}; const settings = activeTrack.getSettings?.() || {};
                let hasAnyCtl = false;
                if (caps.zoom) {
                    hasAnyCtl = true; document.getElementById("zoomGroup").style.display = "flex"; const zoomCtl = document.getElementById("zoomCtl");
                    zoomCtl.min = caps.zoom.min ?? 1; zoomCtl.max = caps.zoom.max ?? 1; zoomCtl.step = caps.zoom.step ?? 0.1; zoomCtl.value = settings.zoom ?? Number(zoomCtl.min);
                    zoomCtl.oninput = async () => { try { await activeTrack.applyConstraints({ advanced: [{ zoom: Number(zoomCtl.value) }] }); } catch{} };
                }
                document.getElementById("btnRefocus").onclick = async () => {
                    try { const adv = []; if (caps.focusMode?.includes?.("single-shot")) adv.push({ focusMode:"single-shot" }); else if (caps.focusMode?.includes?.("continuous")) adv.push({ focusMode:"continuous" }); if (adv.length) await activeTrack.applyConstraints({ advanced: adv }); } catch{}
                };
                video.addEventListener("click", document.getElementById("btnRefocus").onclick);
                if (hasAnyCtl || caps.torch) document.getElementById("camCtl").style.display = "flex";
            } catch(e) {}
        }

        async function tryEnableTorch() {
            try {
                if (!activeTrack) return; const caps = activeTrack.getCapabilities?.(); const btnTorch = document.getElementById("btnTorch");
                if (caps && caps.torch) {
                    btnTorch.style.display = "inline-block"; btnTorch.dataset.on = "0";
                    btnTorch.onclick = async () => {
                        const on = btnTorch.dataset.on === "1"; await activeTrack.applyConstraints({ advanced: [{ torch: !on }] });
                        btnTorch.dataset.on = on ? "0" : "1"; btnTorch.classList.toggle("active-btn");
                    };
                }
            } catch {}
        }

        function startAutofocusPulse() {
            if (afPulseTimer) clearInterval(afPulseTimer);
            afPulseTimer = setInterval(async () => {
                try { if (!activeTrack) return; const caps = activeTrack.getCapabilities?.() || {}; if (caps.focusMode?.includes?.("single-shot")) await activeTrack.applyConstraints({ advanced: [{ focusMode:"single-shot" }] }); } catch{}
            }, 2000);
        }

        window.onload = startCamera;
    </script>
</body>
</html>