<?php
session_start();
require_once '../../config/db.php'; 

date_default_timezone_set('America/Sao_Paulo');

function verificarOuCriarLote($pdo, $cd_produto, $cd_fornecedor, $identificador, $validade) {
    $sql = "SELECT CD_LOTE FROM CAD_LOTE WHERE CD_PRODUTO = ? AND CD_FORNECEDOR = ? AND IDENTIFICADOR_LOTE = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cd_produto, $cd_fornecedor, $identificador]);
    $lote = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($lote) return $lote['CD_LOTE'];

    $validade_fmt = null;
    if ($validade) {
        $date = DateTime::createFromFormat('Y-m-d', $validade);
        if ($date && $date->format('Y-m-d') === $validade) {
            $validade_fmt = $validade;
        }
    }

    $sqlInsert = "INSERT INTO CAD_LOTE (CD_PRODUTO, CD_FORNECEDOR, IDENTIFICADOR_LOTE, DT_VALIDADE) VALUES (?, ?, ?, ?)";
    $stmtInsert = $pdo->prepare($sqlInsert);
    $stmtInsert->execute([$cd_produto, $cd_fornecedor, $identificador, $validade_fmt]);
    return $pdo->lastInsertId();
}

function buscarProdutos($nome, $pdo) {
    $sql = "SELECT CD_PRODUTO, NOME, UNI_CON, SN_LOTE_VAL FROM CAD_PRO WHERE NOME LIKE ? ORDER BY NOME ASC LIMIT 50";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["%$nome%"]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function buscarValorUnitarioProduto($pdo, $cd_produto) {
    // 1ª Tentativa: Buscar o valor unitário da última entrada deste produto
    $sql = "SELECT VL_UNITARIO FROM IT_ENT_PRO WHERE CD_PRODUTO = ? ORDER BY DT_ENTRADA DESC, CD_ENT_PRO DESC LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cd_produto]);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($res && $res['VL_UNITARIO'] > 0) {
        return $res['VL_UNITARIO'];
    }

    // 2ª Tentativa: Buscar o CUSTO no cadastro do produto
    $sqlCusto = "SELECT CUSTO FROM CAD_PRO WHERE CD_PRODUTO = ?";
    $stmtCusto = $pdo->prepare($sqlCusto);
    $stmtCusto->execute([$cd_produto]);
    $resCusto = $stmtCusto->fetch(PDO::FETCH_ASSOC);
    
    if ($resCusto && $resCusto['CUSTO'] > 0) {
        return $resCusto['CUSTO'];
    }

    // Se não encontrar, retorna null
    return null;
}

$action = $_GET['action'] ?? '';
$cd_usuario = $_SESSION['cd_usuario'];

switch ($action) {
    case 'buscar_produto_por_codigo':
        $cd_produto = $_GET['cd_produto'] ?? null;
        $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME, UNI_CON, SN_LOTE_VAL FROM CAD_PRO WHERE CD_PRODUTO = ?");
        $stmt->execute([$cd_produto]);
        echo json_encode($stmt->fetch(PDO::FETCH_ASSOC) ?: ['error' => 'Produto não encontrado.']);
        break;

    case 'buscar_produto':
        $nome = $_GET['nome'] ?? '';
        $produtos = buscarProdutos($nome, $pdo);

        if ($produtos) {
            foreach ($produtos as $produto) {
                echo "<tr>
                        <td><input type='radio' name='produtoSelecionado' value='{$produto['CD_PRODUTO']}' data-nome='" . htmlspecialchars($produto['NOME']) . "' data-unidade='{$produto['UNI_CON']}' data-sn-lote='{$produto['SN_LOTE_VAL']}'></td>
                        <td>{$produto['CD_PRODUTO']}</td>
                        <td>{$produto['NOME']}</td>
                        <td>{$produto['UNI_CON']}</td>
                      </tr>";
            }
        } else {
            echo "<tr><td colspan='4'>Nenhum produto encontrado</td></tr>";
        }
        break;

    case 'listar_lotes_produto':
        $cd_produto = $_GET['cd_produto'] ?? null;
        $cd_unidade = $_SESSION['cd_unidade'] ?? null;

        if (empty($cd_produto) || empty($cd_unidade)) {
            echo json_encode([]);
            break;
        }

        $sql = "SELECT l.CD_LOTE,
                       l.IDENTIFICADOR_LOTE,
                       l.DT_VALIDADE,
                       DATE_FORMAT(l.DT_VALIDADE, '%d/%m/%Y') AS VALIDADE,
                       fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) AS SALDO
                FROM CAD_LOTE l
                WHERE l.CD_PRODUTO = ?
                HAVING SALDO > 0
                ORDER BY l.DT_VALIDADE ASC, l.IDENTIFICADOR_LOTE ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade, $cd_produto]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        break;

    case 'gerar_inventario':
        $cd_unidade = $_POST['cd_unidade'];
        $flt_paciente = $_POST['flt_paciente'] ?? '';
        $flt_consumo = $_POST['flt_consumo'] ?? '';
        $flt_lote = $_POST['flt_lote'] ?? '';
        $flt_movimentacao = $_POST['flt_movimentacao'] ?? '';
        $flt_zerados = $_POST['flt_zerados'] ?? 'N'; // Padrão: não mostrar zerados
        $flt_especie = $_POST['flt_especie'] ?? '';
        $tipo_geracao = $_POST['tipo_geracao'] ?? 'com_itens';

        try {
            $pdo->beginTransaction();
            $itensInseridos = 0;
            
            // 1. Cabeçalho
            $stmt = $pdo->prepare("INSERT INTO INVENTARIO (CD_UNIDADE, CD_USUARIO, SITUACAO) VALUES (?, ?, 'A')");
            $stmt->execute([$cd_unidade, $cd_usuario]);
            $cd_inv = $pdo->lastInsertId();

            if ($tipo_geracao === 'com_itens') {
                // 2. Filtros dinâmicos: inclui itens com lote (por lote) e sem lote (saldo total do produto)
                $whereExtra = "";
                $paramsFiltros = [];

                // Não adicionar lote ao whereExtra, será tratado separadamente
                if ($flt_paciente !== '') { $whereExtra .= " AND p.SN_PACIENTE = ?"; $paramsFiltros[] = $flt_paciente; }
                if ($flt_consumo !== '') { $whereExtra .= " AND p.SN_CONSUMO = ?"; $paramsFiltros[] = $flt_consumo; }
                if ($flt_especie !== '') { $whereExtra .= " AND p.CD_ESPECIE = ?"; $paramsFiltros[] = $flt_especie; }

                // Tratar filtro de lote especificamente para evitar condições duplicadas
                if ($flt_lote === 'S') {
                    $whereComLote = " AND p.SN_LOTE_VAL = 'S'" . $whereExtra;
                    $whereSemLote = " AND 1 = 0";  // Bloqueia conjunto sem lote quando filtro é "Sim"
                    $paramsComLote = $paramsFiltros;
                    $paramsSemLote = [];
                } elseif ($flt_lote === 'N') {
                    $whereComLote = " AND 1 = 0";  // Bloqueia conjunto com lote quando filtro é "Não"
                    $whereSemLote = " AND p.SN_LOTE_VAL = 'N'" . $whereExtra;
                    $paramsComLote = [];
                    $paramsSemLote = $paramsFiltros;
                } else {
                    // Padrão "Ambos"
                    $whereComLote = " AND p.SN_LOTE_VAL = 'S'" . $whereExtra;
                    $whereSemLote = " AND p.SN_LOTE_VAL = 'N'" . $whereExtra;
                    $paramsComLote = $paramsFiltros;
                    $paramsSemLote = $paramsFiltros;
                }

                // Definir condição de saldo baseado em flt_zerados
                $saldoCondition = "SALDO > 0";
                if ($flt_zerados === 'S') {
                    $saldoCondition = "SALDO = 0";
                } elseif ($flt_zerados === '') {
                    // Ambos: inclui zerados e não zerados
                    $saldoCondition = "1=1";
                }

                // Definir condição de movimentação
                $movimentacaoCondition = "1=1";
                if ($flt_movimentacao === 'S') {
                    $movimentacaoCondition = "tem_movimento = 1";
                } elseif ($flt_movimentacao === 'N') {
                    $movimentacaoCondition = "tem_movimento = 0";
                }

                $sql = "INSERT INTO IT_INVENTARIO (CD_INVENTARIO, CD_PRODUTO, CD_LOTE, QT_ESTOQUE_SISTEMA, QT_ESTOQUE_FISICO, DIFERENCA)
                        SELECT ?, origem.CD_PRODUTO, origem.CD_LOTE, origem.SALDO, origem.SALDO, 0
                        FROM (
                            SELECT l.CD_PRODUTO,
                                   l.CD_LOTE,
                                   fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) AS SALDO,
                                   1 AS tem_movimento
                            FROM CAD_LOTE l
                            JOIN CAD_PRO p ON p.CD_PRODUTO = l.CD_PRODUTO
                            WHERE fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) > 0" . $whereComLote . "

                            UNION ALL

                            SELECT p.CD_PRODUTO,
                                   NULL AS CD_LOTE,
                                   IFNULL(SUM(CASE
                                       WHEN m.TP_MOVIMENTO IN ('E', 'D') THEN m.QUANTIDADE
                                       WHEN m.TP_MOVIMENTO = 'S' THEN -m.QUANTIDADE
                                       ELSE 0
                                   END), 0) AS SALDO,
                                   CASE WHEN COUNT(m.CD_MOV_EST) > 0 THEN 1 ELSE 0 END AS tem_movimento
                            FROM CAD_PRO p
                            LEFT JOIN MOV_EST m
                                   ON m.CD_PRODUTO = p.CD_PRODUTO
                                  AND m.CD_UNIDADE = ?
                            WHERE 1=1" . $whereSemLote . "
                            GROUP BY p.CD_PRODUTO
                        ) origem
                        WHERE " . $saldoCondition . " AND " . $movimentacaoCondition;
                
                $stmt = $pdo->prepare($sql);
                // Passar parâmetros respeitando os placeholders ativos em cada bloco da UNION
                $stmt->execute(array_merge([
                    $cd_inv,
                    $cd_unidade,
                    $cd_unidade
                ], $paramsComLote, [
                    $cd_unidade
                ], $paramsSemLote));

                $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM IT_INVENTARIO WHERE CD_INVENTARIO = ?");
                $stmtCount->execute([$cd_inv]);
                $itensInseridos = (int)$stmtCount->fetchColumn();
                if ($itensInseridos === 0) {
                    throw new Exception('Nenhum item encontrado para os filtros informados. Verifique os filtros ou utilize contagem em branco.');
                }
            }
            
            $pdo->commit();
            echo json_encode([
                'success' => true,
                'cd_inventario' => $cd_inv,
                'itens_inseridos' => $itensInseridos,
                'tipo_geracao' => $tipo_geracao
            ]);
        } catch (Exception $e) { 
            if($pdo->inTransaction()) $pdo->rollBack(); 
            echo json_encode(['success' => false, 'error' => $e->getMessage()]); 
        }
        break;

    case 'adicionar_item_manual':
        $cd_inventario = $_POST['cd_inventario'];
        $cd_produto = $_POST['cd_produto'];
        $identificador_lote = $_POST['identificador_lote'] ?? null;
        $dt_validade = $_POST['dt_validade'] ?? null;
        $qt_fisica = $_POST['qt_fisica'];
        $sn_lote_val = $_POST['sn_lote_val'];

        try {
            $pdo->beginTransaction();

            $cd_lote = null;
            $default_fornecedor = 597; // Fornecedor Padrão (AJUSTE/DOACAO/ETC)

            if ($sn_lote_val === 'S') {
                if (empty($identificador_lote) || empty($dt_validade)) {
                    throw new Exception("Lote e Validade são obrigatórios para este produto.");
                }
                $cd_lote = verificarOuCriarLote($pdo, $cd_produto, $default_fornecedor, $identificador_lote, $dt_validade);
            } else {
                // Produto sem controle de lote: NUNCA gera lote fictício.
                $cd_lote = null;
            }

            if ($sn_lote_val === 'S' && !$cd_lote) throw new Exception("Não foi possível identificar ou criar o lote para o produto.");

            $stmtCheck = $pdo->prepare("SELECT 1
                                        FROM IT_INVENTARIO
                                        WHERE CD_INVENTARIO = ?
                                          AND CD_PRODUTO = ?
                                          AND ((CD_LOTE = ?) OR (CD_LOTE IS NULL AND ? IS NULL))
                                        LIMIT 1");
            $stmtCheck->execute([$cd_inventario, $cd_produto, $cd_lote, $cd_lote]);
            if ($stmtCheck->fetch()) throw new Exception("Este item/lote já está na lista. Edite a quantidade na linha existente.");

            $stmt = $pdo->prepare("INSERT INTO IT_INVENTARIO (CD_INVENTARIO, CD_PRODUTO, CD_LOTE, QT_ESTOQUE_SISTEMA, QT_ESTOQUE_FISICO, DIFERENCA) VALUES (?, ?, ?, 0, ?, ?)");
            $diferenca = (int)$qt_fisica;
            $stmt->execute([$cd_inventario, $cd_produto, $cd_lote, $qt_fisica, $diferenca]);

            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            if($pdo->inTransaction()) $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;
   
    case 'buscar_inventarios':
        $sql = "SELECT i.CD_INVENTARIO,
                   DATE_FORMAT(i.DT_INVENTARIO, '%d/%m/%Y %H:%i') as DATA,
                   i.SITUACAO,
                   u.DESCRICAO as UNIDADE
            FROM INVENTARIO i
            LEFT JOIN UNIDADE u ON u.CD_UNIDADE = i.CD_UNIDADE
            WHERE i.CD_UNIDADE = ?
            ORDER BY FIELD(i.SITUACAO, 'A', 'F', 'C'), i.DT_INVENTARIO DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$_GET['cd_unidade']]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        break;

    case 'excluir_inventario':
        $cd_inv = $_POST['cd_inventario'] ?? null;
        $cd_unidade = $_POST['cd_unidade'] ?? ($_SESSION['cd_unidade'] ?? null);

        if (empty($cd_inv) || empty($cd_unidade)) {
            echo json_encode(['success' => false, 'error' => 'Dados inválidos para exclusão.']);
            break;
        }

        try {
            $pdo->beginTransaction();

            $stmtVal = $pdo->prepare("SELECT SITUACAO FROM INVENTARIO WHERE CD_INVENTARIO = ? AND CD_UNIDADE = ? FOR UPDATE");
            $stmtVal->execute([$cd_inv, $cd_unidade]);
            $inv = $stmtVal->fetch(PDO::FETCH_ASSOC);

            if (!$inv) {
                throw new Exception('Inventário não encontrado para esta unidade.');
            }

            if (($inv['SITUACAO'] ?? '') !== 'A') {
                throw new Exception('Apenas inventários em aberto podem ser excluídos.');
            }

            $stmtDelItens = $pdo->prepare("DELETE FROM IT_INVENTARIO WHERE CD_INVENTARIO = ?");
            $stmtDelItens->execute([$cd_inv]);

            $stmtDelInv = $pdo->prepare("DELETE FROM INVENTARIO WHERE CD_INVENTARIO = ? AND CD_UNIDADE = ? AND SITUACAO = 'A'");
            $stmtDelInv->execute([$cd_inv, $cd_unidade]);

            if ($stmtDelInv->rowCount() === 0) {
                throw new Exception('Não foi possível excluir o inventário.');
            }

            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'listar_itens':
        $pagina = (int)($_GET['pagina'] ?? 1);
        $offset = ($pagina - 1) * 30;
        $stmt = $pdo->prepare("SELECT it.*, p.NOME as NOME_PRODUTO, l.IDENTIFICADOR_LOTE, DATE_FORMAT(l.DT_VALIDADE, '%d/%m/%Y') as VALIDADE 
                               FROM IT_INVENTARIO it JOIN CAD_PRO p ON it.CD_PRODUTO = p.CD_PRODUTO 
                               LEFT JOIN CAD_LOTE l ON it.CD_LOTE = l.CD_LOTE 
                               WHERE it.CD_INVENTARIO = ? ORDER BY p.NOME ASC LIMIT 30 OFFSET $offset");
        $stmt->execute([$_GET['cd_inventario']]);
        $itens = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $total = $pdo->prepare("SELECT COUNT(*) FROM IT_INVENTARIO WHERE CD_INVENTARIO = ?");
        $total->execute([$_GET['cd_inventario']]);
        $total_rows = (int)$total->fetchColumn();
        echo json_encode([
            'itens' => $itens, 
            'total_paginas' => ceil($total_rows / 30), 
            'pagina_atual' => $pagina, 
            'total_registros' => $total_rows
        ]);
        break;

    case 'atualizar_item':
        $upd = $pdo->prepare("UPDATE IT_INVENTARIO SET QT_ESTOQUE_FISICO = ? WHERE CD_IT_INVENTARIO = ?");
        $upd->execute([$_POST['fisico'], $_POST['id']]);
        // Trigger do banco já deve cuidar da diferença, mas retornamos para a tela:
        $res = $pdo->prepare("SELECT DIFERENCA FROM IT_INVENTARIO WHERE CD_IT_INVENTARIO = ?");
        $res->execute([$_POST['id']]);
        echo json_encode(['success' => true, 'diferenca' => (int)$res->fetchColumn()]);
        break;

    case 'finalizar_inventario':
        $cd_inv = $_POST['cd_inventario'];
        try {
            $pdo->beginTransaction();
            // Obter itens com diferença (separando entradas e saídas)
            $stmt = $pdo->prepare("SELECT it.*, p.UNI_CON, p.NOME, p.SN_LOTE_VAL
                                   FROM IT_INVENTARIO it
                                   JOIN CAD_PRO p ON it.CD_PRODUTO = p.CD_PRODUTO
                                   WHERE it.CD_INVENTARIO = ? AND it.DIFERENCA <> 0
                                   ORDER BY it.DIFERENCA DESC");
            $stmt->execute([$cd_inv]);
            $itens = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $stmt_h = $pdo->prepare("SELECT CD_UNIDADE FROM INVENTARIO WHERE CD_INVENTARIO = ?");
            $stmt_h->execute([$cd_inv]);
            $unidade = $stmt_h->fetchColumn();
            $dt_ajuste = date('Y-m-d H:i:s');

            // Separar itens em entradas e saídas
            $itens_entrada = [];
            $itens_saida = [];

            foreach ($itens as $item) {
                if ($item['DIFERENCA'] > 0) {
                    $itens_entrada[] = $item;
                } else {
                    $itens_saida[] = $item;
                }
            }

            // CRIAR UM ÚNICO DOCUMENTO DE ENTRADA com todos os itens
            if (!empty($itens_entrada)) {
                // Validar valores unitários para todos os itens
                foreach ($itens_entrada as $item) {
                    $vl_unitario = buscarValorUnitarioProduto($pdo, $item['CD_PRODUTO']);
                    if ($vl_unitario === null) {
                        throw new Exception("Produto '{$item['NOME']}' (Cód. {$item['CD_PRODUTO']}) não possui valor unitário cadastrado. Por favor, insira o valor de custo no cadastro do produto e tente novamente.");
                    }
                }

                // Criar cabeçalho de entrada única
                $stmt_e = $pdo->prepare("INSERT INTO ENT_PRO (DT_ENTRADA, CD_UNIDADE, CD_USUARIO, TP_ENTRADA, OBSERVACAO) VALUES (?, ?, ?, 'A', ?)");
                $stmt_e->execute([$dt_ajuste, $unidade, $cd_usuario, "Ajuste Inventário #$cd_inv"]);
                $cd_ent = $pdo->lastInsertId();

                // Adicionar todos os itens de entrada neste documento
                foreach ($itens_entrada as $item) {
                    $vl_unitario = buscarValorUnitarioProduto($pdo, $item['CD_PRODUTO']);
                    $stmt_it_e = $pdo->prepare("INSERT INTO IT_ENT_PRO (CD_ENT_PRO, CD_PRODUTO, CD_LOTE, QUANTIDADE, DT_ENTRADA, CD_USUARIO, UNI_CON, VL_UNITARIO, SN_SALVO, SN_CONSOLIDADO) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'S', 'N')");
                    $stmt_it_e->execute([$cd_ent, $item['CD_PRODUTO'], $item['CD_LOTE'], $item['DIFERENCA'], $dt_ajuste, $cd_usuario, $item['UNI_CON'], $vl_unitario]);
                }

                // AUTO-CONSOLIDAR: Marcar todos os itens como consolidados
                $stmt_consolida_ent = $pdo->prepare("UPDATE IT_ENT_PRO SET SN_CONSOLIDADO = 'S' WHERE CD_ENT_PRO = ? AND CANCELADO = 'N'");
                $stmt_consolida_ent->execute([$cd_ent]);
            }

            // CRIAR UM ÚNICO DOCUMENTO DE SAÍDA com todos os itens
            if (!empty($itens_saida)) {
                // Validar saldos antes de criar a saída
                foreach ($itens_saida as $item) {
                    $qtdSaida = abs((int)$item['DIFERENCA']);

                    if (($item['SN_LOTE_VAL'] ?? 'N') === 'S' && empty($item['CD_LOTE'])) {
                        throw new Exception("Produto '{$item['NOME']}' (Cód. {$item['CD_PRODUTO']}) exige lote para ajuste de saída.");
                    }

                    if (($item['SN_LOTE_VAL'] ?? 'N') === 'S') {
                        $stmtSaldo = $pdo->prepare("SELECT fn_calcular_saldo_atual(?, ?, ?) AS SALDO");
                        $stmtSaldo->execute([$item['CD_PRODUTO'], $unidade, $item['CD_LOTE']]);
                    } else {
                        $stmtSaldo = $pdo->prepare("SELECT fn_calcular_saldo_atual(?, ?, NULL) AS SALDO");
                        $stmtSaldo->execute([$item['CD_PRODUTO'], $unidade]);
                    }

                    $saldoAtual = (float)($stmtSaldo->fetch(PDO::FETCH_ASSOC)['SALDO'] ?? 0);
                    if ($saldoAtual < $qtdSaida) {
                        throw new Exception("Saldo insuficiente para ajuste de inventário do produto '{$item['NOME']}' (Cód. {$item['CD_PRODUTO']}). Disponível: {$saldoAtual}, necessário: {$qtdSaida}.");
                    }
                }

                // Criar cabeçalho de saída única
                $stmt_s = $pdo->prepare("INSERT INTO SAI_PRO (DT_SAIDA, CD_UNIDADE, CD_USUARIO, TP_SAIDA, OBSERVACAO) VALUES (?, ?, ?, 'C', ?)");
                $stmt_s->execute([$dt_ajuste, $unidade, $cd_usuario, "Ajuste Inventário #$cd_inv"]);
                $cd_sai = $pdo->lastInsertId();

                // Adicionar todos os itens de saída neste documento e consolidar
                foreach ($itens_saida as $item) {
                    $qtdSaida = abs((int)$item['DIFERENCA']);
                    $stmt_it_s = $pdo->prepare("INSERT INTO IT_SAI_PRO (CD_SAI_PRO, CD_PRODUTO, CD_LOTE, QUANTIDADE, DT_SAIDA, CD_USUARIO, UNI_CON, SN_SALVO, SN_CONSOLIDADO) VALUES (?, ?, ?, ?, ?, ?, ?, 'S', 'N')");
                    $stmt_it_s->execute([$cd_sai, $item['CD_PRODUTO'], $item['CD_LOTE'], $qtdSaida, $dt_ajuste, $cd_usuario, $item['UNI_CON']]);
                }

                // Consolidar todos os itens da saída de uma vez
                $stmt_consolida_saida = $pdo->prepare("UPDATE IT_SAI_PRO SET SN_CONSOLIDADO = 'S' WHERE CD_SAI_PRO = ?");
                $stmt_consolida_saida->execute([$cd_sai]);
            }

            $pdo->prepare("UPDATE INVENTARIO SET SITUACAO = 'F' WHERE CD_INVENTARIO = ?")->execute([$cd_inv]);
            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) { 
            if ($pdo->inTransaction()) $pdo->rollBack(); 
            echo json_encode(['success' => false, 'error' => $e->getMessage()]); 
        }
        break;
}