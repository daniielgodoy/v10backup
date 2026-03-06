<?php
// navbar.php
?>
<link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
<style>
.navbar {
  background: #007bff;
  padding: 12px 20px;
  display: flex;
  align-items: center;
  justify-content: flex-start; /* PC continua à esquerda */
  gap: 20px;
  border-radius: 8px;
  margin-bottom: 20px;
  box-shadow: 0 3px 6px rgba(0,0,0,0.1);
}
.navbar a {
  color: white;
  text-decoration: none;
  font-weight: bold;
  padding: 8px 14px;
  border-radius: 6px;
  transition: background 0.3s;
  font-size: 15px;
  background: rgba(255,255,255,0.08);
  white-space: nowrap;
}
.navbar a:hover {
  background: rgba(255,255,255,0.25);
}

/* ===== Somente Mobile/Tablet ===== */
@media (max-width: 992px) {
  .navbar {
    justify-content: center;  /* centraliza */
    flex-wrap: wrap;          /* permite quebrar linha */
    gap: 12px;
    padding: 10px;
  }
  .navbar a {
    font-size: 14px;
    padding: 7px 12px;
    flex: 0 1 auto;       /* ajusta sem estourar */
    max-width: 100%;      /* nunca ultrapassa */
    box-sizing: border-box;
  }
}

@media (max-width: 480px) {
  .navbar {
    gap: 8px;
    padding: 8px;
  }
  .navbar a {
    font-size: 13px;
    padding: 6px 10px;
  }
}
</style>

<div class="navbar">
  <a href="adicionarpedidos.php">🗒️ Adicionar Pedidos</a>
  <a href="pedidos.php">📑 Gerenciar Pedidos</a>
  <a href="pecas.php">⚙️ Gerenciar Peças</a>
  <a href="celulares.php">⚙️ Gerenciar Celulares</a>
  <a href="addpecas.php">➕ Adicionar Peças</a>  
  <a href="clientes.php">👤 Gerenciar Pessoas</a>
</div>
