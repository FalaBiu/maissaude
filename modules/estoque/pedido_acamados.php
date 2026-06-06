<?php
session_start();
require_once '../../config/db.php'; // Conexão com o banco de dados

date_default_timezone_set('America/Sao_Paulo');

// Variáveis da sessão
$cd_usuario = $_SESSION['cd_usuario'] ?? null;
$cd_unidade_sessao = $_SESSION['cd_unidade'] ?? null;

if (!$cd_usuario) {
    // Redirecionamento de sessão
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Sessão expirada ou usuário não logado.']);
    exit();
}

// Função para buscar produtos FILTRADOS (SN_PACIENTE = 'S')
function buscarProdutosAcamados($nome, $pdo) {
    $sql = "SELECT CD_PRODUTO, NOME, UNI_CON 
            FROM CAD_PRO 
            WHERE NOME LIKE ? AND SN_PACIENTE = 'S'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["%$nome%"]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Função para gerar o próximo código de solicitação
function gerarNovoCodigoSolicitacao($pdo) {
    $sql = "SELECT MAX(CD_SOLICITACAO) + 1 AS novo_codigo FROM SOL_ACAMADO";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_COLUMN) ?? 1;
}

// =======================================================
// Processamento de Requisições POST
// =======================================================

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acao'])) {
    $acao = $_POST['acao'];

    switch ($acao) {
        case 'salvar_solicitacao':
            try {
                $itens = json_decode($_POST['itens'] ?? '[]', true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new Exception("Erro ao decodificar os itens JSON.");
                }

                $cd_paciente = $_POST['cd_paciente'] ?? null;
                $cd_unidade = $_POST['cd_unidade'] ?? $cd_unidade_sessao; // Usa o da sessão se não vier no POST
                $observacoes = $_POST['observacoes'] ?? null;
                $dt_solicitacao = date('Y-m-d H:i:s');
                $status = 'SOLICITADO';
                $cd_usuario = $_POST['cd_usuario'] ?? $cd_usuario;

                if (empty($cd_paciente) || !is_numeric($cd_paciente) || $cd_paciente <= 0) {
                    throw new Exception("Código do paciente inválido.");
                }
                if (empty($itens)) {
                    throw new Exception("A solicitação deve conter ao menos um item.");
                }

                $pdo->beginTransaction();

                // Validação de existência do paciente
                $stmt_check_pac = $pdo->prepare("SELECT 1 FROM CAD_PAC WHERE CD_PACIENTE = ?");
                $stmt_check_pac->execute([$cd_paciente]);
                if ($stmt_check_pac->fetchColumn() === false) {
                    throw new Exception("Paciente com código $cd_paciente não encontrado.");
                }

                // 1. Inserir na tabela SOL_ACAMADO
                // Inserir o status SOLICITADO
                $sql_sol = "INSERT INTO SOL_ACAMADO (CD_PACIENTE, CD_UNIDADE, CD_USUARIO, DT_SOLICITACAO, OBSERVACOES, STATUS) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt_sol = $pdo->prepare($sql_sol);
                $stmt_sol->execute([$cd_paciente, $cd_unidade, $cd_usuario, $dt_solicitacao, $observacoes, $status]);
                $cd_solicitacao = $pdo->lastInsertId();

                // 2. Inserir os itens na tabela IT_SOL_ACAMADO
                $sql_item = "INSERT INTO IT_SOL_ACAMADO (CD_SOLICITACAO, CD_PRODUTO, UNI_CON, QT_SOLICITADA, QT_ATENDIDA, CD_USUARIO, DT_SOLICITACAO) 
                             VALUES (?, ?, ?, ?, 0, ?, ?)";
                $stmt_item = $pdo->prepare($sql_item);

                foreach ($itens as $item) {
                    // Validação de existência do produto para cada item
                    $cd_produto_item = $item['codigo'];
                    if (empty($cd_produto_item) || !is_numeric($cd_produto_item) || $cd_produto_item <= 0) {
                        throw new Exception("Item com código de produto inválido encontrado na lista.");
                    }
                    $stmt_check_prod = $pdo->prepare("SELECT 1 FROM CAD_PRO WHERE CD_PRODUTO = ?");
                    $stmt_check_prod->execute([$cd_produto_item]);
                    if ($stmt_check_prod->fetchColumn() === false) {
                        throw new Exception("Produto com código $cd_produto_item não encontrado.");
                    }
                    $stmt_item->execute([
                        $cd_solicitacao,
                        $item['codigo'],
                        $item['unidade'],
                        $item['quantidade'], // QT_SOLICITADA
                        $cd_usuario,
                        $dt_solicitacao
                    ]);
                }

                $pdo->commit();
                echo json_encode(['success' => true, 'cd_solicitacao' => $cd_solicitacao]);
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log(date('[Y-m-d H:i:s] ') . "Erro ao salvar solicitação: " . $e->getMessage() . PHP_EOL, 3, '../../logs/debug.log');
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Ação POST não reconhecida.']);
            break;
    }
    exit();
}

// =======================================================
// Processamento de Requisições GET
// =======================================================

if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];

    switch ($action) {
        case 'novo_codigo':
            echo gerarNovoCodigoSolicitacao($pdo);
            break;

        case 'buscar_produto': // Usado pelo modal/lookup de produto
            $nome = $_GET['nome_produto'] ?? '';
            $produtos = buscarProdutosAcamados($nome, $pdo);
            
            // Retorna HTML para preencher a tabela do modal (seguindo o padrão do seu front)
            $html = '';
            if ($produtos) {
                foreach ($produtos as $produto) {
                    $nomeProduto = htmlspecialchars($produto['NOME'], ENT_QUOTES, 'UTF-8');
                    $html .= "<tr>
                                <td>{$produto['CD_PRODUTO']}</td>
                                <td>{$produto['NOME']}</td>
                                <td>{$produto['UNI_CON']}</td>
                                                                <td class='text-center'><button type='button' class='btn btn-primary btn-sm btn-selecionar-modal btn-selecionar-produto' data-codigo='{$produto['CD_PRODUTO']}' data-nome='{$nomeProduto}' data-unidade='{$produto['UNI_CON']}'><span class='icone-selecao' aria-hidden='true'>&#10003;</span><span>Selecionar</span></button></td>
                              </tr>";
                }
            } else {
                $html = "<tr><td colspan='4'>Nenhum produto encontrado. Filtro aplicado: SN_PACIENTE = 'S'.</td></tr>";
            }
            echo $html;
            break;
            
        case 'buscar_produto_por_codigo': // Usado pelo blur/Enter no campo de código
             try {
                $cd_produto = $_GET['cd_produto'];
                // Inclui a checagem SN_PACIENTE = 'S' na busca por código também
                $sql = "SELECT CD_PRODUTO, NOME, UNI_CON FROM CAD_PRO WHERE CD_PRODUTO = ? AND SN_PACIENTE = 'S'";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$cd_produto]);
                $produto = $stmt->fetch(PDO::FETCH_ASSOC);

                header('Content-Type: application/json');
                if ($produto) {
                    echo json_encode($produto);
                } else {
                    echo json_encode(['error' => 'Produto não encontrado ou não permitido para pacientes.']);
                }
            } catch (Exception $e) {
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Erro ao buscar produto: ' . $e->getMessage()]);
            }
            break;

        case 'buscar_paciente': // Usado pelo modal de busca de paciente
            $nome_paciente = $_GET['nome_paciente'] ?? '';
            $html = '';
            try {
                $sql = "SELECT CD_PACIENTE, NOME, DT_NASCIMENTO, CPF, NOME_MAE FROM CAD_PAC WHERE NOME LIKE ? ORDER BY NOME LIMIT 15";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(["%$nome_paciente%"]);
                $pacientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if ($pacientes) {
                    foreach ($pacientes as $paciente) {
                        $nomePaciente = htmlspecialchars($paciente['NOME'], ENT_QUOTES, 'UTF-8');
                        $nomeMaePaciente = htmlspecialchars($paciente['NOME_MAE'] ?? '', ENT_QUOTES, 'UTF-8');
                        $dataNascimento = '';
                        if (!empty($paciente['DT_NASCIMENTO'])) {
                            $dataNascimento = htmlspecialchars(date('d/m/Y', strtotime($paciente['DT_NASCIMENTO'])), ENT_QUOTES, 'UTF-8');
                        }

                        $cpfFormatado = $paciente['CPF'] ?? '';
                        if (!empty($cpfFormatado) && strlen($cpfFormatado) == 11) {
                            $cpfFormatado = preg_replace("/(\d{3})(\d{3})(\d{3})(\d{2})/", "$1.$2.$3-$4", $cpfFormatado);
                        }
                        $cpfPaciente = htmlspecialchars($cpfFormatado, ENT_QUOTES, 'UTF-8');

                        $html .= "<tr>
                                    <td>{$paciente['CD_PACIENTE']}</td>
                                    <td>{$paciente['NOME']}</td>
                                    <td>{$cpfPaciente}</td>
                                    <td>{$dataNascimento}</td>
                                    <td>{$nomeMaePaciente}</td>
                                    <td><button type='button' class='btn btn-primary btn-sm selecionar-paciente' data-codigo='{$paciente['CD_PACIENTE']}' data-nome='{$nomePaciente}'>Selecionar</button></td>
                                  </tr>";
                    }
                } else {
                    $html = "<tr><td colspan='6'>Nenhum paciente encontrado.</td></tr>";
                }
            } catch (Exception $e) {
                $html = "<tr><td colspan='6'>Erro ao buscar pacientes: " . $e->getMessage() . "</td></tr>";
            }
            echo $html;
            break;

        case 'buscar_unidades_usuario':
            try {
                $sql = "SELECT u.CD_UNIDADE, u.DESCRICAO
                        FROM UNIDADE u
                        JOIN USUARIO_UNIDADE uu ON uu.CD_UNIDADE = u.CD_UNIDADE
                        WHERE uu.CD_USUARIO = ?
                        ORDER BY u.DESCRICAO";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$cd_usuario]);
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            } catch (Exception $e) {
                echo json_encode(['error' => 'Erro ao buscar unidades: ' . $e->getMessage()]);
            }
            break;

        case 'listar_solicitacoes': // Nova ação para o modal de busca
            try {
                $dataInicial = $_GET['data_inicial'] ?? '';
                $dataFinal = $_GET['data_final'] ?? '';
                $cdUnidade = $_GET['cd_unidade'] ?? '';

                if (empty($dataInicial) || empty($dataFinal)) {
                    throw new Exception("Informe data inicial e data final.");
                }

                $params = [$dataInicial, $dataFinal];
                $whereUnidade = '';
                if (!empty($cdUnidade) && is_numeric($cdUnidade)) {
                    $whereUnidade = " AND s.CD_UNIDADE = ?";
                    $params[] = (int)$cdUnidade;
                }

                $sql = "SELECT 
                            s.CD_SOLICITACAO AS codigo,
                            DATE_FORMAT(s.DT_SOLICITACAO, '%d/%m/%Y') AS data_solicitacao,
                            p.NOME AS nome_paciente,
                            s.STATUS as status
                        FROM SOL_ACAMADO s
                        JOIN CAD_PAC p ON s.CD_PACIENTE = p.CD_PACIENTE
                        WHERE DATE(s.DT_SOLICITACAO) BETWEEN ? AND ?
                        $whereUnidade
                        ORDER BY s.CD_SOLICITACAO DESC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);

                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));

            } catch (Exception $e) {
                echo json_encode(['error' => 'Erro ao buscar solicitações: ' . $e->getMessage()]);
            }
            break;

        case 'buscar_solicitacao': // Nova ação para carregar uma solicitação completa
            try {
                $cd_solicitacao = $_GET['cd_solicitacao'];

                // Buscar cabeçalho
                $sqlSol = "SELECT s.*, p.NOME as nome_paciente 
                           FROM SOL_ACAMADO s 
                           JOIN CAD_PAC p ON s.CD_PACIENTE = p.CD_PACIENTE
                           WHERE s.CD_SOLICITACAO = ?";
                $stmtSol = $pdo->prepare($sqlSol);
                $stmtSol->execute([$cd_solicitacao]);
                $solicitacao = $stmtSol->fetch(PDO::FETCH_ASSOC);

                if (!$solicitacao) {
                    throw new Exception("Solicitação não encontrada.");
                }

                // Buscar itens
                $sqlItens = "SELECT i.*, p.NOME as descricao_produto 
                             FROM IT_SOL_ACAMADO i
                             JOIN CAD_PRO p ON i.CD_PRODUTO = p.CD_PRODUTO
                             WHERE i.CD_SOLICITACAO = ?";
                $stmtItens = $pdo->prepare($sqlItens);
                $stmtItens->execute([$cd_solicitacao]);
                $itens = $stmtItens->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode([
                    'solicitacao' => $solicitacao,
                    'itens' => $itens
                ]);

            } catch (Exception $e) {
                echo json_encode(['error' => 'Erro ao carregar dados da solicitação: ' . $e->getMessage()]);
            }
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Ação GET não reconhecida.']);
            break;
    }
    exit();
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Método ou ação inválida.']);
exit();
?>