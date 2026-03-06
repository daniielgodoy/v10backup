<?php
// salvar_edicao.php - VERSÃO FINAL COM SEU CAMINHO ESPECÍFICO

// Desliga erros na tela para não quebrar o JSON de resposta
ini_set('display_errors', 0);
error_reporting(E_ALL);
header("Content-Type: application/json; charset=utf-8");

function responder($sucesso, $msg, $dados=[]) {
    ob_clean();
    echo json_encode(array_merge(["sucesso"=>$sucesso, "erro"=>$msg], $dados), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // --- 1. CONFIGURAÇÃO DO PYTHON ---
    
    // SEU CAMINHO EXATO (Convertido para barras normais para evitar erro no PHP)
    $cmdPython = "C:/Users/v1083/AppData/Local/Programs/Python/Python313/python.exe";

    if (!file_exists($cmdPython)) {
        throw new Exception("Executável do Python não encontrado no caminho configurado.");
    }

    // --- 2. RECEBE DADOS ---
    $input = file_get_contents("php://input");
    $d = json_decode($input, true);
    if (!$d) throw new Exception("JSON inválido.");

    $pedido_id  = (int)($d["pedido_id"]??0);
    $itens      = $d["itens"]??[];
    $cliente_id = (int)($d["cliente_id"]??0);

    if ($pedido_id <= 0) throw new Exception("ID Inválido");

    // --- 3. ATUALIZA BANCO ---
    $mysqli = new mysqli("localhost", "root", "", "v10");
    if ($mysqli->connect_errno) throw new Exception("Erro DB: ".$mysqli->connect_error);
    $mysqli->set_charset("utf8mb4");

    $mysqli->begin_transaction();
    
    if ($cliente_id > 0) $mysqli->query("UPDATE pedidos SET cliente_id=$cliente_id WHERE id=$pedido_id");
    $mysqli->query("DELETE FROM pedido_itens WHERE pedido_id=$pedido_id");
    
    $st = $mysqli->prepare("INSERT INTO pedido_itens (pedido_id, categoria, marca, modelo, qualidade, quantidade, preco) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $v_cat=""; $v_mar=null; $v_mod=""; $v_qua=null; $v_qtd=0; $v_prc=0.0;
    $st->bind_param("issssid", $pedido_id, $v_cat, $v_mar, $v_mod, $v_qua, $v_qtd, $v_prc);

    $itensParaPython = [];

    foreach ($itens as $i) {
        $v_cat = $i["tipo"] ?? $i["categoria"] ?? "";
        $v_mar = !empty($i["marca"]) ? $i["marca"] : null;
        $v_mod = $i["modelo"] ?? "";
        $v_qua = !empty($i["qualidade"]) ? $i["qualidade"] : null;
        $v_qtd = (int)($i["quantidade"] ?? 1);
        $v_prc = (float)str_replace(",", ".", (string)($i["preco"] ?? "0"));
        
        $st->execute();

        // Dados completos para o PDF
        $itensParaPython[] = [
            "categoria"     => (string)$v_cat,
            "marca"         => (string)($v_mar ?? ""),
            "modelo"        => (string)$v_mod,
            "qualidade"     => (string)($v_qua ?? ""),
            "armazenamento" => (string)($i["armazenamento"] ?? ""),
            "descricao"     => (string)($i["descricao"] ?? ""),
            "cor"           => (string)($i["cor"] ?? ""),
            "condicao"      => (string)($i["condicao"] ?? ""),
            "observacao"    => (string)($i["observacao"] ?? ""),
            "saude_bateria" => (string)($i["saude_bateria"] ?? ""),
            "quantidade"    => $v_qtd,
            "preco"         => $v_prc
        ];
    }
    $st->close();
    $mysqli->commit();

    // --- 4. PREPARA PDF ---
    $res = $mysqli->query("SELECT c.nome FROM pedidos p JOIN clientes c ON c.id=p.cliente_id WHERE p.id=$pedido_id");
    $cliNome = ($res && $r=$res->fetch_assoc()) ? $r["nome"] : "Cliente";

    $dirBase = str_replace('\\', '/', __DIR__);
    $dirPdf  = $dirBase . "/pedidos";
    $dirTemp = $dirBase . "/temp"; // Pasta temporária local (mais seguro no Windows)
    
    if (!is_dir($dirPdf)) @mkdir($dirPdf, 0777, true);
    if (!is_dir($dirTemp)) @mkdir($dirTemp, 0777, true);

    // Remove PDF antigo
    $antigos = glob($dirPdf . "/pedido_" . $pedido_id . "_*.pdf");
    if ($antigos) { foreach ($antigos as $arq) { @unlink($arq); } }

    $nomeNovo   = "pedido_" . $pedido_id . "_" . time() . ".pdf";
    $caminhoPdf = $dirPdf . "/" . $nomeNovo;
    $caminhoLogo= $dirBase . "/images/v10.jpg";

    $scriptPy = $dirBase . "/gerar_pdf.py";
    if (!file_exists($scriptPy)) throw new Exception("Arquivo 'gerar_pdf.py' não encontrado na pasta: $dirBase");

    $dadosPy = [
        "itens"     => $itensParaPython,
        "cliente"   => $cliNome,
        "pid"       => $pedido_id,
        "out_path"  => $caminhoPdf,
        "logo_path" => $caminhoLogo
    ];
    
    $jsonFile = $dirTemp . "/dados_" . $pedido_id . ".json";
    file_put_contents($jsonFile, json_encode($dadosPy));

    // --- 5. EXECUTA PYTHON ---
    $output = [];
    $ret = 0;
    
    // Comando blindado com aspas nos caminhos
    $comando = "\"$cmdPython\" \"$scriptPy\" \"$jsonFile\" 2>&1";
    
    exec($comando, $output, $ret);

    @unlink($jsonFile); // Limpa temp

    if (!file_exists($caminhoPdf)) {
        $logErro = implode(" | ", $output);
        if (file_exists($jsonFile . ".err.txt")) {
            $logErro .= " [LOG PYTHON]: " . file_get_contents($jsonFile . ".err.txt");
            @unlink($jsonFile . ".err.txt");
        }
        responder(true, "Salvo no banco, mas erro ao gerar PDF: " . $logErro);
    }

    responder(true, "Sucesso", [
        "pedido_id" => $pedido_id,
        "pdf" => "pedidos/" . $nomeNovo
    ]);

} catch (Throwable $e) {
    if(isset($mysqli)) $mysqli->rollback();
    responder(false, "Erro PHP: " . $e->getMessage());
}
?>