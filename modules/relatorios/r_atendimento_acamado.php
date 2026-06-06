<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

date_default_timezone_set('America/Sao_Paulo');

$dataInicialRaw = $_GET['data_inicial'] ?? date('Y-m-01');
$dataFinalRaw = $_GET['data_final'] ?? date('Y-m-t');
$status = trim((string)($_GET['status'] ?? ''));
$cdUnidade = trim((string)($_GET['cd_unidade'] ?? ''));

$dataInicial = date('Y-m-d', strtotime($dataInicialRaw));
$dataFinal = date('Y-m-d', strtotime($dataFinalRaw));

$filtrosSql = [
    'DATE(s.DT_SOLICITACAO) BETWEEN ? AND ?'
];

$params = [$dataInicial, $dataFinal];

if ($status !== '') {
    $filtrosSql[] = 's.STATUS = ?';
    $params[] = $status;
}

if ($cdUnidade !== '') {
    $filtrosSql[] = 's.CD_UNIDADE = ?';
    $params[] = $cdUnidade;
}

$nomeUnidadeFiltro = 'Todas';
if ($cdUnidade !== '') {
    $stmtUnidade = $pdo->prepare('SELECT DESCRICAO FROM UNIDADE WHERE CD_UNIDADE = ?');
    $stmtUnidade->execute([$cdUnidade]);
    $descricaoUnidade = $stmtUnidade->fetchColumn();
    if ($descricaoUnidade) {
        $nomeUnidadeFiltro = $cdUnidade . ' - ' . $descricaoUnidade;
    }
}

$sql = "SELECT
            s.CD_SOLICITACAO,
            s.DT_SOLICITACAO,
            s.OBSERVACOES,
            s.STATUS,
            p.CD_PACIENTE,
            p.NOME AS NOME_PACIENTE,
            u.CD_UNIDADE,
            u.DESCRICAO AS DESCRICAO_UNIDADE,
            i.CD_PRODUTO,
            i.UNI_CON,
            i.QT_SOLICITADA,
            i.QT_ATENDIDA,
            pr.NOME AS NOME_PRODUTO,
            COALESCE(pr.SN_LOTE_VAL, 'N') AS SN_LOTE_VAL
        FROM SOL_ACAMADO s
        JOIN CAD_PAC p ON p.CD_PACIENTE = s.CD_PACIENTE
        JOIN UNIDADE u ON u.CD_UNIDADE = s.CD_UNIDADE
        JOIN IT_SOL_ACAMADO i ON i.CD_SOLICITACAO = s.CD_SOLICITACAO
        JOIN CAD_PRO pr ON pr.CD_PRODUTO = i.CD_PRODUTO
        WHERE " . implode(' AND ', $filtrosSql) . "
        ORDER BY u.DESCRICAO ASC, p.NOME ASC, s.DT_SOLICITACAO ASC, s.CD_SOLICITACAO ASC, pr.NOME ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

$solicitacoes = [];
foreach ($registros as $registro) {
    $codigoSolicitacao = $registro['CD_SOLICITACAO'];

    if (!isset($solicitacoes[$codigoSolicitacao])) {
        $solicitacoes[$codigoSolicitacao] = [
            'cabecalho' => [
                'CD_SOLICITACAO' => $registro['CD_SOLICITACAO'],
                'DT_SOLICITACAO' => $registro['DT_SOLICITACAO'],
                'OBSERVACOES' => $registro['OBSERVACOES'],
                'STATUS' => $registro['STATUS'],
                'CD_PACIENTE' => $registro['CD_PACIENTE'],
                'NOME_PACIENTE' => $registro['NOME_PACIENTE'],
                'CD_UNIDADE' => $registro['CD_UNIDADE'],
                'DESCRICAO_UNIDADE' => $registro['DESCRICAO_UNIDADE']
            ],
            'itens' => []
        ];
    }

    $solicitacoes[$codigoSolicitacao]['itens'][] = [
        'CD_PRODUTO' => $registro['CD_PRODUTO'],
        'NOME_PRODUTO' => $registro['NOME_PRODUTO'],
        'UNI_CON' => $registro['UNI_CON'],
        'QT_SOLICITADA' => $registro['QT_SOLICITADA'],
        'QT_ATENDIDA' => $registro['QT_ATENDIDA'],
        'SN_LOTE_VAL' => $registro['SN_LOTE_VAL']
    ];
}

$statusFiltroDescricao = $status !== '' ? $status : 'Todos';
$usuarioImpressao = $_SESSION['usuario'] ?? $_SESSION['nome_usuario'] ?? 'Usuário não identificado';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Atendimento de Acamados</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            color: #000;
            margin: 12px;
        }
        .toolbar {
            text-align: right;
            margin-bottom: 12px;
        }
        .toolbar button {
            padding: 8px 14px;
            border: 1px solid #666;
            background: #f3f3f3;
            cursor: pointer;
        }
        .titulo {
            text-align: center;
            margin-bottom: 10px;
        }
        .titulo h1 {
            font-size: 16px;
            margin: 0 0 4px 0;
        }
        .titulo p {
            margin: 0;
        }
        .filtros {
            border: 1px solid #000;
            padding: 6px 8px;
            margin-bottom: 10px;
        }
        .solicitacao {
            margin-bottom: 10px;
            page-break-inside: avoid;
        }
        .cabecalho-paciente {
            border: 1px solid #000;
            padding: 5px 7px;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .meta-solicitacao {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-weight: normal;
            margin-top: 3px;
        }
        .observacoes {
            font-weight: normal;
            margin-top: 3px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #000;
            padding: 3px 4px;
            vertical-align: middle;
        }
        th {
            text-align: left;
            background: #efefef;
        }
        .col-codigo { width: 8%; }
        .col-unidade { width: 8%; }
        .col-qtd { width: 10%; text-align: center; }
        .col-lote { width: 22%; }
        .col-dispensada { width: 14%; }
        .campo-escrita {
            display: block;
            min-height: 14px;
        }
        .campo-linha {
            display: block;
            border-bottom: 1px solid #000;
            min-height: 14px;
        }
        .rodape {
            margin-top: 14px;
            text-align: right;
        }
        .sem-registros {
            border: 1px solid #000;
            padding: 10px;
            text-align: center;
        }
        @media print {
            .toolbar {
                display: none;
            }
            body {
                margin: 8mm;
            }
            @page {
                size: A4 portrait;
                margin: 8mm;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Imprimir</button>
    </div>

    <div class="titulo">
        <h1>Relatório de Atendimento de Acamados</h1>
        <p>Solicitações e itens para separação/dispensação</p>
    </div>

    <div class="filtros">
        <strong>Período:</strong> <?php echo htmlspecialchars(date('d/m/Y', strtotime($dataInicial))); ?> até <?php echo htmlspecialchars(date('d/m/Y', strtotime($dataFinal))); ?>
        <strong> | Unidade:</strong> <?php echo htmlspecialchars($nomeUnidadeFiltro); ?>
        <strong> | Status:</strong> <?php echo htmlspecialchars($statusFiltroDescricao); ?>
    </div>

    <?php if (empty($solicitacoes)): ?>
        <div class="sem-registros">Nenhuma solicitação encontrada para os filtros informados.</div>
    <?php else: ?>
        <?php foreach ($solicitacoes as $solicitacao): ?>
            <?php $cabecalho = $solicitacao['cabecalho']; ?>
            <div class="solicitacao">
                <div class="cabecalho-paciente">
                    PACIENTE: <?php echo htmlspecialchars($cabecalho['NOME_PACIENTE']); ?>
                    <div class="meta-solicitacao">
                        <span>Pedido: <?php echo htmlspecialchars($cabecalho['CD_SOLICITACAO']); ?></span>
                        <span>Data: <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($cabecalho['DT_SOLICITACAO']))); ?></span>
                        <span>Unidade: <?php echo htmlspecialchars($cabecalho['CD_UNIDADE'] . ' - ' . $cabecalho['DESCRICAO_UNIDADE']); ?></span>
                        <span>Status: <?php echo htmlspecialchars($cabecalho['STATUS']); ?></span>
                    </div>
                    <?php if (!empty($cabecalho['OBSERVACOES'])): ?>
                        <div class="observacoes">Observações: <?php echo nl2br(htmlspecialchars($cabecalho['OBSERVACOES'])); ?></div>
                    <?php endif; ?>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th class="col-codigo">Cód.</th>
                            <th>Item</th>
                            <th class="col-unidade">Unid.</th>
                            <th class="col-qtd">Qtd. Solicitada</th>
                            <th class="col-lote">Lote</th>
                            <th class="col-dispensada">Qtd. Dispensada</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($solicitacao['itens'] as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['CD_PRODUTO']); ?></td>
                                <td><?php echo htmlspecialchars($item['NOME_PRODUTO']); ?></td>
                                <td><?php echo htmlspecialchars($item['UNI_CON']); ?></td>
                                <td class="col-qtd"><?php echo htmlspecialchars((string)$item['QT_SOLICITADA']); ?></td>
                                <td>
                                    <?php if ($item['SN_LOTE_VAL'] === 'S'): ?>
                                        <span class="campo-linha"></span>
                                    <?php else: ?>
                                        <span class="campo-escrita">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="campo-linha"></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="rodape">
        Impresso por: <?php echo htmlspecialchars($usuarioImpressao); ?><br>
        Data de impressão: <?php echo htmlspecialchars(date('d/m/Y H:i:s')); ?>
    </div>
</body>
</html>