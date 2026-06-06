<?php
session_start();
require_once '../../config/db.php';

header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('America/Sao_Paulo');

if (!isset($_SESSION['cd_usuario'])) {
    echo json_encode(['success' => false, 'error' => 'Usuário não autenticado.']);
    exit();
}

$cd_usuario_logado = (int)$_SESSION['cd_usuario'];
$cd_unidade_logada = (int)($_SESSION['cd_unidade'] ?? 0);

if ($cd_unidade_logada <= 0) {
    echo json_encode(['success' => false, 'error' => 'Unidade de atendimento não identificada na sessão.']);
    exit();
}

function validarSaldoItem($pdo, $cd_produto, $cd_lote, $quantidade, $cd_unidade) {
    if (!is_numeric($quantidade)) throw new Exception("Quantidade inválida do produto {$cd_produto}.");
    $qtd = (float)$quantidade;
    if ($qtd < 0) throw new Exception("Quantidade negativa não permitida para o produto {$cd_produto}.");
    if ($qtd == 0) return;

    $stmt = $pdo->prepare("SELECT COALESCE(SN_LOTE_VAL,'N') AS SN_LOTE_VAL FROM CAD_PRO WHERE CD_PRODUTO = ?");
    $stmt->execute([$cd_produto]);
    $snLote = (string)($stmt->fetch(PDO::FETCH_ASSOC)['SN_LOTE_VAL'] ?? 'N');

    if ($snLote === 'S') {
        if (empty($cd_lote)) throw new Exception("Produto {$cd_produto} exige lote.");
        $stmtSaldo = $pdo->prepare("SELECT fn_calcular_saldo_atual(?, ?, ?) AS SALDO");
        $stmtSaldo->execute([$cd_produto, $cd_unidade, $cd_lote]);
    } else {
        $stmtSaldo = $pdo->prepare("SELECT fn_calcular_saldo_atual(?, ?, NULL) AS SALDO");
        $stmtSaldo->execute([$cd_produto, $cd_unidade]);
    }

    $saldo = (float)($stmtSaldo->fetch(PDO::FETCH_ASSOC)['SALDO'] ?? 0);
    if ($saldo < $qtd) throw new Exception("Saldo insuficiente para produto {$cd_produto}. Saldo: {$saldo}");
}

function inserirItensAdicionaisAlmox($pdo, $cd_sol, $cd_usuario_logado, $cd_unidade_logada, $adicionais) {
    if (empty($adicionais)) {
        return;
    }

    $sqlInsert = "INSERT INTO IT_SOL_ALMOX (CD_SOL_ALMOX, CD_PRODUTO, CD_LOTE, UNI_CON, QT_SOLICITADA, QT_ATENDIDA, CD_USUARIO, DT_SOLICITACAO)
                  VALUES (?, ?, ?, ?, 0, ?, ?, NOW())";
    $stmtInsert = $pdo->prepare($sqlInsert);

    foreach ($adicionais as $adicional) {
        $cd_produto = $adicional['cd_produto'] ?? null;
        $cd_lote = $adicional['cd_lote'] ?? null;
        $qt_atendida = $adicional['qt_atendida'] ?? 0;

        if (!is_numeric($cd_produto) || !is_numeric($qt_atendida)) {
            throw new Exception('Item adicional inválido informado no modal.');
        }

        $cd_produto = (int)$cd_produto;
        $qtNum = (float)$qt_atendida;
        if (floor($qtNum) != $qtNum) {
            throw new Exception("Quantidade do item adicional {$cd_produto} deve ser inteira.");
        }
        $qt_atendida = (int)$qtNum;
        if ($qt_atendida <= 0) {
            throw new Exception("Quantidade do item adicional {$cd_produto} deve ser maior que zero.");
        }

        $stmtProd = $pdo->prepare("SELECT UNI_CON, COALESCE(SN_LOTE_VAL, 'N') AS SN_LOTE_VAL FROM CAD_PRO WHERE CD_PRODUTO = ?");
        $stmtProd->execute([$cd_produto]);
        $prod = $stmtProd->fetch(PDO::FETCH_ASSOC);
        if (!$prod) {
            throw new Exception("Produto adicional {$cd_produto} não encontrado.");
        }

        if ($cd_lote === '' || $cd_lote === 'null') {
            $cd_lote = null;
        }

        if (($prod['SN_LOTE_VAL'] ?? 'N') !== 'S') {
            $cd_lote = null;
        }

        validarSaldoItem($pdo, $cd_produto, $cd_lote, $qt_atendida, $cd_unidade_logada);

        $stmtInsert->execute([
            $cd_sol,
            $cd_produto,
            $cd_lote,
            $prod['UNI_CON'] ?? 'UN',
            $qt_atendida,
            $cd_usuario_logado
        ]);
    }
}

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $action = $_GET['action'] ?? '';

        if ($action === 'listar_solicitacoes') {
            $data_inicial = $_GET['data_inicial'] ?? date('Y-m-01');
            $data_final = $_GET['data_final'] ?? date('Y-m-t');
            $status = trim((string)($_GET['status'] ?? ''));
            $cd_unidade_solicitante = trim((string)($_GET['cd_unidade'] ?? ''));

            $sql = "SELECT s.CD_SOL_ALMOX,
                           DATE_FORMAT(s.DT_SOLICITACAO, '%d/%m/%Y') AS DT_SOLICITACAO_FORMATADA,
                           s.OBSERVACOES,
                           s.STATUS,
                           s.TP_SOLICITANTE,
                           s.CD_ESTOQUE_DEST,
                           s.CD_UNIDADE_SOL,
                           s.CD_CEN_CUSTO_SOL,
                           u.DESCRICAO AS DESCRICAO_UNIDADE_SOL,
                           cc.DESCRICAO AS DESCRICAO_CEN_CUSTO
                    FROM SOL_ALMOX s
                    LEFT JOIN UNIDADE u ON u.CD_UNIDADE = s.CD_UNIDADE_SOL
                    LEFT JOIN CEN_CUSTO cc ON cc.CD_CEN_CUSTO = s.CD_CEN_CUSTO_SOL
                    WHERE DATE(s.DT_SOLICITACAO) BETWEEN ? AND ?
                      AND s.CD_ESTOQUE_DEST = ?";
            $params = [$data_inicial, $data_final, $cd_unidade_logada];

            if ($status !== '') {
                $sql .= " AND s.STATUS = ?";
                $params[] = $status;
            }
            if ($cd_unidade_solicitante !== '') {
                $sql .= " AND s.CD_UNIDADE_SOL = ?";
                $params[] = $cd_unidade_solicitante;
            }

            $sql .= " ORDER BY s.DT_SOLICITACAO DESC, s.CD_SOL_ALMOX DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            exit();
        }

        if ($action === 'buscar_itens') {
            $cd_sol = (int)($_GET['cd_solicitacao'] ?? 0);
            $stmt = $pdo->prepare("SELECT i.CD_ITEM_SOL_ALMOX,
                                          i.CD_PRODUTO,
                                          p.NOME AS descricao_produto,
                                          COALESCE(p.SN_LOTE_VAL, 'N') AS SN_LOTE_VAL,
                                          i.CD_LOTE,
                                          l.IDENTIFICADOR_LOTE,
                                          DATE_FORMAT(l.DT_VALIDADE, '%d/%m/%Y') AS VALIDADE_LOTE,
                                          i.UNI_CON,
                                          i.QT_SOLICITADA,
                                          i.QT_ATENDIDA
                                   FROM IT_SOL_ALMOX i
                                                                     JOIN SOL_ALMOX s ON s.CD_SOL_ALMOX = i.CD_SOL_ALMOX
                                   JOIN CAD_PRO p ON p.CD_PRODUTO = i.CD_PRODUTO
                                   LEFT JOIN CAD_LOTE l ON l.CD_LOTE = i.CD_LOTE
                                                                     WHERE i.CD_SOL_ALMOX = ?
                                                                         AND s.CD_ESTOQUE_DEST = ?");
                        $stmt->execute([$cd_sol, $cd_unidade_logada]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            exit();
        }

        if ($action === 'buscar_lotes_produto') {
            $cd_produto = (int)($_GET['cd_produto'] ?? 0);
            $cd_lote_atual = $_GET['cd_lote_atual'] ?? null;
            if ($cd_lote_atual === '' || $cd_lote_atual === 'null') $cd_lote_atual = null;

            $stmt = $pdo->prepare("SELECT l.CD_LOTE,
                                          l.IDENTIFICADOR_LOTE,
                                          DATE_FORMAT(l.DT_VALIDADE, '%d/%m/%Y') AS VALIDADE,
                                          fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) AS SALDO
                                   FROM CAD_LOTE l
                                   WHERE l.CD_PRODUTO = ?
                                     AND (fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) > 0 OR l.CD_LOTE = ?)
                                   ORDER BY l.DT_VALIDADE ASC");
            $stmt->execute([$cd_unidade_logada, $cd_produto, $cd_unidade_logada, $cd_lote_atual]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            exit();
        }

        if ($action === 'saldo_total_produto') {
            $cd_produto = (int)($_GET['cd_produto'] ?? 0);
            $stmt = $pdo->prepare("SELECT fn_calcular_saldo_atual(?, ?, NULL) AS SALDO");
            $stmt->execute([$cd_produto, $cd_unidade_logada]);
            echo json_encode(['SALDO' => (float)($stmt->fetch(PDO::FETCH_ASSOC)['SALDO'] ?? 0)]);
            exit();
        }

        if ($action === 'buscar_produto_atendimento') {
            $termo = trim((string)($_GET['termo'] ?? ''));
            if (mb_strlen($termo) < 2) {
                echo json_encode([]);
                exit();
            }
            $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME, UNI_CON, COALESCE(SN_LOTE_VAL, 'N') AS SN_LOTE_VAL
                                   FROM CAD_PRO
                                   WHERE NOME LIKE ? OR CAST(CD_PRODUTO AS CHAR) LIKE ?
                                   ORDER BY NOME ASC
                                   LIMIT 25");
            $like = "%{$termo}%";
            $stmt->execute([$like, $like]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            exit();
        }
    }

    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'salvar_atendimento' || $action === 'consolidar_solicitacao') {
            $cd_sol = (int)($_POST['cd_solicitacao'] ?? 0);
            if ($cd_sol <= 0) throw new Exception('Solicitação inválida.');

            $qt_atendida = $_POST['qt_atendida'] ?? [];
            $cd_lote = $_POST['cd_lote'] ?? [];
            $adicional_cd_produto = $_POST['adicional_cd_produto'] ?? [];
            $adicional_cd_lote = $_POST['adicional_cd_lote'] ?? [];
            $adicional_qt_atendida = $_POST['adicional_qt_atendida'] ?? [];

            $pdo->beginTransaction();

            $stmtSol = $pdo->prepare("SELECT * FROM SOL_ALMOX WHERE CD_SOL_ALMOX = ? FOR UPDATE");
            $stmtSol->execute([$cd_sol]);
            $sol = $stmtSol->fetch(PDO::FETCH_ASSOC);
            if (!$sol) throw new Exception('Solicitação não encontrada.');
            if ((int)($sol['CD_ESTOQUE_DEST'] ?? 0) !== $cd_unidade_logada) {
                throw new Exception('Esta solicitação pertence a outro estoque de atendimento.');
            }
            if ($sol['STATUS'] === 'CONSOLIDADO') throw new Exception('Solicitação já consolidada.');

            $itensAdicionais = [];
            $totalAdicionais = count($adicional_cd_produto);
            for ($i = 0; $i < $totalAdicionais; $i++) {
                $itensAdicionais[] = [
                    'cd_produto' => $adicional_cd_produto[$i] ?? null,
                    'cd_lote' => $adicional_cd_lote[$i] ?? null,
                    'qt_atendida' => $adicional_qt_atendida[$i] ?? null
                ];
            }
            inserirItensAdicionaisAlmox($pdo, $cd_sol, $cd_usuario_logado, $cd_unidade_logada, $itensAdicionais);

            $stmtItens = $pdo->prepare("SELECT i.CD_ITEM_SOL_ALMOX, i.CD_PRODUTO, i.CD_LOTE, i.UNI_CON, i.QT_SOLICITADA, i.QT_ATENDIDA,
                                               COALESCE(p.SN_LOTE_VAL, 'N') AS SN_LOTE_VAL
                                        FROM IT_SOL_ALMOX i
                                        JOIN CAD_PRO p ON p.CD_PRODUTO = i.CD_PRODUTO
                                        WHERE i.CD_SOL_ALMOX = ?");
            $stmtItens->execute([$cd_sol]);
            $itens = $stmtItens->fetchAll(PDO::FETCH_ASSOC);
            if (empty($itens)) throw new Exception('Solicitação sem itens.');

            $stmtUpdItem = $pdo->prepare("UPDATE IT_SOL_ALMOX SET QT_ATENDIDA = ?, CD_LOTE = ? WHERE CD_ITEM_SOL_ALMOX = ? AND CD_SOL_ALMOX = ?");
            $itens_mov = [];

            foreach ($itens as $i) {
                $idItem = (string)$i['CD_ITEM_SOL_ALMOX'];
                $produto = (int)$i['CD_PRODUTO'];
                $qtfRaw = $qt_atendida[$idItem] ?? $i['QT_ATENDIDA'];
                if (!is_numeric($qtfRaw)) {
                    throw new Exception("Quantidade inválida do produto {$produto}.");
                }
                $qtfNum = (float)$qtfRaw;
                if (floor($qtfNum) != $qtfNum) {
                    throw new Exception("Quantidade do produto {$produto} deve ser inteira.");
                }
                $qtf = (int)$qtfNum;
                if ($qtf < 0) throw new Exception("Quantidade negativa do produto {$produto}.");

                $lote = $cd_lote[$idItem] ?? ($i['CD_LOTE'] ?? null);
                if ($lote === '' || $lote === 'null') $lote = null;
                if (($i['SN_LOTE_VAL'] ?? 'N') !== 'S') $lote = null;

                validarSaldoItem($pdo, $produto, $lote, $qtf, $cd_unidade_logada);
                $stmtUpdItem->execute([$qtf, $lote, $idItem, $cd_sol]);

                if ($qtf > 0) {
                    $itens_mov[] = [
                        'id_item' => (int)$idItem,
                        'cd_produto' => $produto,
                        'cd_lote' => $lote,
                        'uni_con' => $i['UNI_CON'] ?? 'UN',
                        'quantidade' => $qtf
                    ];
                }
            }

            if ($action === 'salvar_atendimento') {
                $pdo->prepare("UPDATE SOL_ALMOX SET STATUS = 'ATENDIDO', DT_ATENDIMENTO = NOW() WHERE CD_SOL_ALMOX = ?")->execute([$cd_sol]);
                $pdo->commit();
                echo json_encode(['success' => true]);
                exit();
            }

            if (empty($itens_mov)) throw new Exception('Nenhum item atendido para consolidar.');

            if ($sol['TP_SOLICITANTE'] === 'U') {
                $cd_unidade_dest = (int)($sol['CD_UNIDADE_SOL'] ?? 0);
                if ($cd_unidade_dest <= 0) throw new Exception('Unidade solicitante inválida para transferência.');
                if ($cd_unidade_dest === $cd_unidade_logada) throw new Exception('Unidade solicitante não pode ser igual à unidade de atendimento.');

                $dt = date('Y-m-d H:i:s');
                $stmtTrans = $pdo->prepare("INSERT INTO TRANS_PRO (DT_TRANSFERENCIA, CD_UNIDADE_ORIGEM, CD_UNIDADE_DESTINO, CD_USUARIO, CD_SOL_ALMOX) VALUES (?, ?, ?, ?, ?)");
                $stmtTrans->execute([$dt, $cd_unidade_logada, $cd_unidade_dest, $cd_usuario_logado, $cd_sol]);
                $cd_trans = (int)$pdo->lastInsertId();

                $stmtItTrans = $pdo->prepare("INSERT INTO IT_TRANS_PRO (CD_TRANS_PRO, CD_PRODUTO, CD_LOTE, QUANTIDADE, DT_ITEM, SN_SALVO, SN_CONSOLIDADO) VALUES (?, ?, ?, ?, ?, 'S', 'N')");
                foreach ($itens_mov as $im) {
                    $stmtItTrans->execute([$cd_trans, $im['cd_produto'], $im['cd_lote'], $im['quantidade'], $dt]);
                }
                $pdo->prepare("UPDATE IT_TRANS_PRO SET SN_CONSOLIDADO = 'S' WHERE CD_TRANS_PRO = ? AND SN_SALVO = 'S' AND SN_CONSOLIDADO = 'N'")->execute([$cd_trans]);
            } else {
                $cd_cen_custo = (int)($sol['CD_CEN_CUSTO_SOL'] ?? 0);
                if ($cd_cen_custo <= 0) throw new Exception('Centro de custo solicitante inválido para saída departamento.');

                $dt = date('Y-m-d H:i:s');
                $obs = 'Saída por Pedido Almox #' . $cd_sol;
                $stmtSai = $pdo->prepare("INSERT INTO SAI_PRO (DT_SAIDA, CD_USUARIO, TP_SAIDA, CD_UNIDADE, OBSERVACAO, CD_CEN_CUSTO, CD_SOL_ALMOX) VALUES (?, ?, 'D', ?, ?, ?, ?)");
                $stmtSai->execute([$dt, $cd_usuario_logado, $cd_unidade_logada, $obs, $cd_cen_custo, $cd_sol]);
                $cd_sai = (int)$pdo->lastInsertId();

                $stmtItSai = $pdo->prepare("INSERT INTO IT_SAI_PRO (CD_SAI_PRO, CD_ITEM_SOL_ALMOX, CD_PRODUTO, CD_LOTE, UNI_CON, QUANTIDADE, DT_SAIDA, CD_USUARIO, SN_ACAMADO, SN_SALVO, SN_CONSOLIDADO) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'N', 'S', 'N')");
                foreach ($itens_mov as $im) {
                    $stmtItSai->execute([$cd_sai, $im['id_item'], $im['cd_produto'], $im['cd_lote'], $im['uni_con'], $im['quantidade'], $dt, $cd_usuario_logado]);
                }
                $pdo->prepare("UPDATE IT_SAI_PRO SET SN_CONSOLIDADO = 'S' WHERE CD_SAI_PRO = ? AND SN_SALVO = 'S' AND SN_CONSOLIDADO = 'N'")->execute([$cd_sai]);
            }

            $pdo->prepare("UPDATE SOL_ALMOX SET STATUS = 'CONSOLIDADO', DT_CONSOLIDACAO = NOW() WHERE CD_SOL_ALMOX = ?")->execute([$cd_sol]);
            $pdo->commit();
            echo json_encode(['success' => true]);
            exit();
        }
    }

    echo json_encode(['success' => false, 'error' => 'Requisição inválida.']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
