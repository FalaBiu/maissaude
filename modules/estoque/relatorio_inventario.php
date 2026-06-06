<?php
session_start();
require_once '../../config/db.php';

$cd_inv = $_GET['cd_inventario'];

// Busca dados do cabeçalho
$stmt = $pdo->prepare("SELECT i.*, un.DESCRICAO as UNIDADE, us.NOME as USUARIO 
                       FROM INVENTARIO i 
                       JOIN UNIDADE un ON i.CD_UNIDADE = un.CD_UNIDADE
                       JOIN USUARIOS us ON i.CD_USUARIO = us.CD_USUARIO
                       WHERE i.CD_INVENTARIO = ?");
$stmt->execute([$cd_inv]);
$inv = $stmt->fetch();

// Busca itens
$stmt_it = $pdo->prepare("SELECT it.*, p.NOME as PRODUTO, l.IDENTIFICADOR_LOTE, l.DT_VALIDADE 
                          FROM IT_INVENTARIO it 
                          JOIN CAD_PRO p ON it.CD_PRODUTO = p.CD_PRODUTO
                          JOIN CAD_LOTE l ON it.CD_LOTE = l.CD_LOTE
                          WHERE it.CD_INVENTARIO = ?
                          ORDER BY p.NOME ASC");
$stmt_it->execute([$cd_inv]);
$itens = $stmt_it->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Relatório de Contagem #<?= $cd_inv ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #000; padding: 6px; text-align: left; }
        th { background-color: #eee; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .footer { margin-top: 30px; text-align: center; font-style: italic; }
        .ass { margin-top: 50px; border-top: 1px solid #000; display: inline-block; width: 300px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print">
        <button onclick="window.print()">Imprimir Agora</button>
        <hr>
    </div>

    <div class="header">
        <h2>Relatório para Conferência Física de Estoque</h2>
        <p><b>Inventário Nº:</b> <?= $inv['CD_INVENTARIO'] ?> | <b>Unidade:</b> <?= $inv['UNIDADE'] ?></p>
        <p><b>Data de Abertura:</b> <?= date('d/m/Y H:i', strtotime($inv['DT_INVENTARIO'])) ?> | <b>Responsável:</b> <?= $inv['USUARIO'] ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Produto</th>
                <th>Lote</th>
                <th>Validade</th>
                <th width="80">Sistema</th>
                <th width="100">Contagem Física</th>
                <th width="150">Observação</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($itens as $i): ?>
            <tr>
                <td><?= $i['PRODUTO'] ?></td>
                <td><?= $i['IDENTIFICADOR_LOTE'] ?></td>
                <td><?= date('d/m/Y', strtotime($i['DT_VALIDADE'])) ?></td>
                <td style="text-align: center; color: #777;"><?= (int)$i['QT_ESTOQUE_SISTEMA'] ?></td>
                <td></td> <td></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="footer">
        <p>Total de itens para conferência: <?= count($itens) ?></p>
        <div style="margin-top: 60px;">
            <div class="ass">Assinatura do Conferente</div>
            <div class="ass" style="margin-left: 50px;">Responsável pelo Lançamento</div>
        </div>
    </div>
</body>
</html>