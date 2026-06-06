<?php
// Inclui o arquivo de conexão. Assume que $pdo está disponível.
require_once '../../config/db.php'; 

// -----------------------------------------------------------
// FUNÇÕES DE ACESSO AO BANCO
// -----------------------------------------------------------

// Função para inserir unidade
function inserirUnidade($descricao, $master, $sn_ubs, $sn_transferencia, $pdo) {
    $sql = "INSERT INTO UNIDADE (DESCRICAO, MASTER, SN_UBS, SN_TRANSFERENCIA) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$descricao, $master, $sn_ubs, $sn_transferencia]);
}

// Função para atualizar unidade (NOVOS CAMPOS INCLUÍDOS)
function atualizarUnidade($id, $descricao, $master, $sn_ubs, $sn_transferencia, $pdo) {
    $sql = "UPDATE UNIDADE SET DESCRICAO = ?, MASTER = ?, SN_UBS = ?, SN_TRANSFERENCIA = ? WHERE CD_UNIDADE = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$descricao, $master, $sn_ubs, $sn_transferencia, $id]);
}

// Função para buscar unidades (para o modal)
function buscarUnidades($descricao, $pdo) {
    // Novos campos incluídos na busca
    $sql = "SELECT CD_UNIDADE, DESCRICAO, MASTER, SN_UBS, SN_TRANSFERENCIA FROM UNIDADE WHERE DESCRICAO LIKE ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["%$descricao%"]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Função para carregar os dados da unidade
function carregarUnidade($id, $pdo) {
    // Novos campos incluídos
    $sql = "SELECT CD_UNIDADE, DESCRICAO, MASTER, SN_UBS, SN_TRANSFERENCIA FROM UNIDADE WHERE CD_UNIDADE = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// -----------------------------------------------------------
// POST: LÓGICA DE SALVAR / ATUALIZAR
// -----------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['cd_unidade'] ?? null;
    $descricao = trim($_POST['descricao']);
    $master = $_POST['master'];
    
    // NOVOS CAMPOS: Se o checkbox não for enviado, assume 'N'
    $sn_ubs = isset($_POST['sn_ubs']) ? 'S' : 'N';
    $sn_transferencia = isset($_POST['sn_transferencia']) ? 'S' : 'N';
    
    // Adiciona validação básica do POST
    if (empty($descricao) || empty($master)) {
         header('Location: view_cadastro_unidade.php?error=' . urlencode('Descrição e Master são obrigatórios.'));
         exit;
    }

    try {
        if (!empty($id)) {
            // Atualizar unidade existente
            if (atualizarUnidade($id, $descricao, $master, $sn_ubs, $sn_transferencia, $pdo)) {
                header('Location: view_cadastro_unidade.php?success=true');
                exit;
            } else {
                throw new Exception('Erro ao atualizar unidade.');
            }
        } else {
            // Inserir nova unidade
            if (inserirUnidade($descricao, $master, $sn_ubs, $sn_transferencia, $pdo)) {
                header('Location: view_cadastro_unidade.php?success=true');
                exit;
            } else {
                throw new Exception('Erro ao cadastrar unidade.');
            }
        }
    } catch (Exception $e) {
        header('Location: view_cadastro_unidade.php?error=' . urlencode($e->getMessage()));
    }
    exit;
}

// -----------------------------------------------------------
// GET: LÓGICA DE BUSCAS E LISTAGEM
// -----------------------------------------------------------
if (isset($_GET['action'])) {
    $action = $_GET['action'];

    try {
        switch ($action) {
            case 'listar_todas':
                $sql = "SELECT CD_UNIDADE, DESCRICAO, MASTER, SN_UBS, SN_TRANSFERENCIA FROM UNIDADE ORDER BY DESCRICAO ASC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute();
                $unidades = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                header('Content-Type: application/json');
                echo json_encode($unidades);
                break;

            case 'buscar':
                $descricao = $_GET['descricao'] ?? '';
                $unidades = buscarUnidades($descricao, $pdo);
                
                // Geração do HTML (Corrigido para incluir o Radio Button e os novos campos)
                $output = '';
                if ($unidades) {
                    foreach ($unidades as $unidade) {
                        $master_text = $unidade['MASTER'] === 'S' ? 'Sim' : 'Não';
                        $ubs_text = $unidade['SN_UBS'] === 'S' ? 'Sim' : 'Não';
                        $transf_text = $unidade['SN_TRANSFERENCIA'] === 'S' ? 'Sim' : 'Não';
                        
                        $output .= "<tr>";
                        $output .= "<td><input type='radio' name='unidadeSelecionada' value='{$unidade['CD_UNIDADE']}' data-descricao='{$unidade['DESCRICAO']}' data-master='{$unidade['MASTER']}' data-ubs='{$unidade['SN_UBS']}' data-transferencia='{$unidade['SN_TRANSFERENCIA']}'></td>";
                        $output .= "<td>{$unidade['CD_UNIDADE']}</td>";
                        $output .= "<td>{$unidade['DESCRICAO']}</td>";
                        $output .= "<td>{$master_text}</td>";
                        $output .= "<td>{$ubs_text}</td>";
                        $output .= "<td>{$transf_text}</td>";
                        $output .= "</tr>";
                    }
                } else {
                    // Colspan ajustado para 6 colunas
                    $output = "<tr><td colspan='6'>Nenhuma unidade encontrada</td></tr>"; 
                }
                echo $output;
                break;

            case 'carregar':
                $unidadeId = $_GET['id'] ?? null;
                $unidade = carregarUnidade($unidadeId, $pdo);
                
                header('Content-Type: application/json');
                if ($unidade) {
                    echo json_encode($unidade);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Unidade não encontrada.']);
                }
                break;
                
            default:
                http_response_code(400);
                echo json_encode(['error' => 'Ação inválida.']);
                break;
        }
    } catch (Exception $e) {
        error_log("Erro na ação GET: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Erro interno do servidor.']);
    }
    exit;
}
?>