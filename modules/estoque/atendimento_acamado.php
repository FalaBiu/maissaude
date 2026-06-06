<?php
session_start();
require_once '../../config/db.php';

header('Content-Type: application/json');
date_default_timezone_set('America/Sao_Paulo');

if (!isset($_SESSION['cd_usuario'])) {
    echo json_encode(['success' => false, 'error' => 'Usuário não autenticado.']);
    exit();
}

$cd_usuario_logado = $_SESSION['cd_usuario'];
$cd_unidade_logada = $_SESSION['cd_unidade'] ?? null;
$method = $_SERVER['REQUEST_METHOD'];

function validarSaldoItemAcamado($pdo, $cd_produto, $cd_lote, $quantidade, $cd_unidade) {
    if (!is_numeric($quantidade)) {
        throw new Exception("Quantidade inválida para o produto {$cd_produto}.");
    }

    $qtd = (float)$quantidade;
    if ($qtd < 0) {
        throw new Exception("Não é permitido informar quantidade negativa para o produto {$cd_produto}.");
    }

    if ($qtd == 0) {
        return;
    }

    $stmtCheck = $pdo->prepare("SELECT SN_LOTE_VAL FROM CAD_PRO WHERE CD_PRODUTO = ?");
    $stmtCheck->execute([$cd_produto]);
    $info = $stmtCheck->fetch(PDO::FETCH_ASSOC);
    $sn_lote = $info['SN_LOTE_VAL'] ?? 'N';

    if ($sn_lote === 'S') {
        if (empty($cd_lote)) {
            throw new Exception("Produto {$cd_produto} exige lote. Selecione um lote.");
        }

        $stmtLote = $pdo->prepare("SELECT 1 FROM CAD_LOTE WHERE CD_LOTE = ? AND CD_PRODUTO = ?");
        $stmtLote->execute([$cd_lote, $cd_produto]);
        if (!$stmtLote->fetchColumn()) {
            throw new Exception("Lote informado não pertence ao produto {$cd_produto}.");
        }

        $stmtSaldo = $pdo->prepare("SELECT fn_calcular_saldo_atual(?, ?, ?) AS SALDO");
        $stmtSaldo->execute([$cd_produto, $cd_unidade, $cd_lote]);
    } else {
        $stmtSaldo = $pdo->prepare("SELECT fn_calcular_saldo_atual(?, ?, NULL) AS SALDO");
        $stmtSaldo->execute([$cd_produto, $cd_unidade]);
    }

    $saldo = (float)($stmtSaldo->fetch(PDO::FETCH_ASSOC)['SALDO'] ?? 0);
    if ($saldo < $qtd) {
        throw new Exception("Saldo insuficiente para o produto {$cd_produto}. Saldo atual: {$saldo}");
    }
}

function inserirItensAdicionaisAcamado($pdo, $cd_solicitacao, $cd_usuario_logado, $cd_unidade_logada, $adicionais) {
    if (empty($adicionais)) {
        return;
    }

    $sqlInsert = "INSERT INTO IT_SOL_ACAMADO (CD_SOLICITACAO, CD_PRODUTO, CD_LOTE, UNI_CON, QT_SOLICITADA, QT_ATENDIDA, CD_USUARIO, DT_SOLICITACAO)
                  VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
    $stmtInsert = $pdo->prepare($sqlInsert);

    foreach ($adicionais as $adicional) {
        $cd_produto = $adicional['cd_produto'] ?? null;
        $cd_lote = $adicional['cd_lote'] ?? null;
        $qt_atendida = $adicional['qt_atendida'] ?? 0;

        if (!is_numeric($cd_produto) || !is_numeric($qt_atendida)) {
            throw new Exception('Item adicional inválido informado no modal.');
        }

        $cd_produto = (int)$cd_produto;
        $qt_atendida = (float)$qt_atendida;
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

        validarSaldoItemAcamado($pdo, $cd_produto, $cd_lote, $qt_atendida, $cd_unidade_logada);

        // Itens adicionais entram com solicitada = 0 para manter rastreabilidade de substituição.
        $stmtInsert->execute([
            $cd_solicitacao,
            $cd_produto,
            $cd_lote,
            $prod['UNI_CON'] ?? 'UN',
            0,
            $qt_atendida,
            $cd_usuario_logado
        ]);
    }
}

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? '';

        if ($action === 'listar_solicitacoes') {
            $data_inicial = $_GET['data_inicial'] ?? date('Y-m-01');
            $data_final = $_GET['data_final'] ?? date('Y-m-t');
            $status = $_GET['status'] ?? '';
            $cd_unidade = $_GET['cd_unidade'] ?? '';

            $sql = "SELECT 
                        s.CD_SOLICITACAO,
                        DATE_FORMAT(s.DT_SOLICITACAO, '%d/%m/%Y') AS DT_SOLICITACAO_FORMATADA,
                        p.NOME AS NOME_PACIENTE,
                        u.DESCRICAO AS DESCRICAO_UNIDADE,
                        s.OBSERVACOES,
                        s.STATUS
                    FROM SOL_ACAMADO s
                    JOIN CAD_PAC p ON s.CD_PACIENTE = p.CD_PACIENTE
                    JOIN UNIDADE u ON s.CD_UNIDADE = u.CD_UNIDADE
                    WHERE DATE(s.DT_SOLICITACAO) BETWEEN ? AND ?";
            
            $params = [$data_inicial, $data_final];

            // Adiciona o filtro de status apenas se um status for fornecido
            if (!empty($status)) {
                $sql .= " AND s.STATUS = ?";
                $params[] = $status;
            }

            if (!empty($cd_unidade)) {
                $sql .= " AND s.CD_UNIDADE = ?";
                $params[] = $cd_unidade;
            }

            $sql .= " ORDER BY s.DT_SOLICITACAO DESC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($results);
        }

        elseif ($action === 'buscar_itens') {
            $cd_solicitacao = $_GET['cd_solicitacao'] ?? 0;

            $sql = "SELECT 
                        i.CD_ITEM,
                        i.CD_PRODUTO,
                        p.NOME AS descricao_produto,
                        COALESCE(p.SN_LOTE_VAL, 'N') AS SN_LOTE_VAL,
                        i.CD_LOTE,
                        l.IDENTIFICADOR_LOTE,
                        DATE_FORMAT(l.DT_VALIDADE, '%d/%m/%Y') AS VALIDADE_LOTE,
                        s.CD_UNIDADE,
                        i.UNI_CON,
                        i.QT_SOLICITADA,
                        i.QT_ATENDIDA
                    FROM IT_SOL_ACAMADO i
                    JOIN CAD_PRO p ON i.CD_PRODUTO = p.CD_PRODUTO
                    JOIN SOL_ACAMADO s ON s.CD_SOLICITACAO = i.CD_SOLICITACAO
                    LEFT JOIN CAD_LOTE l ON l.CD_LOTE = i.CD_LOTE
                    WHERE i.CD_SOLICITACAO = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cd_solicitacao]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($results);
        }

        elseif ($action === 'buscar_lotes_produto') {
            $cd_produto = $_GET['cd_produto'] ?? null;
            $cd_unidade = $_GET['cd_unidade'] ?? null;
            $cd_lote_atual = $_GET['cd_lote_atual'] ?? null;

            if ($cd_lote_atual === '' || $cd_lote_atual === 'null') {
                $cd_lote_atual = null;
            }

            if (empty($cd_produto) || empty($cd_unidade)) {
                echo json_encode([]);
                exit();
            }

            $sql = "SELECT l.CD_LOTE, l.IDENTIFICADOR_LOTE, DATE_FORMAT(l.DT_VALIDADE, '%d/%m/%Y') as VALIDADE,
                           fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) as SALDO
                    FROM CAD_LOTE l
                    WHERE l.CD_PRODUTO = ?
                      AND (fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) > 0 OR l.CD_LOTE = ?)
                    ORDER BY l.DT_VALIDADE ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cd_unidade, $cd_produto, $cd_unidade, $cd_lote_atual]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        }

        elseif ($action === 'saldo_total_produto') {
            $cd_produto = $_GET['cd_produto'] ?? null;
            $cd_unidade = $_GET['cd_unidade'] ?? null;

            if (empty($cd_produto) || empty($cd_unidade)) {
                echo json_encode(['SALDO' => 0]);
                exit();
            }

            $stmtSaldo = $pdo->prepare("SELECT fn_calcular_saldo_atual(?, ?, NULL) AS SALDO");
            $stmtSaldo->execute([$cd_produto, $cd_unidade]);
            $saldo = (float)($stmtSaldo->fetch(PDO::FETCH_ASSOC)['SALDO'] ?? 0);
            echo json_encode(['SALDO' => $saldo]);
        }

        elseif ($action === 'buscar_produto_atendimento') {
            $termo = trim($_GET['termo'] ?? '');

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
        }

    } elseif ($method === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'salvar_atendimento') {
            $cd_solicitacao = $_POST['cd_solicitacao'];
            $quantidades_atendidas = $_POST['qt_atendida'] ?? [];
            $lotes_atendidos = $_POST['cd_lote'] ?? [];
            $adicional_cd_produto = $_POST['adicional_cd_produto'] ?? [];
            $adicional_cd_lote = $_POST['adicional_cd_lote'] ?? [];
            $adicional_qt_atendida = $_POST['adicional_qt_atendida'] ?? [];

            if (empty($cd_solicitacao)) {
                throw new Exception('Solicitação inválida para salvar atendimento.');
            }

            $pdo->beginTransaction();

            $stmtSol = $pdo->prepare("SELECT CD_UNIDADE FROM SOL_ACAMADO WHERE CD_SOLICITACAO = ?");
            $stmtSol->execute([$cd_solicitacao]);
            $cd_unidade_sol = $stmtSol->fetchColumn();
            if (!$cd_unidade_sol) {
                throw new Exception('Solicitação não encontrada.');
            }
            if (empty($cd_unidade_logada)) {
                throw new Exception('Unidade logada não identificada para atendimento.');
            }

            $itensAdicionais = [];
            $totalAdicionais = count($adicional_cd_produto);
            for ($i = 0; $i < $totalAdicionais; $i++) {
                $itensAdicionais[] = [
                    'cd_produto' => $adicional_cd_produto[$i] ?? null,
                    'cd_lote' => $adicional_cd_lote[$i] ?? null,
                    'qt_atendida' => $adicional_qt_atendida[$i] ?? null
                ];
            }
            inserirItensAdicionaisAcamado($pdo, $cd_solicitacao, $cd_usuario_logado, $cd_unidade_logada, $itensAdicionais);

            $stmtItens = $pdo->prepare("SELECT i.CD_ITEM, i.CD_PRODUTO, i.CD_LOTE, i.QT_SOLICITADA, i.QT_ATENDIDA, COALESCE(p.SN_LOTE_VAL, 'N') AS SN_LOTE_VAL
                                        FROM IT_SOL_ACAMADO i
                                        JOIN CAD_PRO p ON p.CD_PRODUTO = i.CD_PRODUTO
                                        WHERE i.CD_SOLICITACAO = ?");
            $stmtItens->execute([$cd_solicitacao]);
            $itensSolicitacao = $stmtItens->fetchAll(PDO::FETCH_ASSOC);

            if (empty($itensSolicitacao)) {
                throw new Exception('Esta solicitação não possui itens para atendimento.');
            }

            // 1. Atualizar o status da solicitação para "ATENDIDO"
            $sql_update_sol = "UPDATE SOL_ACAMADO SET STATUS = 'ATENDIDO' WHERE CD_SOLICITACAO = ?";
            $stmt_update_sol = $pdo->prepare($sql_update_sol);
            $stmt_update_sol->execute([$cd_solicitacao]);

            // 2. Atualizar quantidades e lotes na IT_SOL_ACAMADO com validação de saldo
            $sql_update_itens = "UPDATE IT_SOL_ACAMADO SET QT_ATENDIDA = ?, CD_LOTE = ? WHERE CD_ITEM = ? AND CD_SOLICITACAO = ?";
            $stmt_update_itens = $pdo->prepare($sql_update_itens);

            foreach ($itensSolicitacao as $itemSolicitado) {
                $cd_item = (string)$itemSolicitado['CD_ITEM'];
                $cd_produto = (string)$itemSolicitado['CD_PRODUTO'];
                $sn_lote = $itemSolicitado['SN_LOTE_VAL'] ?? 'N';

                $qt_final_raw = $quantidades_atendidas[$cd_item] ?? $itemSolicitado['QT_ATENDIDA'];
                if (!is_numeric($qt_final_raw)) {
                    throw new Exception("Quantidade inválida para o produto {$cd_produto}.");
                }

                $qt_final = (float)$qt_final_raw;
                if ($qt_final < 0) {
                    throw new Exception("Não é permitido quantidade negativa para o produto {$cd_produto}.");
                }

                $cd_lote = $lotes_atendidos[$cd_item] ?? ($itemSolicitado['CD_LOTE'] ?? null);
                if ($cd_lote === '' || $cd_lote === 'null') {
                    $cd_lote = null;
                }

                if ($sn_lote === 'N') {
                    $cd_lote = null;
                }

                validarSaldoItemAcamado($pdo, $cd_produto, $cd_lote, $qt_final, $cd_unidade_logada);
                $stmt_update_itens->execute([$qt_final, $cd_lote, $cd_item, $cd_solicitacao]);
            }

            $pdo->commit();
            echo json_encode(['success' => true]);
        }

        elseif ($action === 'consolidar_solicitacao') {
            $cd_solicitacao = $_POST['cd_solicitacao'];
            $quantidades_atendidas = $_POST['qt_atendida'] ?? [];
            $lotes_atendidos = $_POST['cd_lote'] ?? [];
            $adicional_cd_produto = $_POST['adicional_cd_produto'] ?? [];
            $adicional_cd_lote = $_POST['adicional_cd_lote'] ?? [];
            $adicional_qt_atendida = $_POST['adicional_qt_atendida'] ?? [];

            if (empty($cd_solicitacao)) {
                throw new Exception('Solicitação inválida para consolidar.');
            }

            $pdo->beginTransaction();

            $stmtSol = $pdo->prepare("SELECT CD_PACIENTE, CD_UNIDADE FROM SOL_ACAMADO WHERE CD_SOLICITACAO = ?");
            $stmtSol->execute([$cd_solicitacao]);
            $solicitacao = $stmtSol->fetch(PDO::FETCH_ASSOC);
            if (!$solicitacao) {
                throw new Exception("Solicitação não encontrada.");
            }
            if (empty($cd_unidade_logada)) {
                throw new Exception('Unidade logada não identificada para consolidação.');
            }

            $itensAdicionais = [];
            $totalAdicionais = count($adicional_cd_produto);
            for ($i = 0; $i < $totalAdicionais; $i++) {
                $itensAdicionais[] = [
                    'cd_produto' => $adicional_cd_produto[$i] ?? null,
                    'cd_lote' => $adicional_cd_lote[$i] ?? null,
                    'qt_atendida' => $adicional_qt_atendida[$i] ?? null
                ];
            }
            inserirItensAdicionaisAcamado($pdo, $cd_solicitacao, $cd_usuario_logado, $cd_unidade_logada, $itensAdicionais);

                 $stmtItens = $pdo->prepare("SELECT i.CD_PRODUTO,
                              i.CD_ITEM,
                                     i.CD_LOTE,
                                               i.UNI_CON,
                                               i.QT_SOLICITADA,
                                               i.QT_ATENDIDA,
                                               COALESCE(p.SN_LOTE_VAL, 'N') AS SN_LOTE_VAL
                                        FROM IT_SOL_ACAMADO i
                                        JOIN CAD_PRO p ON p.CD_PRODUTO = i.CD_PRODUTO
                                        WHERE i.CD_SOLICITACAO = ?");
            $stmtItens->execute([$cd_solicitacao]);
            $itensSolicitacao = $stmtItens->fetchAll(PDO::FETCH_ASSOC);

            if (empty($itensSolicitacao)) {
                throw new Exception('Esta solicitação não possui itens para consolidação.');
            }

            // 1. Atualizar quantidades e lotes atendidos na IT_SOL_ACAMADO
            $sql_update_itens = "UPDATE IT_SOL_ACAMADO SET QT_ATENDIDA = ?, CD_LOTE = ? WHERE CD_ITEM = ? AND CD_SOLICITACAO = ?";
            $stmt_update_itens = $pdo->prepare($sql_update_itens);

            // 3. Filtrar itens que realmente foram atendidos (qt > 0) para gerar a saída
            $itens_para_saida = [];

            foreach ($itensSolicitacao as $itemSolicitado) {
                $cd_item = (string)$itemSolicitado['CD_ITEM'];
                $cd_produto = (string)$itemSolicitado['CD_PRODUTO'];
                $sn_lote = $itemSolicitado['SN_LOTE_VAL'] ?? 'N';
                $uni_con = $itemSolicitado['UNI_CON'] ?? 'UN';

                $qt_final_raw = $quantidades_atendidas[$cd_item] ?? $itemSolicitado['QT_ATENDIDA'];
                if (!is_numeric($qt_final_raw)) {
                    throw new Exception("Quantidade inválida para o produto {$cd_produto}.");
                }

                $qt_final = (float)$qt_final_raw;
                if ($qt_final < 0) {
                    throw new Exception("Não é permitido quantidade negativa para o produto {$cd_produto}.");
                }

                $cd_lote = $lotes_atendidos[$cd_item] ?? ($itemSolicitado['CD_LOTE'] ?? null);
                if ($cd_lote === '' || $cd_lote === 'null') {
                    $cd_lote = null;
                }

                if ($sn_lote === 'N') {
                    $cd_lote = null;
                }

                validarSaldoItemAcamado($pdo, $cd_produto, $cd_lote, $qt_final, $cd_unidade_logada);

                $stmt_update_itens->execute([$qt_final, $cd_lote, $cd_item, $cd_solicitacao]);

                if ($qt_final > 0) {
                    $itens_para_saida[] = [
                        'cd_item_sol_acamado' => $cd_item,
                        'cd_produto' => $cd_produto,
                        'quantidade' => $qt_final,
                        'cd_lote' => $cd_lote,
                        'uni_con' => $uni_con
                    ];
                }
            }

            // 4. Se houver itens, gerar a saída de estoque
            if (!empty($itens_para_saida)) {
                $dt_saida = date('Y-m-d H:i:s');

                // 4.1. Inserir o cabeçalho da saída (SAI_PRO)
                $sql_sai_pro = "INSERT INTO SAI_PRO (DT_SAIDA, CD_USUARIO, TP_SAIDA, CD_PACIENTE, CD_UNIDADE, ACAMADO, CD_SOLICITACAO) 
                                VALUES (?, ?, 'P', ?, ?, 'S', ?)";
                $stmt_sai_pro = $pdo->prepare($sql_sai_pro);
                $stmt_sai_pro->execute([
                    $dt_saida,
                    $cd_usuario_logado,
                    $solicitacao['CD_PACIENTE'],
                    $cd_unidade_logada,
                    $cd_solicitacao
                ]);
                $cd_sai_pro = $pdo->lastInsertId();

                // 4.2. Inserir os itens da saída (IT_SAI_PRO)
                $sql_it_sai_pro = "INSERT INTO IT_SAI_PRO (CD_SAI_PRO, CD_ITEM_SOL_ACAMADO, CD_PRODUTO, CD_LOTE, UNI_CON, QUANTIDADE, DT_SAIDA, CD_USUARIO, SN_ACAMADO) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'S')";
                $stmt_it_sai_pro = $pdo->prepare($sql_it_sai_pro);

                foreach ($itens_para_saida as $item_saida) {
                    $stmt_it_sai_pro->execute([
                        $cd_sai_pro,
                        $item_saida['cd_item_sol_acamado'],
                        $item_saida['cd_produto'],
                        $item_saida['cd_lote'],
                        $item_saida['uni_con'],
                        $item_saida['quantidade'],
                        $dt_saida,
                        $cd_usuario_logado
                    ]);
                }

                // 4.3. Fluxo padrão da tela de saída: primeiro salva, depois consolida.
                // Isso garante o disparo da trigger AFTER UPDATE (N -> S) em SN_CONSOLIDADO.
                $stmt_marcar_salvo = $pdo->prepare("UPDATE IT_SAI_PRO SET SN_SALVO = 'S', SN_CONSOLIDADO = 'N' WHERE CD_SAI_PRO = ?");
                $stmt_marcar_salvo->execute([$cd_sai_pro]);

                $stmt_consolidar = $pdo->prepare("UPDATE IT_SAI_PRO SET SN_CONSOLIDADO = 'S' WHERE CD_SAI_PRO = ? AND SN_SALVO = 'S' AND SN_CONSOLIDADO = 'N'");
                $stmt_consolidar->execute([$cd_sai_pro]);
            }

            // 5. Atualizar o status da solicitação para "CONSOLIDADO"
            $sql_update_sol = "UPDATE SOL_ACAMADO SET STATUS = 'CONSOLIDADO' WHERE CD_SOLICITACAO = ?";
            $stmt_update_sol = $pdo->prepare($sql_update_sol);
            $stmt_update_sol->execute([$cd_solicitacao]);

            $pdo->commit();
            echo json_encode(['success' => true]);
        }
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Verifica se o erro é de coluna inexistente (código 1054 para MySQL)
    if ($e->getCode() == '42S22' || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1054)) {
        echo json_encode(['success' => false, 'error' => "Erro de banco de dados: A coluna 'ACAMADO' pode não existir na tabela 'SAI_PRO'. Verifique a estrutura da tabela."]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Erro no banco de dados: ' . $e->getMessage()]);
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>