<?php
session_start();
require_once '../../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['cd_usuario'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit();
}

$cd_usuario = $_SESSION['cd_usuario'];
$method = $_SERVER['REQUEST_METHOD'];

function produtoPossuiMovimentacao($pdo, $cd_produto) {
    $stmt_ent = $pdo->prepare("SELECT 1 FROM IT_ENT_PRO WHERE CD_PRODUTO = ? LIMIT 1");
    $stmt_ent->execute([$cd_produto]);
    if ($stmt_ent->fetch()) {
        return true;
    }

    $stmt_sai = $pdo->prepare("SELECT 1 FROM IT_SAI_PRO WHERE CD_PRODUTO = ? LIMIT 1");
    $stmt_sai->execute([$cd_produto]);
    if ($stmt_sai->fetch()) {
        return true;
    }

    $stmt_trans = $pdo->prepare("SELECT 1 FROM IT_TRANS_PRO WHERE CD_PRODUTO = ? LIMIT 1");
    $stmt_trans->execute([$cd_produto]);
    if ($stmt_trans->fetch()) {
        return true;
    }

    return false;
}

function verificarSaldoProdutoEmUnidades($pdo, $cd_produto) {
    $sql = "SELECT u.CD_UNIDADE, u.DESCRICAO, IFNULL(SUM(m.QUANTIDADE * CASE WHEN m.TP_MOVIMENTO = 'E' THEN 1 ELSE -1 END), 0) AS SALDO
            FROM UNIDADE u
            LEFT JOIN MOV_EST m ON m.CD_UNIDADE = u.CD_UNIDADE AND m.CD_PRODUTO = ?
            GROUP BY u.CD_UNIDADE, u.DESCRICAO
            HAVING SALDO > 0";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cd_produto]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function buscarProdutoDetalhado($pdo, $cd_produto) {
    $stmt = $pdo->prepare("SELECT P.*, E.DESCRICAO AS DS_ESPECIE, S.DESCRICAO AS DS_SUB_ESPECIE
                           FROM CAD_PRO P
                           LEFT JOIN ESPECIE E ON E.CD_ESPECIE = P.CD_ESPECIE
                           LEFT JOIN SUB_ESPECIE S ON S.CD_SUB_ESPECIE = P.CD_SUB_ESPECIE
                           WHERE P.CD_PRODUTO = ?");
    $stmt->execute([$cd_produto]);
    $produto = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$produto) {
        return null;
    }

    $has_movimento = produtoPossuiMovimentacao($pdo, $cd_produto);

    $stmt_prev = $pdo->prepare("SELECT 1 FROM CAD_PRO WHERE CD_PRODUTO < ? LIMIT 1");
    $stmt_prev->execute([$cd_produto]);

    $stmt_next = $pdo->prepare("SELECT 1 FROM CAD_PRO WHERE CD_PRODUTO > ? LIMIT 1");
    $stmt_next->execute([$cd_produto]);

    $produto['has_movimento'] = $has_movimento;
    $produto['has_prev'] = $stmt_prev->fetch() ? true : false;
    $produto['has_next'] = $stmt_next->fetch() ? true : false;

    return $produto;
}

if ($method === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];

    try {
        if ($action === 'novo_codigo') {
            $stmt = $pdo->query("SELECT MAX(CD_PRODUTO) + 1 as novo_codigo FROM CAD_PRO");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo $result['novo_codigo'] ?? 1;
            exit();
        }

        if ($action === 'buscar' && isset($_GET['cd_produto'])) {
            $produto = buscarProdutoDetalhado($pdo, $_GET['cd_produto']);
            if ($produto) {
                echo json_encode($produto);
            } else {
                echo json_encode(['error' => 'Produto não encontrado.']);
            }
            exit();
        }

        if ($action === 'buscar_primeiro') {
            $stmt = $pdo->query("SELECT CD_PRODUTO FROM CAD_PRO ORDER BY CD_PRODUTO ASC LIMIT 1");
            $first = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$first) {
                echo json_encode(['error' => 'Nenhum produto cadastrado.']);
                exit();
            }

            $produto = buscarProdutoDetalhado($pdo, $first['CD_PRODUTO']);
            echo json_encode($produto ?: ['error' => 'Produto não encontrado.']);
            exit();
        }

        if ($action === 'buscar_proximo' && isset($_GET['cd_produto_atual'])) {
            $stmt = $pdo->prepare("SELECT CD_PRODUTO FROM CAD_PRO WHERE CD_PRODUTO > ? ORDER BY CD_PRODUTO ASC LIMIT 1");
            $stmt->execute([$_GET['cd_produto_atual']]);
            $next = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$next) {
                echo json_encode(['error' => 'Este já é o último produto cadastrado.']);
                exit();
            }

            $produto = buscarProdutoDetalhado($pdo, $next['CD_PRODUTO']);
            echo json_encode($produto ?: ['error' => 'Produto não encontrado.']);
            exit();
        }

        if ($action === 'buscar_anterior' && isset($_GET['cd_produto_atual'])) {
            $stmt = $pdo->prepare("SELECT CD_PRODUTO FROM CAD_PRO WHERE CD_PRODUTO < ? ORDER BY CD_PRODUTO DESC LIMIT 1");
            $stmt->execute([$_GET['cd_produto_atual']]);
            $prev = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$prev) {
                echo json_encode(['error' => 'Este já é o primeiro produto cadastrado.']);
                exit();
            }

            $produto = buscarProdutoDetalhado($pdo, $prev['CD_PRODUTO']);
            echo json_encode($produto ?: ['error' => 'Produto não encontrado.']);
            exit();
        }

        if ($action === 'buscar_lista' && isset($_GET['nome'])) {
            $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME FROM CAD_PRO WHERE NOME LIKE ? LIMIT 20");
            $stmt->execute(['%' . $_GET['nome'] . '%']);
            $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($produtos);
            exit();
        }
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Erro no banco de dados: ' . $e->getMessage()]);
        exit();
    }
}

if ($method === 'POST' && isset($_POST['acao'])) {
    $acao = $_POST['acao'];

    try {
        if ($acao === 'salvar') {
            $cd_produto = $_POST['cd_produto'] ?? null;
            $nome = $_POST['nome'];
            $uni_con = $_POST['uni_con'];
            $custo = $_POST['custo'];
            $sn_paciente = $_POST['sn_paciente'];
            $sn_consumo = $_POST['sn_consumo'];
            $sn_lote_val = $_POST['sn_lote_val'];
            $sn_ubs = $_POST['sn_ubs'];
            $sn_ativo = $_POST['sn_ativo'] ?? 'S';
            $cd_especie = isset($_POST['cd_especie']) && $_POST['cd_especie'] !== '' ? $_POST['cd_especie'] : null;
            $cd_sub_especie = isset($_POST['cd_sub_especie']) && $_POST['cd_sub_especie'] !== '' ? $_POST['cd_sub_especie'] : null;
            $data = date('Y-m-d H:i:s');
            $ano = date('Y');
            $mes = date('m');

            // Se cd_produto não for vazio, é uma atualização
            if (!empty($cd_produto)) {
                $stmtAtual = $pdo->prepare("SELECT COALESCE(SN_LOTE_VAL, 'N') AS SN_LOTE_VAL, COALESCE(SN_ATIVO, 'S') AS SN_ATIVO FROM CAD_PRO WHERE CD_PRODUTO = ?");
                $stmtAtual->execute([$cd_produto]);
                $produtoAtual = $stmtAtual->fetch(PDO::FETCH_ASSOC);

                if (!$produtoAtual) {
                    echo json_encode(['success' => false, 'message' => 'Produto não encontrado para atualização.']);
                    exit();
                }

                $sn_lote_atual = strtoupper(trim((string)($produtoAtual['SN_LOTE_VAL'] ?? 'N')));
                $sn_lote_novo = strtoupper(trim((string)$sn_lote_val));

                if ($sn_lote_novo !== $sn_lote_atual && produtoPossuiMovimentacao($pdo, $cd_produto)) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'O Campo Lote e Validade não pode ser alterado pois esse produto já possui movimentação.'
                    ]);
                    exit();
                }

                $sn_ativo_atual = strtoupper(trim((string)($produtoAtual['SN_ATIVO'] ?? 'S')));
                $sn_ativo_novo = strtoupper(trim((string)$sn_ativo));

                if ($sn_ativo_novo === 'N' && $sn_ativo_atual === 'S') {
                    $unidadesComSaldo = verificarSaldoProdutoEmUnidades($pdo, $cd_produto);
                    if (!empty($unidadesComSaldo)) {
                        $msg = 'O produto não pode ser inativado pois existe saldo nas seguintes unidades: ';
                        $unidades_txt = implode(', ', array_map(function($u) {
                            return $u['DESCRICAO'] . ' (CD: ' . $u['CD_UNIDADE'] . ')';
                        }, $unidadesComSaldo));
                        echo json_encode([
                            'success' => false,
                            'message' => $msg . $unidades_txt
                        ]);
                        exit();
                    }
                }

                $stmt = $pdo->prepare(
                    "UPDATE CAD_PRO SET NOME = ?, UNI_CON = ?, CUSTO = ?, SN_PACIENTE = ?, SN_CONSUMO = ?, SN_LOTE_VAL = ?, SN_UBS = ?, CD_ESPECIE = ?, CD_SUB_ESPECIE = ?, SN_ATIVO = ? WHERE CD_PRODUTO = ?"
                );
                $stmt->execute([$nome, $uni_con, $custo, $sn_paciente, $sn_consumo, $sn_lote_val, $sn_ubs, $cd_especie, $cd_sub_especie, $sn_ativo, $cd_produto]);
                echo json_encode(['success' => true, 'message' => 'Cadastro atualizado com sucesso!', 'cd_produto' => $cd_produto]);
            } 
            // Senão, é uma inserção
            else {
                // Pega o próximo código se não foi passado
                $stmt = $pdo->query("SELECT MAX(CD_PRODUTO) + 1 as novo_codigo FROM CAD_PRO");
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $novo_codigo = $result['novo_codigo'] ?? 1;

                $stmt = $pdo->prepare(
                    "INSERT INTO CAD_PRO (CD_PRODUTO, NOME, UNI_CON, CUSTO, DATA, ANO, MES, SN_PACIENTE, SN_CONSUMO, SN_LOTE_VAL, SN_UBS, CD_ESPECIE, CD_SUB_ESPECIE, SN_ATIVO) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([$novo_codigo, $nome, $uni_con, $custo, $data, $ano, $mes, $sn_paciente, $sn_consumo, $sn_lote_val, $sn_ubs, $cd_especie, $cd_sub_especie, $sn_ativo]);
                echo json_encode(['success' => true, 'message' => 'Cadastro salvo com sucesso!', 'cd_produto' => $novo_codigo]);
            }
            exit();
        }

        if ($acao === 'excluir') {
            $cd_produto = $_POST['cd_produto'];
            if (empty($cd_produto)) {
                echo json_encode(['success' => false, 'message' => 'Código do produto não fornecido.']);
                exit();
            }

            // VERIFICAÇÃO DE INTEGRIDADE REFERENCIAL
            // Verifica se o produto está em uso em tabelas de movimentação
            if (produtoPossuiMovimentacao($pdo, $cd_produto)) {
                echo json_encode(['success' => false, 'message' => 'Não é possível excluir. O produto já possui movimentações de entrada, saída ou transferência.']);
                exit();
            }

            $stmt = $pdo->prepare("DELETE FROM CAD_PRO WHERE CD_PRODUTO = ?");
            if ($stmt->execute([$cd_produto])) {
                if ($stmt->rowCount() > 0) {
                    echo json_encode(['success' => true, 'message' => 'Produto excluído com sucesso.']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Nenhum produto encontrado com o código fornecido.']);
                }
            } else {
                 echo json_encode(['success' => false, 'message' => 'Erro ao excluir o produto.']);
            }
            exit();
        }
    } catch (PDOException $e) {
        // Trata erros de violação de chave estrangeira, etc.
        if ($e->getCode() == '23000') {
             echo json_encode(['success' => false, 'message' => 'Não é possível excluir. O produto está em uso em outras partes do sistema.']);
        } else {
             echo json_encode(['success' => false, 'message' => 'Erro no banco de dados: ' . $e->getMessage()]);
        }
        exit();
    }
}

echo json_encode(['success' => false, 'message' => 'Ação inválida.']);
?>