<?php
require_once 'db.php';

if (isset($pdo)) {
    echo "✅ Conexão realizada com sucesso!";
    $res = $pdo->query("SELECT VERSION() AS versao");
    echo " Versão do MySQL: " . $res->fetch()['versao'];
}
?>
