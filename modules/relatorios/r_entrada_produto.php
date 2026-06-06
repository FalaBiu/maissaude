<?php
session_start();
require_once '../../config/db.php';

if (!isset($_GET['id'])) {
    die("Erro: Código da entrada não fornecido.");
}

$cd_ent_pro = $_GET['id'];

// --- Busca dados do cabeçalho da entrada ---
$sql_header = "SELECT 
                    E.*, 
                    U.DESCRICAO AS NOME_UNIDADE, 
                    F.NOME AS NOME_FORNECEDOR,
                    US.NOME AS NOME_USUARIO
               FROM ENT_PRO E
               JOIN UNIDADE U ON E.CD_UNIDADE = U.CD_UNIDADE
               LEFT JOIN CAD_FORNECEDOR F ON E.CD_FORNECEDOR = F.CD_FORNECEDOR
               JOIN USUARIOS US ON E.CD_USUARIO = US.CD_USUARIO
               WHERE E.CD_ENT_PRO = ?";
$stmt_header = $pdo->prepare($sql_header);
$stmt_header->execute([$cd_ent_pro]);
$entrada = $stmt_header->fetch(PDO::FETCH_ASSOC);

if (!$entrada) {
    die("Entrada não encontrada.");
}

// --- Busca itens da entrada ---
$sql_items = "SELECT 
                    I.*, 
                    P.NOME AS NOME_PRODUTO,
                    L.IDENTIFICADOR_LOTE,
                    L.DT_VALIDADE
              FROM IT_ENT_PRO I
              JOIN CAD_PRO P ON I.CD_PRODUTO = P.CD_PRODUTO
              LEFT JOIN CAD_LOTE L ON I.CD_LOTE = L.CD_LOTE
              WHERE I.CD_ENT_PRO = ?
              ORDER BY P.NOME ASC";
$stmt_items = $pdo->prepare($sql_items);
$stmt_items->execute([$cd_ent_pro]);
$itens = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

// calcula valor total da nota com base nos itens
$totalNota = 0;
foreach ($itens as $itm) {
    $totalNota += floatval($itm['VL_UNITARIO']) * floatval($itm['QUANTIDADE']);
}

$tipo_entrada_desc = ($entrada['TP_ENTRADA'] === 'F') ? 'Fiscal (Nota)' : 'Ajuste (Acerto)';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Comprovante de Entrada #<?= htmlspecialchars($cd_ent_pro) ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; font-size: 12px; line-height: 1.4; }
        .container { width: 95%; margin: 0 auto; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
        .header h2 { margin: 0; }
        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 20px; margin-bottom: 20px; }
        .details-grid p { margin: 4px 0; }
        .details-grid b { display: inline-block; width: 120px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size:9px; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        td { white-space: nowrap; }
        /* column width adjustments */
        th:nth-child(1), td:nth-child(1) { width: 50px; }
        th:nth-child(2), td:nth-child(2) { width: auto; }
        th:nth-child(3), td:nth-child(3) { width: 60px; }
        th:nth-child(4), td:nth-child(4) { width: 70px; }
        th:nth-child(5), td:nth-child(5) { width: 80px; }
        th:nth-child(6), td:nth-child(6) { width: 80px; }
        th:nth-child(7), td:nth-child(7) { width: 80px; }
        .text-center { text-align: center; }
        .footer { margin-top: 40px; text-align: center; font-size: 11px; color: #555; }
        .signatures { margin-top: 60px; display: flex; justify-content: space-around; }
        .signature-box { text-align: center; width: 250px; }
        .signature-box .line { border-top: 1px solid #000; margin-top: 40px; }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
            .container { width: 100%; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="container">
        <div class="no-print" style="text-align: center; margin-bottom: 20px;">
            <button onclick="window.print()" style="padding: 10px 20px;">Imprimir</button>
        </div>

        <div class="header">
            <h2>Comprovante de Entrada de Produtos</h2>
            <p>MaisSaúde - Sistema de Gestão</p>
        </div>

        <div class="details-grid">
            <div>
                <p><b>Nº da Entrada:</b> <?= htmlspecialchars($entrada['CD_ENT_PRO']) ?></p>
                <p><b>Data/Hora:</b> <?= date('d/m/Y H:i:s', strtotime($entrada['DT_ENTRADA'])) ?></p>
                <p><b>Tipo de Entrada:</b> <?= htmlspecialchars($tipo_entrada_desc) ?></p>
                <p><b>Unidade:</b> <?= htmlspecialchars($entrada['NOME_UNIDADE']) ?></p>
            </div>
            <div>
                <p><b>Fornecedor:</b> <?= htmlspecialchars($entrada['NOME_FORNECEDOR'] ?? 'N/A') ?></p>
                <p><b>Nº Documento:</b> <?= htmlspecialchars($entrada['NR_DOCUMENTO'] ?? 'N/A') ?></p>
                <p><b>Usuário:</b> <?= htmlspecialchars($entrada['NOME_USUARIO']) ?></p>
                <p><b>Valor Total Nota:</b> R$ <?= number_format($totalNota ?? 0, 2, ',', '.') ?></p>
            </div>
        </div>
        <?php if (!empty($entrada['OBSERVACAO'])): ?>
            <div>
                <p><b>Observação:</b> <?= htmlspecialchars($entrada['OBSERVACAO']) ?></p>
            </div>
        <?php endif; ?>

        <h3>Itens Recebidos</h3>
        <table>
            <thead>
                <tr>
                    <th width="80">Código</th>
                    <th>Produto</th>
                    <th>Lote</th>
                    <th class="text-center">Validade</th>
                    <th class="text-center" width="100">Quantidade</th>
                    <th class="text-right" width="120">Vl. Unit.</th>
                    <th class="text-right" width="120">Vl. Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($itens)): ?>
                    <tr><td colspan="7" class="text-center">Nenhum item encontrado para esta entrada.</td></tr>
                <?php else: ?>
                    <?php foreach($itens as $item): ?>
                    <?php $vl_unit = floatval($item['VL_UNITARIO']);
                          $vl_tot = $vl_unit * floatval($item['QUANTIDADE']); ?>
                    <tr>
                        <td><?= htmlspecialchars($item['CD_PRODUTO']) ?></td>
                        <td><?= htmlspecialchars($item['NOME_PRODUTO']) ?></td>
                        <td><?= htmlspecialchars($item['IDENTIFICADOR_LOTE'] ?? '---') ?></td>
                        <td class="text-center"><?= $item['DT_VALIDADE'] ? date('d/m/Y', strtotime($item['DT_VALIDADE'])) : '---' ?></td>
                        <td class="text-center"><?= htmlspecialchars($item['QUANTIDADE']) ?></td>
                        <td class="text-right">R$ <?= number_format($vl_unit, 4, ',', '.') ?></td>
                        <td class="text-right">R$ <?= number_format($vl_tot, 2, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="signatures">
            <div class="signature-box">
                <div class="line"></div>
                <p>Assinatura do Conferente</p>
            </div>
            <div class="signature-box">
                <div class="line"></div>
                <p>Responsável pelo Lançamento</p>
            </div>
        </div>

        <div class="footer">
            <p>Documento gerado em <?= date('d/m/Y H:i:s') ?></p>
        </div>
    </div>
</body>
</html>