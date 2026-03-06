<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="css/theme.css">

<style>
  /* Tema claro só nessa página */
  body {
    background: #f3f4f6;
    color: #111827;
    font-family: "Poppins", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
  }

  /* Container geral da página de status */
  .assinatura-wrapper {
    max-width: 720px;
    margin: 40px auto;
    padding: 20px;
  }

  /* Cartão central em tema claro */
  .assinatura-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 24px 28px;
    box-shadow: 0 16px 40px rgba(15, 23, 42, 0.10);
    border: 1px solid #e5e7eb;
    color: #111827;
  }

  /* Ícone / loader */
  .assinatura-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 16px;
  }

  .assinatura-loader {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    border: 3px solid rgba(148, 163, 184, 0.4);
    border-top-color: #2563eb; /* azul suave */
    animation: assinatura-spin 1s linear infinite;
  }

  @keyframes assinatura-spin {
    to {
      transform: rotate(360deg);
    }
  }

  /* Título */
  .assinatura-card h2 {
    font-size: 1.6rem;
    margin-bottom: 10px;
    font-weight: 600;
  }

  /* Parágrafos */
  .assinatura-card p {
    margin: 0 0 10px;
    line-height: 1.6;
    color: #4b5563;
  }

  /* Dica/observação */
  .assinatura-tip {
    font-size: 0.9rem;
    color: #6b7280;
    margin-top: 4px;
    margin-bottom: 18px;
  }

  /* Botão (reaproveita .btn.primary, só ajusta layout) */
  .assinatura-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding-inline: 22px;
    min-height: 42px;
    font-size: 0.95rem;
  }

  /* Bloco de suporte */
  .assinatura-support {
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px dashed #e5e7eb;
    font-size: 0.9rem;
    color: #6b7280;
  }

  .assinatura-support strong {
    color: #111827;
    font-weight: 600;
  }

  .assinatura-support-link {
    display: inline-flex;
    margin-top: 6px;
    font-size: 0.9rem;
    text-decoration: none;
    color: #2563eb;
    font-weight: 500;
  }

  .assinatura-support-link:hover {
    text-decoration: underline;
  }

  /* Responsivo */
  @media (max-width: 600px) {
    .assinatura-wrapper {
      margin: 24px auto;
      padding: 12px;
    }

    .assinatura-card {
      padding: 20px 18px;
    }

    .assinatura-card h2 {
      font-size: 1.4rem;
    }
  }
</style>

<div class="assinatura-wrapper">
  <section class="assinatura-card">
    <div class="assinatura-icon">
      <span class="assinatura-loader"></span>
    </div>

    <h2>Assinatura em processamento</h2>

    <p>
      Obrigado! Seu pagamento está sendo processado pelo nosso sistema.
      Assim que o pagamento for autorizado, seu acesso será liberado automaticamente.
    </p>

    <p class="assinatura-tip">
      Se foi PIX ou cartão, a aprovação costuma acontecer em poucos instantes.
    </p>

    <a href="login.php" class="btn primary assinatura-btn">
      Ir para login
    </a>

    <div class="assinatura-support">
      <p>
        <strong>Já realizou o pagamento e o acesso ainda não foi liberado?</strong><br>
        Não se preocupe, podemos te ajudar a verificar.
      </p>

<a href="https://wa.me/5512992438547?text=Oi%2C%20tudo%20bem%3F%20Eu%20j%C3%A1%20realizei%20o%20pagamento%20da%20minha%20assinatura%20do%20sistema%20V10Os%2C%20por%C3%A9m%20meu%20acesso%20ainda%20n%C3%A3o%20foi%20liberado.%20Poderiam%2C%20por%20favor%2C%20verificar%20pra%20mim%3F%20Meu%20e-mail%20de%20login%20%C3%A9%3A"
   class="assinatura-support-link">
  Falar com o suporte via WhatsApp
</a>

    </div>
  </section>
</div>
