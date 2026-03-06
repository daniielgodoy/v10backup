<?php
// teste_python.php
header("Content-Type: text/plain");

echo "--- Teste 1: Versão do Python ---\n";
$out = [];
exec("python --version 2>&1", $out); // Tenta 'python'
if (empty($out)) exec("py --version 2>&1", $out); // Tenta 'py' (comum no windows)
echo implode("\n", $out);

echo "\n\n--- Teste 2: Biblioteca ReportLab ---\n";
$out2 = [];
// Tenta importar a biblioteca para ver se dá erro
exec("python -c \"import reportlab; print('ReportLab OK')\" 2>&1", $out2);
echo implode("\n", $out2);
?>