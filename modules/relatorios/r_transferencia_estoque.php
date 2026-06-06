<?php
require_once '../../config/db.php';
session_start();

$id = $_GET['id'] ?? null;

if (!$id) {
    echo "Erro: ID da transferência não informado.";
    exit();
}

// Busca Cabeçalho e associa com as descrições das unidades e nome do usuário
$sql = "SELECT tp.*, uo.DESCRICAO as ORIGEM, ud.DESCRICAO as DESTINO, us.NOME as USUARIO
        FROM TRANS_PRO tp
        JOIN UNIDADE uo ON tp.CD_UNIDADE_ORIGEM = uo.CD_UNIDADE
        JOIN UNIDADE ud ON tp.CD_UNIDADE_DESTINO = ud.CD_UNIDADE
        JOIN USUARIOS us ON tp.CD_USUARIO = us.CD_USUARIO
        WHERE tp.CD_TRANS_PRO = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$trans = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$trans) {
    echo "Erro: Transferência #$id não encontrada no banco de dados.";
    exit();
}

// Busca os itens vinculados a esta transferência
$sqlI = "SELECT it.*, p.NOME as PRODUTO, p.UNI_CON, l.IDENTIFICADOR_LOTE as LOTE
         FROM IT_TRANS_PRO it
         JOIN CAD_PRO p ON it.CD_PRODUTO = p.CD_PRODUTO
         LEFT JOIN CAD_LOTE l ON it.CD_LOTE = l.CD_LOTE
         WHERE it.CD_TRANS_PRO = ?";
$stmtI = $pdo->prepare($sqlI);
$stmtI->execute([$id]);
$itens = $stmtI->fetchAll(PDO::FETCH_ASSOC);
$total_itens_enviados = count($itens);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Protocolo de Transferência #<?php echo $id; ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; font-size: 12px; margin: 16px; color: #333; line-height: 1.15; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 6px; margin-bottom: 10px; }
        .header h1 { margin: 0 0 4px 0; font-size: 20px; line-height: 1.1; }
        .header h3 { margin: 0; font-size: 14px; line-height: 1.1; }
        .info-container { display: flex; justify-content: space-between; margin-bottom: 10px; padding: 6px; border: 1px solid #eee; background: #fafafa; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .items-table th, .items-table td { padding: 3px 5px; border: 1px solid #333; font-size: 10px; line-height: 1.1; }
        .items-table th { background: #444; color: #fff; text-align: left; }
        .assinaturas { margin-top: 42px; width: 100%; display: table; }
        .campo-assinatura { display: table-cell; border-top: 1px solid #000; width: 45%; text-align: center; padding-top: 5px; font-size: 11px; }
        .espaco { display: table-cell; width: 10%; }
        @media print {
            .no-print { display: none; }
            body { margin: 6mm; }
            @page { margin: 8mm; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()" style="padding: 10px 20px; cursor: pointer; background: #28a745; color: white; border: none; border-radius: 5px;">
            <i class="fas fa-print"></i> CONFIRMAR IMPRESSÃO
        </button>
    </div>

    <div class="header">
        <h1>MaisSaúde - Sistema de Gestão</h1>
        <h3>PROTOCOLO DE TRANSFERÊNCIA - Nº <?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?></h3>
    </div>

    <div class="info-container">
        <div>
            <strong>UNIDADE ORIGEM:</strong> <?php echo $trans['ORIGEM']; ?><br>
            <strong>DATA/HORA:</strong> <?php echo date('d/m/Y H:i:s', strtotime($trans['DT_TRANSFERENCIA'])); ?>
        </div>
        <div style="text-align: right;">
            <strong>UNIDADE DESTINO:</strong> <?php echo $trans['DESTINO']; ?><br>
            <strong>EMITIDO POR:</strong> <?php echo $trans['USUARIO']; ?>
        </div>
    </div>

    <div style="margin-bottom: 6px; font-size: 10px;">
        <strong>ITENS ENVIADOS:</strong> <?php echo $total_itens_enviados; ?>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th width="80">CÓDIGO</th>
                <th>DESCRIÇÃO DO PRODUTO / LOTE</th>
                <th width="80">UNID</th>
                <th width="100" style="text-align: center;">QUANTIDADE</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($itens as $i): ?>
            <tr>
                <td><?php echo $i['CD_PRODUTO']; ?></td>
                <td><strong><?php echo $i['PRODUTO']; ?><?php echo $i['LOTE'] ? ' - Lote: ' . $i['LOTE'] : ''; ?></strong></td>
                <td><?php echo $i['UNI_CON']; ?></td>
                <td style="text-align: center;"><strong><?php echo $i['QUANTIDADE']; ?></strong></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="assinaturas">
        <div class="campo-assinatura">Responsável pelo Envio (Origem)</div>
        <div class="espaco"></div>
        <div class="campo-assinatura">Responsável pelo Recebimento (Destino)</div>
    </div>

    <div style="margin-top: 16px; text-align: center; font-size: 9px; color: #999; line-height: 1;">
        Documento gerado automaticamente pelo Sistema MaisSaúde em <?php echo date('d/m/Y H:i:s'); ?>
    </div>
</body>
</html>