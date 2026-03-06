.painel-header {
  position: relative; 
  /* Não force display inline-block, pois seus cards usam Grid/Flex */
}

.painel-header::after,
.painel-header::before {
  content: '';
  position: absolute;
  width: 100%;
  height: 3px; /* Aumentei um pouco para ficar mais visível */
  
  /* AJUSTE AQUI: Mudei de -5px para 0 para ficar DENTRO da borda visível */
  bottom: 0; 
  left: 0;
  
  transform: scaleX(0);
  transform-origin: right;
  transition: transform 0.4s ease-out;
  z-index: 10; /* Garante que fique por cima da cor de fundo do card */
}

.painel-header::before {
  /* AJUSTE AQUI: Mudei de -5px para 0 */
  top: 0;
  bottom: auto; /* Garante que o top funcione sem conflito */
  transform-origin: left;
}

.painel-header:hover::after,
.painel-header:hover::before {
  transform: scaleX(1);
}