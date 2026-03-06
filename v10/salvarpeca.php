<?php
// salvarpeca.php — v10 (categorias / itens)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli("localhost", "root", "", "v10");
    $conn->set_charset("utf8mb4");

    // ========= Sanitização / Entrada =========
    $categoria_id = isset($_POST["categoria_id"]) ? (int)$_POST["categoria_id"] : 0;
    $marca        = isset($_POST["marca"]) ? trim($_POST["marca"]) : "";
    $modelo       = isset($_POST["modelo"]) ? trim($_POST["modelo"]) : "";
    $qualidade    = isset($_POST["qualidade"]) ? trim($_POST["qualidade"]) : "";
    $preco        = isset($_POST["preco"]) ? $_POST["preco"] : "0";

    // Normaliza preço (mantém somente dígitos , .) e troca vírgula por ponto
    $preco = preg_replace("/[^0-9.,]/", "", $preco);
    $preco = str_replace(",", ".", $preco);
    $preco = (float)$preco;

    if ($categoria_id <= 0 || $modelo === "" || $preco <= 0) {
        echo "<script>alert('Dados inválidos. Verifique a categoria, modelo e preço.'); window.location.href='addpecas.php';</script>";
        exit;
    }

    // ========= Valida categoria =========
    $stmt = $conn->prepare("SELECT id, nome FROM categorias WHERE id = ?");
    $stmt->bind_param("i", $categoria_id);
    $stmt->execute();
    $cat = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$cat) {
        echo "<script>alert('Categoria não encontrada.'); window.location.href='addpecas.php';</script>";
        exit;
    }

    // Converte strings vazias para NULL (marca/qualidade opcionais)
    $marcaSql     = ($marca === "") ? NULL : $marca;
    $qualidadeSql = ($qualidade === "") ? NULL : $qualidade;

    // ========= Checagem de duplicidade =========
    // Usa IFNULL para comparar NULL/vazio como string vazia de forma consistente
    $sqlCheck = "
        SELECT id 
          FROM itens
         WHERE categoria_id = ?
           AND IFNULL(marca,'')     = IFNULL(?, '')
           AND modelo               = ?
           AND IFNULL(qualidade,'') = IFNULL(?, '')
        LIMIT 1";
    $stmt = $conn->prepare($sqlCheck);
    $stmt->bind_param("isss", $categoria_id, $marcaSql, $modelo, $qualidadeSql);
    $stmt->execute();
    $dup = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($dup) {
        // Já existe → atualiza preço
        $stmt = $conn->prepare("UPDATE itens SET preco = ? WHERE id = ?");
        $stmt->bind_param("di", $preco, $dup["id"]);
        $stmt->execute();
        $stmt->close();

        echo "<script>
            alert('Peça já existia. Preço atualizado com sucesso!');
            window.location.href='addpecas.php';
        </script>";
        exit;
    }

    // ========= Inserção =========
    $stmt = $conn->prepare("
        INSERT INTO itens (categoria_id, marca, modelo, qualidade, preco)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("isssd", $categoria_id, $marcaSql, $modelo, $qualidadeSql, $preco);
    $stmt->execute();
    $stmt->close();

    echo "<script>
        alert('Peça adicionada com sucesso!');
        window.location.href='addpecas.php';
    </script>";
    exit;

} catch (mysqli_sql_exception $e) {
    $msg = addslashes($e->getMessage());
    echo "<script>alert('Erro no banco: {$msg}'); window.location.href='addpecas.php';</script>";
    exit;
}
