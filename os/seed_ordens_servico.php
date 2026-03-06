<?php
// seed_ordens_servico.php
// Gera centenas de ordens de serviço aleatórias para testes

declare(strict_types=1);

require_once __DIR__ . '/includes/mysqli.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

$tenantId = 35;
$shopId   = 5;
$total    = 300; // <-- mude aqui se quiser mais/menos OS

// Listas básicas para gerar dados fake
$primeirosNomes = [
    'João', 'Marina', 'Rogério', 'Bianca', 'Felipe', 'Natália', 'André', 'Patrícia',
    'Gustavo', 'Elaine', 'Leonardo', 'Carolina', 'Marcelo', 'Sabrina', 'Henrique',
    'Bruno', 'Luana', 'Thiago', 'Renata', 'Alex', 'Priscila', 'Diego', 'Isabela',
    'Eduardo', 'Camila', 'Fábio', 'Juliana', 'Rafael', 'Larissa', 'Murilo'
];

$sobrenomes = [
    'Lima', 'Souto', 'Alves', 'Prado', 'Bastos', 'Lemos', 'Campos', 'Vidal',
    'Serra', 'Martins', 'Diniz', 'Mota', 'Teixeira', 'Ribeiro', 'Salles',
    'Pereira', 'Silva', 'Oliveira', 'Souza', 'Costa', 'Cardoso', 'Ferreira',
    'Rocha', 'Barbosa', 'Mendes', 'Farias', 'Nogueira', 'Queiroz', 'Cunha', 'Azevedo'
];

$modelos = [
    'iPhone 11 64GB Preto',
    'iPhone 12 64GB Azul',
    'iPhone 13 128GB Rosa',
    'iPhone XR 64GB Branco',
    'iPhone SE 2020 64GB',
    'iPhone 14 128GB Roxo',
    'Samsung S21 128GB Violeta',
    'Samsung A54 128GB Verde',
    'Samsung A34 256GB',
    'Moto G60 128GB Azul',
    'Moto G31 128GB',
    'Motorola Edge 40 Neo',
    'Xiaomi Redmi Note 12 256GB',
    'Xiaomi Poco X5 Pro',
];

$ruas = [
    'Rua Acácias, 120 - Centro',
    'Av. Atlântica, 455 - Apto 402',
    'Rua das Laranjeiras, 88',
    'Rua Ipês Amarelos, 315',
    'Av. Paulista, 1570 - Conj. 902',
    'Rua das Mangueiras, 45',
    'Rua São João, 210',
    'Av. Independência, 650',
    'Rua dos Cravos, 12',
    'Rua das Palmeiras, 301',
    'Alameda das Flores, 19',
    'Rua Dom Pedro, 502',
    'Av. Central, 900 - Loja 12',
    'Rua das Pedras, 144',
];

$servicos = ['tela', 'conector', 'bateria'];

$statuses = [
    'pendente',
    'em_andamento',
    'aguardando_retirada',
    'concluido',
    'orcamento',
];

$pagamentosSimples = ['pix', 'dinheiro', 'credito', 'debito'];
$pagamentosMix     = ['dinheiro+pix', 'dinheiro+cartao'];

// Período de datas aleatórias (últimos 6 meses, por exemplo)
$inicioTimestamp = strtotime('-12 months');
$fimTimestamp    = time();

$sql = "
    INSERT INTO ordens_servico (
        tenant_id,
        shop_id,
        responsavel_id,
        client_id,
        nome,
        telefone,
        cpf,
        endereco,
        modelo,
        servico,
        data_entrada,
        hora_entrada,
        data_conclusao,
        senha_padrao,
        senha_escrita,
        pagamento_tipo,
        status,
        observacao,
        pdf_path,
        criado_em,
        atualizado_em,
        valor_total,
        valor_pix,
        valor_dinheiro,
        valor_credito,
        valor_debito,
        valor_dinheiro_pix,
        valor_cartao,
        metodo_pagamento,
        pago,
        atualizado_d
    )
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
";

$stmt = $conn->prepare($sql);

for ($i = 0; $i < $total; $i++) {
    $responsavelId = null;
    $clientId      = null;

    // Nome completo
    $nome = $primeirosNomes[array_rand($primeirosNomes)] . ' ' .
            $sobrenomes[array_rand($sobrenomes)] . ' ' .
            $sobrenomes[array_rand($sobrenomes)];

    // Telefone (11 + 9 dígitos)
    $telefone = '11' . random_int(900000000, 999999999);

    // CPF fictício (11 dígitos)
    $cpf = str_pad((string)random_int(0, 99999999999), 11, '0', STR_PAD_LEFT);

    $endereco = $ruas[array_rand($ruas)];
    $modelo   = $modelos[array_rand($modelos)];
    $servico  = $servicos[array_rand($servicos)];

    // Datas
    $tsEntrada    = random_int($inicioTimestamp, $fimTimestamp);
    $dataEntrada  = date('Y-m-d', $tsEntrada);

    $horaEntrada  = sprintf('%02d:%02d:%02d', random_int(8, 19), random_int(0, 59), random_int(0, 59));

    // status aleatório
    $status = $statuses[array_rand($statuses)];

    // metade das OS terá data de conclusão
    $temConclusao = in_array($status, ['concluido', 'aguardando_retirada'], true)
                    ? true
                    : (random_int(0, 1) === 1);

    if ($temConclusao) {
        $diasAdd        = random_int(0, 7);
        $tsConclusao    = $tsEntrada + ($diasAdd * 86400);
        if ($tsConclusao > time()) {
            $tsConclusao = time();
        }
        $dataConclusao  = date('Y-m-d', $tsConclusao);
        $atualizadoD    = $dataConclusao;
    } else {
        $dataConclusao = null;
        $atualizadoD   = $dataEntrada;
    }

    // Senha do aparelho
    $senhaPadrao  = str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    $senhaEscrita = 'Senha informada: ' . $senhaPadrao;

    // Observação
    $observacao = 'OS gerada automaticamente para testes. Serviço: ' . $servico . '.';

    // pdf_path deixamos NULL no seed
    $pdfPath = null;

    // criado_em / atualizado_em
    $criadoEm     = date('Y-m-d H:i:s', $tsEntrada);
    $atualizadoEm = $temConclusao
        ? date('Y-m-d H:i:s', $tsEntrada + random_int(3600, 86400))
        : $criadoEm;

    // Pagamento / valores
    if ($status === 'orcamento') {
        // Orçamento: sem valor definido ainda
        $valorTotal       = 0.0;
        $valorPix         = 0.0;
        $valorDinheiro    = 0.0;
        $valorCredito     = 0.0;
        $valorDebito      = 0.0;
        $valorDinheiroPix = 0.0;
        $valorCartao      = 0.0;
        $metodoPagamento  = 'nao_definido';
        $pagamentoTipo    = 'orcamento';
        $pago             = 0;
    } else {
        // Gera valor total entre 120 e 1200
        $valorTotal = (float)random_int(120, 1200);

        // Define tipo de pagamento
        $ehMix = (random_int(1, 10) <= 2); // ~20% mix, 80% simples

        if ($ehMix) {
            $metodoPagamento = $pagamentosMix[array_rand($pagamentosMix)];
            $pagamentoTipo   = 'misto';

            if ($metodoPagamento === 'dinheiro+pix') {
                // metade dinheiro, metade pix
                $valorDinheiro    = round($valorTotal / 2, 2);
                $valorPix         = $valorTotal - $valorDinheiro;
                $valorCredito     = 0.0;
                $valorDebito      = 0.0;
                $valorDinheiroPix = $valorDinheiro;
                $valorCartao      = 0.0;
            } else { // dinheiro+cartao
                $valorDinheiro    = round($valorTotal * 0.4, 2);
                $resto            = $valorTotal - $valorDinheiro;
                // metade crédito, metade débito
                $valorCredito     = round($resto / 2, 2);
                $valorDebito      = $resto - $valorCredito;
                $valorPix         = 0.0;
                $valorDinheiroPix = 0.0;
                $valorCartao      = $valorCredito + $valorDebito;
            }
        } else {
            // Pagamento simples
            $pagamentoTipo   = $pagamentosSimples[array_rand($pagamentosSimples)];
            $metodoPagamento = $pagamentoTipo;

            $valorPix         = 0.0;
            $valorDinheiro    = 0.0;
            $valorCredito     = 0.0;
            $valorDebito      = 0.0;
            $valorDinheiroPix = 0.0;
            $valorCartao      = 0.0;

            switch ($pagamentoTipo) {
                case 'pix':
                    $valorPix = $valorTotal;
                    break;
                case 'dinheiro':
                    $valorDinheiro = $valorTotal;
                    break;
                case 'credito':
                    $valorCredito = $valorTotal;
                    $valorCartao  = $valorTotal;
                    break;
                case 'debito':
                    $valorDebito = $valorTotal;
                    $valorCartao = $valorTotal;
                    break;
            }
        }

        // Pago?
        $pago = in_array($status, ['concluido', 'aguardando_retirada'], true)
            ? 1
            : random_int(0, 1);
    }

    // Bind dos parâmetros
    $stmt->bind_param(
        'iiiisssssssssssssssssdddddddsis',
        $tenantId,          // i
        $shopId,            // i
        $responsavelId,     // i
        $clientId,          // i
        $nome,              // s
        $telefone,          // s
        $cpf,               // s
        $endereco,          // s
        $modelo,            // s
        $servico,           // s
        $dataEntrada,       // s
        $horaEntrada,       // s
        $dataConclusao,     // s (pode ser null)
        $senhaPadrao,       // s
        $senhaEscrita,      // s
        $pagamentoTipo,     // s
        $status,            // s
        $observacao,        // s
        $pdfPath,           // s (pode ser null)
        $criadoEm,          // s
        $atualizadoEm,      // s
        $valorTotal,        // d
        $valorPix,          // d
        $valorDinheiro,     // d
        $valorCredito,      // d
        $valorDebito,       // d
        $valorDinheiroPix,  // d
        $valorCartao,       // d
        $metodoPagamento,   // s
        $pago,              // i
        $atualizadoD        // s
    );

    $stmt->execute();
}

$stmt->close();

echo "Inseridas {$total} ordens de serviço aleatórias para tenant_id={$tenantId}, shop_id={$shopId}.";
