<?php
session_start();
require_once '../../config/db.php'; 

date_default_timezone_set('America/Sao_Paulo');

// Função de log fundamental para o seu ambiente de desenvolvimento
function debug_log($message) {
    error_log(date('[Y-m-d H:i:s] ') . $message . PHP_EOL, 3, '../../logs/debug.log');
}

// Verificação de segurança de sessão
if (!isset($_SESSION['cd_usuario']) || !isset($_SESSION['cd_unidade'])) {
    debug_log("Acesso negado: usuário ou unidade não está logado.");
    header('Content-Type: application/json');
    echo json_encode(['ERROR' => 'Sessão expirada ou acesso negado', 'error' => 'Sessão expirada ou acesso negado']);
    exit();
}

$cd_usuario = $_SESSION['cd_usuario'];
$cd_unidade_origem_logada = $_SESSION['cd_unidade'];

// --- FUNÇÕES DE AUXÍLIO ORIGINAIS ---

function validarDadosTransferencia($cd_unidade_origem, $cd_unidade_destino, $itens, $pdo = null) {
    if (empty($cd_unidade_destino)) return "Código da unidade de destino é obrigatório.";
    if ($cd_unidade_origem == $cd_unidade_destino) return "Unidade de Origem não pode ser igual à Unidade de Destino.";
    if (empty($itens)) return "A transferência deve conter pelo menos um item.";
    
    // Validar saldo de cada item se PDO foi fornecido
    if ($pdo) {
        foreach ($itens as $item) {
            $cd_produto = $item['CD_PRODUTO'] ?? ($item['codigo'] ?? null);
            $cd_lote = $item['CD_LOTE'] ?? ($item['cd_lote'] ?? null);
            $quantidade = $item['QUANTIDADE'] ?? ($item['quantidade'] ?? null);
            
            // Validar para produto COM ou SEM lote
            $lote_param = ($cd_lote && $cd_lote !== 'null') ? $cd_lote : null;
            $sql = "SELECT fn_calcular_saldo_atual(?, ?, ?) as SALDO";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cd_produto, $cd_unidade_origem, $lote_param]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            $saldo = (int)($resultado['SALDO'] ?? 0);
            
            if ($quantidade > $saldo) {
                $lote_info = ($lote_param) ? ", Lote: $lote_param" : "";
                return "Saldo insuficiente para o produto (Cód: $cd_produto$lote_info). Saldo disponível: $saldo. Quantidade solicitada: $quantidade";
            }
        }
    }
    
    return null;
}

function buscarProdutos($nome, $pdo) {
    $sql = "SELECT CD_PRODUTO, NOME, UNI_CON, SN_LOTE_VAL FROM CAD_PRO WHERE NOME LIKE ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["%$nome%"]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function gerarNovoCodigo($pdo) {
    $sql = "SELECT IFNULL(MAX(CD_TRANS_PRO), 0) + 1 AS NOVO_CODIGO FROM TRANS_PRO";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['NOVO_CODIGO'];
}

function obterSaldoAtualTransferencia($pdo, $cd_produto, $cd_unidade, $cd_lote = null) {
    $stmt = $pdo->prepare("SELECT fn_calcular_saldo_atual(?, ?, ?) AS SALDO");
    $stmt->execute([$cd_produto, $cd_unidade, $cd_lote ?: null]);
    return (float)($stmt->fetch(PDO::FETCH_ASSOC)['SALDO'] ?? 0);
}

// --- TRATAMENTO POST (GRAVAÇÃO COM TRANSAÇÃO) ---

$acao = $_POST['acao'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $acao !== '') {
    debug_log("POST recebido: " . $acao);

    switch ($acao) {
        case 'salvar_transferencia':
            try {
                $itens = json_decode($_POST['itens'], true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new Exception("Erro ao processar a lista de itens (JSON inválido).");
                }

                $cd_trans_pro_post = $_POST['cd_trans_pro'] ?? null;
                $cd_trans_pro_post = ($cd_trans_pro_post !== null && $cd_trans_pro_post !== '') ? (int)$cd_trans_pro_post : null;

                $cd_unidade_origem = $_POST['cd_unidade_origem'];
                $cd_unidade_destino = $_POST['cd_unidade_destino'];
                
                // Trata a data vinda do front ou gera atual
                $dt_raw = $_POST['dt_transferencia'] ?? date('d/m/Y H:i:s');
                $date_obj = DateTime::createFromFormat('d/m/Y H:i:s', $dt_raw);
                if (!$date_obj) {
                    $dt_transferencia = date('Y-m-d H:i:s');
                } else {
                    $dt_transferencia = $date_obj->format('Y-m-d H:i:s');
                }
                
                $cd_usuario_resp = $_POST['cd_usuario'];
                
                $erro = validarDadosTransferencia($cd_unidade_origem, $cd_unidade_destino, $itens, $pdo);
                if ($erro) throw new Exception($erro);

                $pdo->beginTransaction();

                // 1. Inserção/Atualização do Cabeçalho
                if ($cd_trans_pro_post) {
                    $sqlValida = "SELECT 1
                                   FROM TRANS_PRO
                                   WHERE CD_TRANS_PRO = ? AND CD_UNIDADE_ORIGEM = ?
                                   LIMIT 1";
                    $stmtValida = $pdo->prepare($sqlValida);
                    $stmtValida->execute([$cd_trans_pro_post, $cd_unidade_origem]);
                    if (!$stmtValida->fetch()) {
                        throw new Exception("Transferência não encontrada ou sem permissão de edição.");
                    }

                    $sqlCons = "SELECT COUNT(*) AS TOTAL_CONSOLIDADO
                                FROM IT_TRANS_PRO
                                WHERE CD_TRANS_PRO = ?
                                  AND CANCELADO = 'N'
                                  AND SN_CONSOLIDADO = 'S'";
                    $stmtCons = $pdo->prepare($sqlCons);
                    $stmtCons->execute([$cd_trans_pro_post]);
                    $cons = $stmtCons->fetch(PDO::FETCH_ASSOC);
                    if (($cons['TOTAL_CONSOLIDADO'] ?? 0) > 0) {
                        throw new Exception("Transferência já consolidada. Não é permitido editar.");
                    }

                    $stmtCancel = $pdo->prepare("SELECT CANCELADO FROM TRANS_PRO WHERE CD_TRANS_PRO = ?");
                    $stmtCancel->execute([$cd_trans_pro_post]);
                    $rowCancel = $stmtCancel->fetch(PDO::FETCH_ASSOC);
                    if (($rowCancel['CANCELADO'] ?? 'N') === 'S') {
                        throw new Exception('Transferência cancelada não pode ser editada.');
                    }

                    $sql = "UPDATE TRANS_PRO
                            SET DT_TRANSFERENCIA = ?, CD_UNIDADE_DESTINO = ?, CD_USUARIO = ?
                            WHERE CD_TRANS_PRO = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$dt_transferencia, $cd_unidade_destino, $cd_usuario_resp, $cd_trans_pro_post]);
                    $cd_trans_pro = $cd_trans_pro_post;

                    $stmtDel = $pdo->prepare("DELETE FROM IT_TRANS_PRO WHERE CD_TRANS_PRO = ?");
                    $stmtDel->execute([$cd_trans_pro]);
                } else {
                    $sql = "INSERT INTO TRANS_PRO (DT_TRANSFERENCIA, CD_UNIDADE_ORIGEM, CD_UNIDADE_DESTINO, CD_USUARIO, CANCELADO) VALUES (?, ?, ?, ?, 'N')";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$dt_transferencia, $cd_unidade_origem, $cd_unidade_destino, $cd_usuario_resp]);
                    $cd_trans_pro = $pdo->lastInsertId();
                }

                // 2. Inserção dos Itens detalhados
                $sql_item = "INSERT INTO IT_TRANS_PRO (CD_TRANS_PRO, CD_PRODUTO, CD_LOTE, QUANTIDADE, DT_ITEM, SN_SALVO, SN_CONSOLIDADO, CANCELADO) VALUES (?, ?, ?, ?, ?, 'S', 'N', 'N')";
                $stmt_item = $pdo->prepare($sql_item);

                foreach ($itens as $item) {
                    // Trata o CD_LOTE para gravar NULL caso o produto não controle lote
                    $cd_lote_item = $item['CD_LOTE'] ?? ($item['cd_lote'] ?? null);
                    $cd_produto_item = $item['CD_PRODUTO'] ?? ($item['codigo'] ?? null);
                    $quantidade_item = $item['QUANTIDADE'] ?? ($item['quantidade'] ?? null);
                    $lote_id = (!empty($cd_lote_item) && $cd_lote_item !== 'null') ? $cd_lote_item : null;
                    
                    $stmt_item->execute([
                        $cd_trans_pro,
                        $cd_produto_item,
                        $lote_id,
                        $quantidade_item,
                        $dt_transferencia
                    ]);
                }

                $pdo->commit();
                debug_log("SUCESSO: Transferência $cd_trans_pro salva por $cd_usuario.");
                echo json_encode([
                    'SUCCESS' => true,
                    'success' => true,
                    'CD_TRANS_PRO' => $cd_trans_pro,
                    'cd_trans_pro' => $cd_trans_pro,
                    'SN_SALVO' => 'S',
                    'sn_salvo' => 'S',
                    'SN_CONSOLIDADO' => 'N',
                    'sn_consolidado' => 'N'
                ]);
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                debug_log("ERRO ao salvar transferência: " . $e->getMessage());
                echo json_encode([
                    'SUCCESS' => false,
                    'success' => false,
                    'ERROR' => $e->getMessage(),
                    'error' => $e->getMessage()
                ]);
            }
            exit();

        case 'consolidar_transferencia':
            try {
                $cd_trans_pro = $_POST['cd_trans_pro'] ?? null;
                if (!$cd_trans_pro) {
                    throw new Exception("Código da transferência é obrigatório para consolidar.");
                }

                $pdo->beginTransaction();

                $sqlValida = "SELECT 1
                               FROM TRANS_PRO
                               WHERE CD_TRANS_PRO = ? AND CD_UNIDADE_ORIGEM = ?
                               LIMIT 1";
                $stmtValida = $pdo->prepare($sqlValida);
                $stmtValida->execute([$cd_trans_pro, $cd_unidade_origem_logada]);
                if (!$stmtValida->fetch()) {
                    throw new Exception("Transferência não encontrada ou sem permissão.");
                }

                $stmtCancel = $pdo->prepare("SELECT CANCELADO, CD_UNIDADE_ORIGEM FROM TRANS_PRO WHERE CD_TRANS_PRO = ?");
                $stmtCancel->execute([$cd_trans_pro]);
                $rowCancel = $stmtCancel->fetch(PDO::FETCH_ASSOC);
                if (($rowCancel['CANCELADO'] ?? 'N') === 'S') {
                    throw new Exception('Transferência cancelada não pode ser consolidada.');
                }

                $cd_unidade_origem_transferencia = (int)($rowCancel['CD_UNIDADE_ORIGEM'] ?? 0);
                if ($cd_unidade_origem_transferencia <= 0) {
                    throw new Exception('Unidade de origem da transferência inválida.');
                }

                $sqlItens = "SELECT COUNT(*) AS TOTAL_ITENS,
                                    SUM(CASE WHEN SN_CONSOLIDADO = 'S' THEN 1 ELSE 0 END) AS TOTAL_CONSOLIDADOS
                             FROM IT_TRANS_PRO
                             WHERE CD_TRANS_PRO = ?
                               AND CANCELADO = 'N'";
                $stmtItens = $pdo->prepare($sqlItens);
                $stmtItens->execute([$cd_trans_pro]);
                $totais = $stmtItens->fetch(PDO::FETCH_ASSOC);

                if (($totais['TOTAL_ITENS'] ?? 0) == 0) {
                    throw new Exception("Transferência sem itens. Não é possível consolidar.");
                }

                if (($totais['TOTAL_CONSOLIDADOS'] ?? 0) > 0) {
                    throw new Exception("Transferência já está consolidada.");
                }

                // Revalida saldo no momento da consolidação para evitar saldo negativo por concorrência.
                $sqlValidaSaldo = "SELECT i.CD_PRODUTO,
                                          p.NOME,
                                          i.CD_LOTE,
                                          i.QUANTIDADE,
                                          p.SN_LOTE_VAL,
                                          CASE
                                              WHEN p.SN_LOTE_VAL = 'S' THEN fn_calcular_saldo_atual(i.CD_PRODUTO, ?, i.CD_LOTE)
                                              ELSE fn_calcular_saldo_atual(i.CD_PRODUTO, ?, NULL)
                                          END AS SALDO_ATUAL
                                   FROM IT_TRANS_PRO i
                                   JOIN CAD_PRO p ON p.CD_PRODUTO = i.CD_PRODUTO
                                   WHERE i.CD_TRANS_PRO = ?
                                     AND i.CANCELADO = 'N'
                                   HAVING SALDO_ATUAL < i.QUANTIDADE
                                      OR (p.SN_LOTE_VAL = 'S' AND i.CD_LOTE IS NULL)";
                $stmtValidaSaldo = $pdo->prepare($sqlValidaSaldo);
                $stmtValidaSaldo->execute([$cd_unidade_origem_transferencia, $cd_unidade_origem_transferencia, $cd_trans_pro]);
                $itensInvalidos = $stmtValidaSaldo->fetchAll(PDO::FETCH_ASSOC);

                if (!empty($itensInvalidos)) {
                    $erros = [];
                    foreach ($itensInvalidos as $inv) {
                        if (($inv['SN_LOTE_VAL'] ?? 'N') === 'S' && empty($inv['CD_LOTE'])) {
                            $erros[] = "Produto {$inv['CD_PRODUTO']} ({$inv['NOME']}) exige lote.";
                        } else {
                            $erros[] = "Saldo insuficiente para {$inv['NOME']} (Disponível: {$inv['SALDO_ATUAL']}, Solicitado: {$inv['QUANTIDADE']}).";
                        }
                    }
                    throw new Exception(implode(' | ', $erros));
                }

                $sqlConsolida = "UPDATE IT_TRANS_PRO
                                 SET SN_SALVO = 'S', SN_CONSOLIDADO = 'S'
                                 WHERE CD_TRANS_PRO = ? AND CANCELADO = 'N'";
                $stmtConsolida = $pdo->prepare($sqlConsolida);
                $stmtConsolida->execute([$cd_trans_pro]);

                $pdo->commit();
                echo json_encode([
                    'SUCCESS' => true,
                    'success' => true,
                    'CD_TRANS_PRO' => $cd_trans_pro,
                    'cd_trans_pro' => $cd_trans_pro,
                    'SN_SALVO' => 'S',
                    'sn_salvo' => 'S',
                    'SN_CONSOLIDADO' => 'S',
                    'sn_consolidado' => 'S'
                ]);
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                echo json_encode([
                    'SUCCESS' => false,
                    'success' => false,
                    'ERROR' => $e->getMessage(),
                    'error' => $e->getMessage()
                ]);
            }
            exit();

        case 'cancelar_transferencia':
            try {
                $cd_trans_pro = $_POST['cd_trans_pro'] ?? null;
                if (!$cd_trans_pro) {
                    throw new Exception('Código da transferência é obrigatório para cancelar.');
                }

                $pdo->beginTransaction();

                $stmtTrans = $pdo->prepare("SELECT * FROM TRANS_PRO WHERE CD_TRANS_PRO = ? AND CD_UNIDADE_ORIGEM = ? LIMIT 1");
                $stmtTrans->execute([$cd_trans_pro, $cd_unidade_origem_logada]);
                $trans = $stmtTrans->fetch(PDO::FETCH_ASSOC);
                if (!$trans) {
                    throw new Exception('Transferência não encontrada ou sem permissão.');
                }
                if (($trans['CANCELADO'] ?? 'N') === 'S') {
                    throw new Exception('Transferência já está cancelada.');
                }

                $stmtItens = $pdo->prepare("SELECT it.*, p.NOME AS NOME_PRODUTO
                                            FROM IT_TRANS_PRO it
                                            JOIN CAD_PRO p ON p.CD_PRODUTO = it.CD_PRODUTO
                                            WHERE it.CD_TRANS_PRO = ? AND it.CANCELADO = 'N'");
                $stmtItens->execute([$cd_trans_pro]);
                $itens = $stmtItens->fetchAll(PDO::FETCH_ASSOC);
                if (empty($itens)) {
                    throw new Exception('Nenhum item ativo encontrado na transferência.');
                }

                foreach ($itens as $item) {
                    if (($item['SN_CONSOLIDADO'] ?? 'N') !== 'S') {
                        continue;
                    }

                    $saldoDestino = obterSaldoAtualTransferencia($pdo, $item['CD_PRODUTO'], $trans['CD_UNIDADE_DESTINO'], $item['CD_LOTE']);
                    if ($saldoDestino < (float)$item['QUANTIDADE']) {
                        throw new Exception(
                            "Impossível cancelar a transferência. Sem saldo no destino para o produto {$item['CD_PRODUTO']} - {$item['NOME_PRODUTO']}. " .
                            "Saldo atual: {$saldoDestino}, necessário reverter: {$item['QUANTIDADE']}."
                        );
                    }
                }

                $stmtMov = $pdo->prepare("INSERT INTO MOV_EST (CD_PRODUTO, CD_LOTE, CD_UNIDADE, CD_USUARIO, DT_MOVIMENTO, QUANTIDADE, TP_MOVIMENTO, CD_ITEM_REF, TABELA_REF, SN_TRANSFERENCIA)
                                          VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, 'IT_TRANS_PRO', 'S')");
                foreach ($itens as $item) {
                    if (($item['SN_CONSOLIDADO'] ?? 'N') !== 'S') {
                        continue;
                    }

                    $stmtMov->execute([$item['CD_PRODUTO'], $item['CD_LOTE'], $trans['CD_UNIDADE_ORIGEM'], $cd_usuario, $item['QUANTIDADE'], 'E', $item['CD_IT_TRANS_PRO']]);
                    $stmtMov->execute([$item['CD_PRODUTO'], $item['CD_LOTE'], $trans['CD_UNIDADE_DESTINO'], $cd_usuario, $item['QUANTIDADE'], 'S', $item['CD_IT_TRANS_PRO']]);
                }

                $pdo->prepare("UPDATE IT_TRANS_PRO SET CANCELADO='S', SN_SALVO='N', SN_CONSOLIDADO='N', DT_CANCELAMENTO=NOW() WHERE CD_TRANS_PRO = ? AND CANCELADO = 'N'")->execute([$cd_trans_pro]);
                $pdo->prepare("UPDATE TRANS_PRO SET CANCELADO='S', DT_CANCELAMENTO=NOW() WHERE CD_TRANS_PRO = ?")->execute([$cd_trans_pro]);

                $pdo->commit();
                echo json_encode(['SUCCESS' => true, 'success' => true]);
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                echo json_encode(['SUCCESS' => false, 'success' => false, 'ERROR' => $e->getMessage(), 'error' => $e->getMessage()]);
            }
            exit();
    }
}

// --- TRATAMENTO GET (CONSULTAS E MODAIS) ---

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'GET' && $action !== '') {

    switch ($action) {
        case 'novo_codigo':
            $novo = gerarNovoCodigo($pdo);
            echo json_encode(['NOVO_CODIGO' => $novo, 'novo_codigo' => $novo]);
            exit();

        case 'buscar_produto_por_codigo':
            $cd_produto = $_GET['cd_produto'] ?? null;
            $sql = "SELECT CD_PRODUTO, NOME, UNI_CON, SN_LOTE_VAL FROM CAD_PRO WHERE CD_PRODUTO = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cd_produto]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode($res ?: ['ERROR' => 'Produto não encontrado.', 'error' => 'Produto não encontrado.']);
            exit();

        case 'buscar_produto':
            $nome = $_GET['nome'] ?? '';
            $produtos = buscarProdutos($nome, $pdo);
            if ($produtos) {
                foreach ($produtos as $p) {
                    echo "<tr>
                            <td>{$p['CD_PRODUTO']}</td>
                            <td>{$p['NOME']}</td>
                            <td>{$p['UNI_CON']}</td>
                                                        <td class='text-center'><button type='button' class='btn btn-primary btn-sm btn-selecionar-modal btn-selecionar-produto' data-codigo='{$p['CD_PRODUTO']}' data-nome='".htmlspecialchars($p['NOME'], ENT_QUOTES)."' data-unidade='{$p['UNI_CON']}' data-lote='{$p['SN_LOTE_VAL']}'><span class='icone-selecao' aria-hidden='true'>&#10003;</span><span>Selecionar</span></button></td>
                          </tr>";
                }
            } else { echo "<tr><td colspan='4' class='text-center'>Nenhum produto encontrado.</td></tr>"; }
            exit();

        case 'buscar_unidade':
            $nome = $_GET['nome'] ?? '';
            $origem_filtro = $_SESSION['cd_unidade'];
            $sql = "SELECT CD_UNIDADE, DESCRICAO FROM UNIDADE WHERE DESCRICAO LIKE ? AND CD_UNIDADE != ? ORDER BY DESCRICAO LIMIT 50";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(["%$nome%", $origem_filtro]);
            $unidades = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['SUCCESS' => true, 'success' => true, 'UNIDADES' => $unidades, 'unidades' => $unidades]);
            exit();

        case 'listar_lotes_produto':
            $cd_p = $_GET['cd_produto'];
            $cd_u = $_SESSION['cd_unidade'];
            // Chamada da função SQL que você corrigiu anteriormente no ambiente DEV
            $sql = "SELECT l.CD_LOTE, l.IDENTIFICADOR_LOTE, DATE_FORMAT(l.DT_VALIDADE, '%d/%m/%Y') as VALIDADE,
                           fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) as SALDO
                    FROM CAD_LOTE l
                    WHERE l.CD_PRODUTO = ?
                    HAVING SALDO > 0";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cd_u, $cd_p]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            exit();

        case 'buscar_transferencias':
              $tipo = $_GET['tipo'] ?? 'data';
            $origem = $_SESSION['cd_unidade'];

                                      $sql = "SELECT tp.CD_TRANS_PRO AS CODIGO, 
                                              DATE_FORMAT(tp.DT_TRANSFERENCIA, '%d/%m/%Y %H:%i') AS DATA_TRANSFERENCIA,
                                              ud.DESCRICAO AS DESCRICAO_DESTINO,
                                              CASE 
                                                  WHEN IFNULL(tp.CANCELADO, 'N') = 'S' THEN 'CANCELADO'
                                                  WHEN IFNULL(st.SN_CONSOLIDADO, 'N') = 'S' THEN 'CONSOLIDADO'
                                                  WHEN IFNULL(st.SN_SALVO, 'N') = 'S' THEN 'SALVO'
                                                  ELSE 'PENDENTE'
                                              END AS STATUS_TRANSFERENCIA
                                        FROM TRANS_PRO tp
                                        JOIN UNIDADE ud ON tp.CD_UNIDADE_DESTINO = ud.CD_UNIDADE
                                        LEFT JOIN (
                                            SELECT CD_TRANS_PRO,
                                                  CASE WHEN SUM(CASE WHEN CANCELADO = 'N' AND SN_SALVO = 'S' THEN 1 ELSE 0 END) > 0 THEN 'S' ELSE 'N' END AS SN_SALVO,
                                                  CASE WHEN SUM(CASE WHEN CANCELADO = 'N' AND SN_CONSOLIDADO = 'S' THEN 1 ELSE 0 END) > 0 THEN 'S' ELSE 'N' END AS SN_CONSOLIDADO
                                            FROM IT_TRANS_PRO
                                            GROUP BY CD_TRANS_PRO
                                        ) st ON st.CD_TRANS_PRO = tp.CD_TRANS_PRO
                                        WHERE tp.CD_UNIDADE_ORIGEM = ?";
            
            $params = [$origem];
            if ($tipo === 'destino') {
                $valor = $_GET['valor'] ?? '';
                if ($valor !== '') {
                    $sql .= " AND tp.CD_UNIDADE_DESTINO = ?";
                    $params[] = $valor;
                }
            } else {
                $data_inicial = $_GET['data_inicial'] ?? date('Y-m-d');
                $data_final = $_GET['data_final'] ?? date('Y-m-d');

                // Normaliza o campo para suportar registros antigos gravados em formato texto.
                $sql .= " AND DATE(COALESCE(
                                STR_TO_DATE(tp.DT_TRANSFERENCIA, '%Y-%m-%d %H:%i:%s'),
                                STR_TO_DATE(tp.DT_TRANSFERENCIA, '%d/%m/%Y %H:%i:%s'),
                                STR_TO_DATE(tp.DT_TRANSFERENCIA, '%Y-%m-%d'),
                                STR_TO_DATE(tp.DT_TRANSFERENCIA, '%d/%m/%Y')
                            )) BETWEEN ? AND ?";
                $params[] = $data_inicial;
                $params[] = $data_final;
            }
            
            $stmt = $pdo->prepare($sql . " ORDER BY tp.CD_TRANS_PRO DESC LIMIT 50");
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            exit();

        case 'buscar_transferencia':
            $id = $_GET['cd_trans_pro'];
            $sqlT = "SELECT tp.*, ud.DESCRICAO AS NOME_UNIDADE_DESTINO 
                     FROM TRANS_PRO tp 
                     JOIN UNIDADE ud ON tp.CD_UNIDADE_DESTINO = ud.CD_UNIDADE
                                         WHERE tp.CD_TRANS_PRO = ?
                                             AND tp.CD_UNIDADE_ORIGEM = ?";
            $stmtT = $pdo->prepare($sqlT);
                        $stmtT->execute([$id, $cd_unidade_origem_logada]);
            $trans = $stmtT->fetch(PDO::FETCH_ASSOC);

            if($trans) {
                $trans['DT_TRANSFERENCIA'] = date('d/m/Y H:i:s', strtotime($trans['DT_TRANSFERENCIA']));

                                $sqlStatus = "SELECT
                                                                CASE WHEN SUM(CASE WHEN it.CANCELADO = 'N' AND it.SN_SALVO = 'S' THEN 1 ELSE 0 END) > 0 THEN 'S' ELSE 'N' END AS SN_SALVO,
                                                                CASE WHEN SUM(CASE WHEN it.CANCELADO = 'N' AND it.SN_CONSOLIDADO = 'S' THEN 1 ELSE 0 END) > 0 THEN 'S' ELSE 'N' END AS SN_CONSOLIDADO
                                                            FROM IT_TRANS_PRO it
                                                            WHERE it.CD_TRANS_PRO = ?";
                                $stmtStatus = $pdo->prepare($sqlStatus);
                                $stmtStatus->execute([$id]);
                                $status = $stmtStatus->fetch(PDO::FETCH_ASSOC) ?: ['SN_SALVO' => 'N', 'SN_CONSOLIDADO' => 'N'];
                                $trans['SN_SALVO'] = $status['SN_SALVO'] ?? 'N';
                                $trans['SN_CONSOLIDADO'] = $status['SN_CONSOLIDADO'] ?? 'N';
                                $trans['CANCELADO'] = $trans['CANCELADO'] ?? 'N';
            }

            $sqlI = "SELECT it.*, p.NOME AS DESCRICAO_PRODUTO, p.UNI_CON, l.IDENTIFICADOR_LOTE AS LOTE
                     FROM IT_TRANS_PRO it
                     JOIN CAD_PRO p ON it.CD_PRODUTO = p.CD_PRODUTO
                     LEFT JOIN CAD_LOTE l ON it.CD_LOTE = l.CD_LOTE
                     WHERE it.CD_TRANS_PRO = ?";
            $stmtI = $pdo->prepare($sqlI);
            $stmtI->execute([$id]);
            $itensResp = $stmtI->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode([
                'TRANSFERENCIA' => $trans,
                'transferencia' => $trans,
                'ITENS' => $itensResp,
                'itens' => $itensResp
            ]);
            exit();
    }
}
?>