<?php
session_start();
require_once '../../config/db.php'; 

date_default_timezone_set('America/Sao_Paulo');

function debug_log($message) {
    error_log($message . PHP_EOL, 3, '../../logs/debug.log');
}

if (!isset($_SESSION['cd_usuario'])) {
    debug_log("Acesso negado: usuário não está logado.");
    header('Location: ../../modules/usuarios/view_login.php');
    exit();
}

$cd_usuario = $_SESSION['cd_usuario'];
$cd_unidade_logada = $_SESSION['cd_unidade'] ?? null; 

debug_log("Usuário logado: $cd_usuario na Unidade: $cd_unidade_logada");

// --- FUNÇÕES DE UTILIDADE ---

function validarDadosEntrada($tp_entrada) {
    // F=Fiscal, A=Ajuste, E=Empréstimo, D=Doação, R=Devolução
    $tipos_permitidos = ['F', 'A', 'E', 'D', 'R'];
    if (empty($tp_entrada) || !in_array($tp_entrada, $tipos_permitidos)) {
        return "Tipo de Entrada inválido.";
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
    $sql = "SELECT MAX(CD_ENT_PRO) + 1 AS novo_codigo FROM ENT_PRO";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['novo_codigo'] ?? 1; 
}

function verificarOuCriarLote($pdo, $cd_produto, $cd_fornecedor, $identificador, $validade) {
    $sql = "SELECT CD_LOTE FROM CAD_LOTE WHERE CD_PRODUTO = ? AND CD_FORNECEDOR = ? AND IDENTIFICADOR_LOTE = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cd_produto, $cd_fornecedor, $identificador]);
    $lote = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($lote) return $lote['CD_LOTE'];

    $sqlInsert = "INSERT INTO CAD_LOTE (CD_PRODUTO, CD_FORNECEDOR, IDENTIFICADOR_LOTE, DT_VALIDADE) VALUES (?, ?, ?, ?)";
    $stmtInsert = $pdo->prepare($sqlInsert);
    $stmtInsert->execute([$cd_produto, $cd_fornecedor, $identificador, $validade]);
    return $pdo->lastInsertId();
}

function obterSaldoAtual($pdo, $cd_produto, $cd_unidade, $cd_lote) {
    if ($cd_lote) {
        $stmt = $pdo->prepare("SELECT fn_calcular_saldo_atual(?, ?, ?) AS SALDO");
        $stmt->execute([$cd_produto, $cd_unidade, $cd_lote]);
    } else {
        $stmt = $pdo->prepare("SELECT fn_calcular_saldo_atual(?, ?, NULL) AS SALDO");
        $stmt->execute([$cd_produto, $cd_unidade]);
    }
    return (float)($stmt->fetch(PDO::FETCH_ASSOC)['SALDO'] ?? 0);
}

// --- PROCESSAMENTO POST ---

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acao'])) {
    $acao = $_POST['acao'];

    switch ($acao) {
        case 'salvar_entrada':
            try {
                $itens = json_decode($_POST['itens'], true);
                if (json_last_error() !== JSON_ERROR_NONE) throw new Exception("Erro no JSON dos itens.");
                if (empty($itens)) throw new Exception("A entrada deve conter pelo menos um item.");

                $cd_ent_pro_post = isset($_POST['cd_ent_pro']) && $_POST['cd_ent_pro'] !== '' ? (int)$_POST['cd_ent_pro'] : null;
                $tp_entrada      = $_POST['tp_entrada'];
                $dt_entrada      = DateTime::createFromFormat('d/m/Y', $_POST['dt_entrada'])->format('Y-m-d H:i:s');
                $cd_usuario_form = $_POST['cd_usuario'];
                $observacao      = $_POST['observacao'] ?? null;

                // Lógica de fornecedor para tipos que não são FISCAL
                if ($tp_entrada !== 'F') {
                    $cd_fornecedor = 597; // Fornecedor Padrão para Ajuste/Empréstimo/Doação/Devolução
                    $nr_documento  = null;
                } else {
                    $nr_documento  = $_POST['nr_documento'] ?? null;
                    $cd_fornecedor = $_POST['cd_fornecedor'] ?? null;
                    if (empty($nr_documento) || empty($cd_fornecedor)) {
                        throw new Exception("Documento e Fornecedor são obrigatórios para Entrada Fiscal.");
                    }

                    // Regra de chave de negócio: NR_DOCUMENTO + CD_FORNECEDOR não pode duplicar (exceto se for a mesma entrada sendo editada)
                    $sqlDup = "SELECT CD_ENT_PRO FROM ENT_PRO WHERE NR_DOCUMENTO = ? AND CD_FORNECEDOR = ? LIMIT 1";
                    $stmtDup = $pdo->prepare($sqlDup);
                    $stmtDup->execute([$nr_documento, $cd_fornecedor]);
                    $entExistente = $stmtDup->fetch(PDO::FETCH_ASSOC);
                    if ($entExistente && $entExistente['CD_ENT_PRO'] != $cd_ent_pro_post) {
                        throw new Exception("NF já lançada para este fornecedor (Entrada existente: {$entExistente['CD_ENT_PRO']}).");
                    }
                }

                $pdo->beginTransaction();

                if ($cd_ent_pro_post) {
                    // Edição: só permitida se ainda não consolidada e não cancelada
                    $stmtChk = $pdo->prepare("SELECT CANCELADO, (SELECT COUNT(*) FROM IT_ENT_PRO WHERE CD_ENT_PRO=? AND SN_CONSOLIDADO='S' AND CANCELADO='N') AS CONS FROM ENT_PRO WHERE CD_ENT_PRO=?");
                    $stmtChk->execute([$cd_ent_pro_post, $cd_ent_pro_post]);
                    $chk = $stmtChk->fetch(PDO::FETCH_ASSOC);
                    if (!$chk) throw new Exception('Entrada não encontrada.');
                    if ($chk['CANCELADO'] === 'S') throw new Exception('Entrada cancelada não pode ser editada.');
                    if ((int)$chk['CONS'] > 0) throw new Exception('Entrada já consolidada. Para alterar, use Desconsolidar primeiro.');

                    $pdo->prepare("UPDATE ENT_PRO SET DT_ENTRADA=?, CD_USUARIO=?, TP_ENTRADA=?, NR_DOCUMENTO=?, CD_FORNECEDOR=?, OBSERVACAO=? WHERE CD_ENT_PRO=?")
                        ->execute([$dt_entrada, $cd_usuario_form, $tp_entrada, $nr_documento, $cd_fornecedor, $observacao, $cd_ent_pro_post]);
                    $pdo->prepare("DELETE FROM IT_ENT_PRO WHERE CD_ENT_PRO=?")->execute([$cd_ent_pro_post]);
                    $cd_ent_pro = $cd_ent_pro_post;
                } else {
                    // Nova entrada
                    $pdo->prepare("INSERT INTO ENT_PRO (DT_ENTRADA, CD_USUARIO, TP_ENTRADA, CD_UNIDADE, NR_DOCUMENTO, CD_FORNECEDOR, OBSERVACAO) VALUES (?, ?, ?, ?, ?, ?, ?)")
                        ->execute([$dt_entrada, $cd_usuario_form, $tp_entrada, $cd_unidade_logada, $nr_documento, $cd_fornecedor, $observacao]);
                    $cd_ent_pro = $pdo->lastInsertId();
                }

                $sqlItem = "INSERT INTO IT_ENT_PRO (CD_ENT_PRO, CD_PRODUTO, UNI_CON, VL_UNITARIO, QUANTIDADE, DT_ENTRADA, CD_USUARIO, CD_LOTE, SN_SALVO, SN_CONSOLIDADO) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'S', 'N')";
                $stmtItem = $pdo->prepare($sqlItem);
                foreach ($itens as $item) {
                    $cd_lote = null;
                    if (!empty($item['lote']) && !empty($item['validade'])) {
                        $cd_lote = verificarOuCriarLote($pdo, $item['codigo'], $cd_fornecedor, $item['lote'], $item['validade']);
                    }
                    $stmtItem->execute([$cd_ent_pro, $item['codigo'], $item['unidade'], $item['vl_unitario'], $item['quantidade'], $dt_entrada, $cd_usuario_form, $cd_lote]);
                }

                $pdo->commit();
                echo json_encode(['success' => true, 'cd_ent_pro' => $cd_ent_pro, 'SN_SALVO' => 'S', 'SN_CONSOLIDADO' => 'N']);
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            exit();

        case 'cancelar_entrada':
            try {
                $cd_ent_pro = $_POST['cd_ent_pro'] ?? null;
                if (empty($cd_ent_pro)) throw new Exception('Código da entrada inválido.');

                $pdo->beginTransaction();

                // Verificar se já está cancelada
                $stmtChk = $pdo->prepare("SELECT CANCELADO FROM ENT_PRO WHERE CD_ENT_PRO = ?");
                $stmtChk->execute([$cd_ent_pro]);
                $entRow = $stmtChk->fetch(PDO::FETCH_ASSOC);
                if (!$entRow) throw new Exception('Entrada não encontrada.');
                if ($entRow['CANCELADO'] === 'S') throw new Exception('Entrada já está cancelada.');

                // Buscar itens consolidados (apenas esses geraram saldo)
                $stmtItens = $pdo->prepare("
                    SELECT i.CD_IT_ENT_PRO, i.CD_PRODUTO, i.CD_LOTE, i.QUANTIDADE, i.SN_CONSOLIDADO,
                           p.NOME AS NOME_PRODUTO, e.CD_UNIDADE
                    FROM IT_ENT_PRO i
                    JOIN ENT_PRO e ON e.CD_ENT_PRO = i.CD_ENT_PRO
                    JOIN CAD_PRO p ON p.CD_PRODUTO = i.CD_PRODUTO
                    WHERE i.CD_ENT_PRO = ? AND i.CANCELADO = 'N'
                ");
                $stmtItens->execute([$cd_ent_pro]);
                $itens = $stmtItens->fetchAll(PDO::FETCH_ASSOC);

                if (empty($itens)) throw new Exception('Nenhum item ativo encontrado.');

                // Validar saldo para cada item consolidado (vão ter saldo a reverter)
                foreach ($itens as $item) {
                    if ($item['SN_CONSOLIDADO'] !== 'S') continue;
                    $saldo = obterSaldoAtual($pdo, $item['CD_PRODUTO'], $item['CD_UNIDADE'], $item['CD_LOTE']);
                    if ($saldo < (float)$item['QUANTIDADE']) {
                        throw new Exception(
                            "Impossível cancelar essa entrada. Sem saldo no Produto {$item['CD_PRODUTO']} - {$item['NOME_PRODUTO']}. " .
                            "Saldo atual: {$saldo}, necessário reverter: {$item['QUANTIDADE']}."
                        );
                    }
                }

                // Reverter movimentação dos itens consolidados
                $stmtMov = $pdo->prepare("
                    INSERT INTO MOV_EST (CD_PRODUTO, CD_LOTE, CD_UNIDADE, CD_USUARIO, DT_MOVIMENTO, QUANTIDADE, TP_MOVIMENTO, CD_ITEM_REF, TABELA_REF)
                    VALUES (?, ?, ?, ?, NOW(), ?, 'S', ?, 'IT_ENT_PRO')
                ");
                foreach ($itens as $item) {
                    if ($item['SN_CONSOLIDADO'] !== 'S') continue;
                    $stmtMov->execute([
                        $item['CD_PRODUTO'], $item['CD_LOTE'], $item['CD_UNIDADE'],
                        $cd_usuario, $item['QUANTIDADE'], $item['CD_IT_ENT_PRO']
                    ]);
                }

                // Marcar itens e cabeçalho como cancelados
                $pdo->prepare("UPDATE IT_ENT_PRO SET CANCELADO='S', SN_SALVO='N', SN_CONSOLIDADO='N', DT_CANCELAMENTO=NOW() WHERE CD_ENT_PRO=?")->execute([$cd_ent_pro]);
                $pdo->prepare("UPDATE ENT_PRO SET CANCELADO='S', DT_CANCELAMENTO=NOW() WHERE CD_ENT_PRO=?")->execute([$cd_ent_pro]);

                $pdo->commit();
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            exit();

        case 'desconsolidar_entrada':
            try {
                $cd_ent_pro = $_POST['cd_ent_pro'] ?? null;
                if (empty($cd_ent_pro)) throw new Exception('Código da entrada inválido.');

                $pdo->beginTransaction();

                // Validar que está consolidada (e não cancelada)
                $stmtItens = $pdo->prepare("
                    SELECT i.CD_IT_ENT_PRO, i.CD_PRODUTO, i.CD_LOTE, i.QUANTIDADE, i.SN_CONSOLIDADO,
                           p.NOME AS NOME_PRODUTO, e.CD_UNIDADE
                    FROM IT_ENT_PRO i
                    JOIN ENT_PRO e ON e.CD_ENT_PRO = i.CD_ENT_PRO
                    JOIN CAD_PRO p ON p.CD_PRODUTO = i.CD_PRODUTO
                    WHERE i.CD_ENT_PRO = ? AND i.CANCELADO = 'N' AND i.SN_CONSOLIDADO = 'S'
                ");
                $stmtItens->execute([$cd_ent_pro]);
                $itens = $stmtItens->fetchAll(PDO::FETCH_ASSOC);

                if (empty($itens)) throw new Exception('Entrada não está consolidada ou não possui itens ativos.');

                // Validar saldo para reverter
                foreach ($itens as $item) {
                    $saldo = obterSaldoAtual($pdo, $item['CD_PRODUTO'], $item['CD_UNIDADE'], $item['CD_LOTE']);
                    if ($saldo < (float)$item['QUANTIDADE']) {
                        throw new Exception(
                            "Impossível desconsolidar essa entrada. Sem saldo no Produto {$item['CD_PRODUTO']} - {$item['NOME_PRODUTO']}. " .
                            "Saldo atual: {$saldo}, necessário reverter: {$item['QUANTIDADE']}."
                        );
                    }
                }

                // Reverter movimentação
                $stmtMov = $pdo->prepare("
                    INSERT INTO MOV_EST (CD_PRODUTO, CD_LOTE, CD_UNIDADE, CD_USUARIO, DT_MOVIMENTO, QUANTIDADE, TP_MOVIMENTO, CD_ITEM_REF, TABELA_REF)
                    VALUES (?, ?, ?, ?, NOW(), ?, 'S', ?, 'IT_ENT_PRO')
                ");
                foreach ($itens as $item) {
                    $stmtMov->execute([
                        $item['CD_PRODUTO'], $item['CD_LOTE'], $item['CD_UNIDADE'],
                        $cd_usuario, $item['QUANTIDADE'], $item['CD_IT_ENT_PRO']
                    ]);
                }

                // Voltar status para SALVO (permite editar e reconsolidar)
                $pdo->prepare("UPDATE IT_ENT_PRO SET SN_SALVO='S', SN_CONSOLIDADO='N' WHERE CD_ENT_PRO=?")->execute([$cd_ent_pro]);

                $pdo->commit();
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            exit();

        case 'consolidar_entrada':
            try {
                $cd_ent_pro = $_POST['cd_ent_pro'] ?? null;
                if (empty($cd_ent_pro)) throw new Exception('Código da entrada inválido para consolidar.');

                $pdo->beginTransaction();

                // Verificar se existe e não está cancelada
                $stmtChk = $pdo->prepare("SELECT CANCELADO FROM ENT_PRO WHERE CD_ENT_PRO = ?");
                $stmtChk->execute([$cd_ent_pro]);
                $entRow = $stmtChk->fetch(PDO::FETCH_ASSOC);
                if (!$entRow) throw new Exception('Entrada não encontrada.');
                if ($entRow['CANCELADO'] === 'S') throw new Exception('Entrada cancelada não pode ser consolidada.');

                // Verificar itens
                $stmtChkItens = $pdo->prepare("SELECT COUNT(*) FROM IT_ENT_PRO WHERE CD_ENT_PRO=? AND CANCELADO='N'");
                $stmtChkItens->execute([$cd_ent_pro]);
                if ((int)$stmtChkItens->fetchColumn() === 0) throw new Exception('Entrada sem itens ativos para consolidar.');

                // Verificar se já consolidada
                $stmtChkCons = $pdo->prepare("SELECT COUNT(*) FROM IT_ENT_PRO WHERE CD_ENT_PRO=? AND SN_CONSOLIDADO='S' AND CANCELADO='N'");
                $stmtChkCons->execute([$cd_ent_pro]);
                if ((int)$stmtChkCons->fetchColumn() > 0) throw new Exception('Entrada já está consolidada.');

                // Fluxo: primeiro marca como SALVO para garantir N→S no próximo update (trigger)
                $pdo->prepare("UPDATE IT_ENT_PRO SET SN_SALVO='S', SN_CONSOLIDADO='N' WHERE CD_ENT_PRO=? AND CANCELADO='N'")->execute([$cd_ent_pro]);
                // Agora muda para consolidado → dispara TR_AFTER_UPDATE_IT_ENT_PRO
                $pdo->prepare("UPDATE IT_ENT_PRO SET SN_CONSOLIDADO='S' WHERE CD_ENT_PRO=? AND SN_SALVO='S' AND SN_CONSOLIDADO='N' AND CANCELADO='N'")->execute([$cd_ent_pro]);

                $pdo->commit();
                echo json_encode(['success' => true, 'cd_ent_pro' => $cd_ent_pro, 'SN_CONSOLIDADO' => 'S']);
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            exit();
    }
}

// --- PROCESSAMENTO GET ---

if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];

    switch ($action) {
        case 'buscar_ultimo_valor':
            header('Content-Type: application/json');
            $cd_produto = $_GET['CD_PRODUTO'] ?? null;
            if (!$cd_produto) {
                echo json_encode(['valor' => 0]);
                exit;
            }

            // 1ª Tentativa: Buscar o valor unitário da última entrada deste produto
            $sql = "SELECT VL_UNITARIO FROM IT_ENT_PRO WHERE CD_PRODUTO = ? ORDER BY DT_ENTRADA DESC, CD_ENT_PRO DESC LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cd_produto]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($res && $res['VL_UNITARIO'] > 0) {
                echo json_encode(['valor' => $res['VL_UNITARIO'], 'origem' => 'Última Entrada']);
            } else {
                // 2ª Tentativa: Buscar o CUSTO no cadastro do produto
                $sqlCusto = "SELECT CUSTO FROM CAD_PRO WHERE CD_PRODUTO = ?";
                $stmtCusto = $pdo->prepare($sqlCusto);
                $stmtCusto->execute([$cd_produto]);
                $resCusto = $stmtCusto->fetch(PDO::FETCH_ASSOC);
                
                if ($resCusto && $resCusto['CUSTO'] > 0) {
                    echo json_encode(['valor' => $resCusto['CUSTO'], 'origem' => 'Cadastro (Custo)']);
                } else {
                    echo json_encode(['valor' => null, 'origem' => 'não encontrado']);
                }
            }
            exit();

        case 'buscar_produto':
            $nome = $_GET['nome'];
            $produtos = buscarProdutos($nome, $pdo);
            if ($produtos) {
                foreach ($produtos as $produto) {
                    $nomeProduto = htmlspecialchars($produto['NOME'], ENT_QUOTES, 'UTF-8');
                    echo "<tr>
                            <td>{$produto['CD_PRODUTO']}</td><td>{$produto['NOME']}</td><td>{$produto['UNI_CON']}</td>
                            <td class='text-center'><button type='button' class='btn btn-primary btn-sm btn-selecionar-modal btn-selecionar-produto' data-codigo='{$produto['CD_PRODUTO']}' data-nome='{$nomeProduto}' data-unidade='{$produto['UNI_CON']}' data-sn-lote='{$produto['SN_LOTE_VAL']}'><span class='icone-selecao' aria-hidden='true'>&#10003;</span><span>Selecionar</span></button></td>
                          </tr>";
                }
            } else { echo "<tr><td colspan='4'>Nenhum produto encontrado</td></tr>"; }
            exit();

        case 'buscar_produto_por_codigo':
            $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME, UNI_CON, SN_LOTE_VAL FROM CAD_PRO WHERE CD_PRODUTO = ?");
            $stmt->execute([$_GET['cd_produto']]);
            header('Content-Type: application/json');
            echo json_encode($stmt->fetch(PDO::FETCH_ASSOC) ?: ['error' => 'Produto não encontrado.']);
            exit();

        case 'novo_codigo':
            echo gerarNovoCodigo($pdo);
            exit();

        case 'buscar_entrada':
            $cd_ent_pro = $_GET['cd_ent_pro'] ?? null;
            if (empty($cd_ent_pro)) {
                echo json_encode(['error' => 'Código não informado.']);
                exit();
            }

            $sql = "SELECT E.*, U.DESCRICAO AS NOME_UNIDADE_ORIGEM 
                    FROM ENT_PRO E 
                    LEFT JOIN UNIDADE U ON E.CD_UNIDADE = U.CD_UNIDADE 
                    WHERE E.CD_ENT_PRO = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cd_ent_pro]);
            $entrada = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$entrada) {
                echo json_encode(['error' => 'Entrada não encontrada.']);
                exit();
            }

            $nome_fornecedor = null;
            if (!empty($entrada['CD_FORNECEDOR'])) {
                $stmtF = $pdo->prepare("SELECT NOME FROM CAD_FORNECEDOR WHERE CD_FORNECEDOR = ?");
                $stmtF->execute([$entrada['CD_FORNECEDOR']]);
                $f = $stmtF->fetch(PDO::FETCH_ASSOC);
                $nome_fornecedor = $f['NOME'] ?? null;
            }

            $stmtItems = $pdo->prepare("SELECT IT.*, P.NOME AS descricao_produto, L.IDENTIFICADOR_LOTE, L.DT_VALIDADE 
                                       FROM IT_ENT_PRO IT 
                                       LEFT JOIN CAD_PRO P ON IT.CD_PRODUTO = P.CD_PRODUTO 
                                       LEFT JOIN CAD_LOTE L ON IT.CD_LOTE = L.CD_LOTE 
                                       WHERE IT.CD_ENT_PRO = ?");
            $stmtItems->execute([$cd_ent_pro]);
            $itens = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

            // Calcular status agregado
            $status = 'SALVO';
            if ($entrada['CANCELADO'] === 'S') {
                $status = 'CANCELADO';
            } elseif (count($itens) > 0 && array_sum(array_map(fn($i) => $i['SN_CONSOLIDADO'] === 'S' ? 1 : 0, $itens)) === count($itens)) {
                $status = 'CONSOLIDADO';
            }

            $entrada['nome_fornecedor'] = $nome_fornecedor;
            $entrada['nome_unidade'] = $entrada['NOME_UNIDADE_ORIGEM'] ?? ($_SESSION['descricao_unidade'] ?? null);
            $entrada['STATUS'] = $status;

            echo json_encode(['entrada' => $entrada, 'itens' => $itens]);
            exit();

        case 'listar_entradas_paginadas':
            $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
            $limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 10;
            $offset = ($page - 1) * $limit;

            $where = [];
            $params = [];

            $where[] = 'E.CD_UNIDADE = ?';
            $params[] = $cd_unidade_logada;

            $usarFiltroData = ($_GET['usar_filtro_data'] ?? 'S') === 'S';
            $usarFiltroTipo = ($_GET['usar_filtro_tipo'] ?? 'N') === 'S';
            $usarFiltroStatus = ($_GET['usar_filtro_status'] ?? 'N') === 'S';
            $usarFiltroFornecedor = ($_GET['usar_filtro_fornecedor'] ?? 'N') === 'S';
            $usarFiltroDocumento = ($_GET['usar_filtro_documento'] ?? 'N') === 'S';

            if ($usarFiltroData && !empty($_GET['date_from'])) {
                $where[] = 'E.DT_ENTRADA >= ?';
                $params[] = $_GET['date_from'] . ' 00:00:00';
            }
            if ($usarFiltroData && !empty($_GET['date_to'])) {
                $where[] = 'E.DT_ENTRADA <= ?';
                $params[] = $_GET['date_to'] . ' 23:59:59';
            }

            if ($usarFiltroTipo && isset($_GET['tp_entrada_filter']) && $_GET['tp_entrada_filter'] !== '') {
                $where[] = 'E.TP_ENTRADA = ?';
                $params[] = $_GET['tp_entrada_filter'];
            }

            if ($usarFiltroFornecedor && !empty($_GET['fornecedor_filter'])) {
                $where[] = 'F.NOME LIKE ?';
                $params[] = '%' . $_GET['fornecedor_filter'] . '%';
            }

            if ($usarFiltroDocumento && !empty($_GET['documento_filter'])) {
                $where[] = 'E.NR_DOCUMENTO LIKE ?';
                $params[] = '%' . $_GET['documento_filter'] . '%';
            }

            $whereSql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

            $statusFilter = '';
            if ($usarFiltroStatus && !empty($_GET['status_filter'])) {
                $statusFilter = strtoupper(trim($_GET['status_filter']));
            }

            $sqlBase = "SELECT E.CD_ENT_PRO, E.DT_ENTRADA, E.TP_ENTRADA, E.NR_DOCUMENTO, E.CD_FORNECEDOR,
                       E.CANCELADO,
                       U.DESCRICAO AS NOME_UNIDADE, F.NOME AS NOME_FORNECEDOR,
                       (SELECT COUNT(*) FROM IT_ENT_PRO WHERE CD_ENT_PRO=E.CD_ENT_PRO AND SN_CONSOLIDADO='S' AND CANCELADO='N') AS QTDE_CONS,
                       (SELECT COUNT(*) FROM IT_ENT_PRO WHERE CD_ENT_PRO=E.CD_ENT_PRO AND CANCELADO='N') AS QTDE_TOTAL,
                       CASE
                           WHEN E.CANCELADO = 'S' THEN 'CANCELADO'
                           WHEN (SELECT COUNT(*) FROM IT_ENT_PRO WHERE CD_ENT_PRO=E.CD_ENT_PRO AND CANCELADO='N') > 0
                                AND (SELECT COUNT(*) FROM IT_ENT_PRO WHERE CD_ENT_PRO=E.CD_ENT_PRO AND SN_CONSOLIDADO='S' AND CANCELADO='N') =
                                    (SELECT COUNT(*) FROM IT_ENT_PRO WHERE CD_ENT_PRO=E.CD_ENT_PRO AND CANCELADO='N')
                           THEN 'CONSOLIDADO'
                           ELSE 'SALVO'
                       END AS STATUS
                    FROM ENT_PRO E
                    LEFT JOIN UNIDADE U ON E.CD_UNIDADE = U.CD_UNIDADE
                    LEFT JOIN CAD_FORNECEDOR F ON E.CD_FORNECEDOR = F.CD_FORNECEDOR
                    $whereSql";

            $sqlCount = "SELECT COUNT(*) FROM (" . $sqlBase . ") X WHERE 1=1";
            $paramsCount = $params;
            if (in_array($statusFilter, ['SALVO', 'CONSOLIDADO', 'CANCELADO'], true)) {
                $sqlCount .= " AND X.STATUS = ?";
                $paramsCount[] = $statusFilter;
            }
            $stmtCount = $pdo->prepare($sqlCount);
            $stmtCount->execute($paramsCount);
            $totalRegistros = (int)$stmtCount->fetchColumn();
            $totalPaginas = (int)ceil($totalRegistros / $limit);

            $sql = "SELECT * FROM (" . $sqlBase . ") X WHERE 1=1";
            $paramsBusca = $params;
            if (in_array($statusFilter, ['SALVO', 'CONSOLIDADO', 'CANCELADO'], true)) {
                $sql .= " AND X.STATUS = ?";
                $paramsBusca[] = $statusFilter;
            }
            $sql .= " ORDER BY X.CD_ENT_PRO DESC LIMIT ? OFFSET ?";

            $stmt = $pdo->prepare($sql);
            $idx = 1;
            foreach ($paramsBusca as $param) {
                $stmt->bindValue($idx, $param);
                $idx++;
            }
            $stmt->bindValue($idx, (int)$limit, PDO::PARAM_INT);
            $idx++;
            $stmt->bindValue($idx, (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $result = [];
            foreach ($rows as $r) {
                $tipo_desc = 'Outro';
                switch($r['TP_ENTRADA']){
                    case 'F': $tipo_desc = 'Fiscal (Nota)'; break;
                    case 'A': $tipo_desc = 'Ajuste'; break;
                    case 'E': $tipo_desc = 'Empréstimo'; break;
                    case 'D': $tipo_desc = 'Doação'; break;
                    case 'R': $tipo_desc = 'Devolução'; break;
                }

                $status = $r['STATUS'] ?? 'SALVO';

                $result[] = [
                    'codigo' => $r['CD_ENT_PRO'],
                    'nr_documento' => $r['NR_DOCUMENTO'],
                    'cd_fornecedor' => $r['CD_FORNECEDOR'],
                    'nome_fornecedor' => $r['NOME_FORNECEDOR'],
                    'data_entrada' => date('d/m/Y', strtotime($r['DT_ENTRADA'])),
                    'tipo_entrada_desc' => $tipo_desc,
                    'descricao_unidade' => $r['NOME_UNIDADE'],
                    'status' => $status
                ];
            }

            echo json_encode([
                'rows' => $result,
                'pagina' => $page - 1,
                'totalPaginas' => $totalPaginas,
                'totalRegistros' => $totalRegistros
            ]);
            exit();
    }
}

http_response_code(400);
echo "Ação inválida.";