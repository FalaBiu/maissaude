<?php
session_start();
require_once '../../config/db.php'; 

date_default_timezone_set('America/Sao_Paulo');

if (ob_get_length()) ob_clean();

if (!isset($_SESSION['cd_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Sessão expirada']);
    exit();
}

$cd_unidade_logada = $_SESSION['cd_unidade'];
$action = $_GET['action'] ?? '';
$acao = $_POST['acao'] ?? '';

function validarSaldoItemSaida($pdo, $cd_produto, $cd_lote, $quantidade, $cd_unidade) {
    $stmtCheck = $pdo->prepare("SELECT SN_LOTE_VAL FROM CAD_PRO WHERE CD_PRODUTO = ?");
    $stmtCheck->execute([$cd_produto]);
    $info = $stmtCheck->fetch(PDO::FETCH_ASSOC);
    $sn = $info['SN_LOTE_VAL'] ?? 'N';

    if ($sn === 'S' && empty($cd_lote)) {
        throw new Exception("Produto {$cd_produto} exige lote. Selecione um lote.");
    }

    if ($sn === 'S') {
        $stmtSaldo = $pdo->prepare("SELECT fn_calcular_saldo_atual(?, ?, ?) AS SALDO");
        $stmtSaldo->execute([$cd_produto, $cd_unidade, $cd_lote]);
    } else {
        $stmtSaldo = $pdo->prepare("SELECT fn_calcular_saldo_atual(?, ?, NULL) AS SALDO");
        $stmtSaldo->execute([$cd_produto, $cd_unidade]);
    }

    $saldo = (float)($stmtSaldo->fetch(PDO::FETCH_ASSOC)['SALDO'] ?? 0);
    if ($saldo < (float)$quantidade) {
        throw new Exception("Saldo insuficiente para produto {$cd_produto}. Saldo atual: {$saldo}");
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    switch ($action) {
        case 'listar_unidades':
            header('Content-Type: application/json');
            try {
                $cd_usuario = $_SESSION['cd_usuario'];
                $stmt = $pdo->prepare("SELECT DISTINCT u.CD_UNIDADE, u.DESCRICAO 
                    FROM UNIDADE u
                    JOIN USUARIO_UNIDADE uu ON u.CD_UNIDADE = uu.CD_UNIDADE
                    WHERE uu.CD_USUARIO = ?
                    ORDER BY u.DESCRICAO");
                $stmt->execute([$cd_usuario]);
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            } catch (Exception $e) {
                echo json_encode(['error' => $e->getMessage()]);
            }
            break;

        case 'buscar_departamento':
            header('Content-Type: application/json');
            $nome = $_GET['nome'] ?? '';
            $pagina = intval($_GET['pagina'] ?? 0);
            $linhasPorPagina = 10;
            $offset = $pagina * $linhasPorPagina;
            
            try {
                // Contar total de registros
                $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM CEN_CUSTO WHERE DESCRICAO LIKE ? AND ATIVO_SN = 'S'");
                $stmtCount->execute(["%$nome%"]);
                $total = $stmtCount->fetchColumn();
                
                // Buscar registros da página
                $stmt = $pdo->prepare("SELECT CD_CEN_CUSTO, DESCRICAO FROM CEN_CUSTO WHERE DESCRICAO LIKE :nome AND ATIVO_SN = 'S' ORDER BY DESCRICAO ASC LIMIT :limite OFFSET :offset");
                $stmt->bindValue(':nome', "%$nome%");
                $stmt->bindValue(':limite', $linhasPorPagina, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmt->execute();
                $departamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $html = '';
                if ($departamentos) {
                    foreach ($departamentos as $d) {
                        $html .= "<tr>
                            <td>{$d['CD_CEN_CUSTO']}</td>
                            <td>{$d['DESCRICAO']}</td>
                            <td><button type='button' class='btn btn-primary btn-sm btn-selecionar-modal selecionar-departamento' data-codigo='{$d['CD_CEN_CUSTO']}' data-nome='{$d['DESCRICAO']}'><span class='icone-selecao' aria-hidden='true'>&#10003;</span><span>Selecionar</span></button></td>
                        </tr>";
                    }
                } else {
                    $html = "<tr><td colspan='3'>Nenhum departamento encontrado.</td></tr>";
                }
                
                $temProxima = ($offset + $linhasPorPagina) < $total;
                
                echo json_encode([
                    'html' => $html,
                    'pagina' => $pagina,
                    'temProxima' => $temProxima,
                    'total' => $total
                ]);
            } catch (Exception $e) {
                echo json_encode([
                    'html' => "<tr><td colspan='3'>Erro ao buscar departamentos: " . $e->getMessage() . "</td></tr>",
                    'pagina' => $pagina,
                    'temProxima' => false,
                    'total' => 0
                ]);
            }
            break;

        case 'novo_codigo':
            header('Content-Type: application/json');
            $stmt = $pdo->query("SELECT MAX(CD_SAI_PRO) + 1 FROM SAI_PRO");
            echo json_encode(['codigo' => $stmt->fetchColumn() ?: 1]);
            break;

        case 'buscar_paciente':
            $tipo = strtolower(trim($_GET['tipo'] ?? 'nome'));
            $termo = trim($_GET['termo'] ?? ($_GET['nome'] ?? ''));
            $pagina = max(0, intval($_GET['pagina'] ?? 0));
            $limite = 10;
            $offset = $pagina * $limite;

            $sql = "SELECT CD_PACIENTE, NOME, CPF, CD_SUS, DT_NASCIMENTO, NOME_MAE FROM CAD_PAC WHERE NOME LIKE :valor_busca ORDER BY NOME LIMIT :limite OFFSET :offset";
            $sqlCount = "SELECT COUNT(*) FROM CAD_PAC WHERE NOME LIKE :valor_busca";
            $valorBusca = "%{$termo}%";

            if ($tipo === 'cpf') {
                $cpf = preg_replace('/\D+/', '', $termo);
                $sql = "SELECT CD_PACIENTE, NOME, CPF, CD_SUS, DT_NASCIMENTO, NOME_MAE FROM CAD_PAC WHERE CPF LIKE :valor_busca ORDER BY NOME LIMIT :limite OFFSET :offset";
                $sqlCount = "SELECT COUNT(*) FROM CAD_PAC WHERE CPF LIKE :valor_busca";
                $valorBusca = "%{$cpf}%";
            } elseif ($tipo === 'sus') {
                $sus = preg_replace('/\D+/', '', $termo);
                $sql = "SELECT CD_PACIENTE, NOME, CPF, CD_SUS, DT_NASCIMENTO, NOME_MAE FROM CAD_PAC WHERE CD_SUS LIKE :valor_busca ORDER BY NOME LIMIT :limite OFFSET :offset";
                $sqlCount = "SELECT COUNT(*) FROM CAD_PAC WHERE CD_SUS LIKE :valor_busca";
                $valorBusca = "%{$sus}%";
            } elseif ($tipo === 'data_nascimento') {
                $dt_nascimento = null;

                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $termo)) {
                    $dt_nascimento = $termo;
                } elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $termo)) {
                    $partes = explode('/', $termo);
                    $dt_nascimento = "{$partes[2]}-{$partes[1]}-{$partes[0]}";
                }

                if ($dt_nascimento === null) {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'html' => "<tr><td colspan='7'>Informe uma data válida no formato dd/mm/aaaa.</td></tr>",
                        'pagina' => 0,
                        'totalPaginas' => 0,
                        'totalRegistros' => 0
                    ]);
                    break;
                }

                $sql = "SELECT CD_PACIENTE, NOME, CPF, CD_SUS, DT_NASCIMENTO, NOME_MAE FROM CAD_PAC WHERE DT_NASCIMENTO = :valor_busca ORDER BY NOME LIMIT :limite OFFSET :offset";
                $sqlCount = "SELECT COUNT(*) FROM CAD_PAC WHERE DT_NASCIMENTO = :valor_busca";
                $valorBusca = $dt_nascimento;
            }

            $stmtCount = $pdo->prepare($sqlCount);
            $stmtCount->bindValue(':valor_busca', $valorBusca);
            $stmtCount->execute();
            $totalRegistros = (int)$stmtCount->fetchColumn();
            $totalPaginas = (int)ceil($totalRegistros / $limite);

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':valor_busca', $valorBusca);
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $pacientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

            header('Content-Type: application/json');
            $html = '';

            if (!$pacientes) {
                $html = "<tr><td colspan='7'>Nenhum paciente encontrado.</td></tr>";
                echo json_encode([
                    'html' => $html,
                    'pagina' => $pagina,
                    'totalPaginas' => $totalPaginas,
                    'totalRegistros' => $totalRegistros
                ]);
                break;
            }

            foreach ($pacientes as $pac) {
                $nome = htmlspecialchars($pac['NOME'] ?? '', ENT_QUOTES, 'UTF-8');
                $nome_mae = htmlspecialchars($pac['NOME_MAE'] ?? '', ENT_QUOTES, 'UTF-8');
                $cd_sus = htmlspecialchars($pac['CD_SUS'] ?? '', ENT_QUOTES, 'UTF-8');
                $cpf_limpo = preg_replace('/\D+/', '', $pac['CPF'] ?? '');
                $cpf = strlen($cpf_limpo) === 11
                    ? preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $cpf_limpo)
                    : htmlspecialchars($pac['CPF'] ?? '', ENT_QUOTES, 'UTF-8');
                $dt_nasc = $pac['DT_NASCIMENTO'] ? date('d/m/Y', strtotime($pac['DT_NASCIMENTO'])) : '';
                $cd_paciente = htmlspecialchars($pac['CD_PACIENTE'] ?? '', ENT_QUOTES, 'UTF-8');

                $html .= "<tr>
                        <td>{$cd_paciente}</td>
                        <td>{$nome}</td>
                        <td>{$cpf}</td>
                        <td>{$cd_sus}</td>
                        <td>{$dt_nasc}</td>
                        <td>{$nome_mae}</td>
                        <td><button type='button' class='btn btn-primary btn-sm btn-selecionar-modal selecionar-paciente' data-codigo='{$cd_paciente}' data-nome='{$nome}' data-cpf='{$cpf}' data-cdsus='{$cd_sus}' data-dtnasc='{$dt_nasc}' data-nomemae='{$nome_mae}'><span class='icone-selecao' aria-hidden='true'>&#10003;</span><span>Selecionar</span></button></td>
                    </tr>";
            }

            echo json_encode([
                'html' => $html,
                'pagina' => $pagina,
                'totalPaginas' => $totalPaginas,
                'totalRegistros' => $totalRegistros
            ]);
            break;

        case 'buscar_paciente_por_codigo':
            header('Content-Type: application/json');
            try {
                $cd_paciente = trim($_GET['cd_paciente'] ?? '');

                if ($cd_paciente === '' || !ctype_digit($cd_paciente)) {
                    echo json_encode(['success' => false, 'error' => 'Código de paciente inválido']);
                    break;
                }

                $stmt = $pdo->prepare("SELECT CD_PACIENTE, NOME FROM CAD_PAC WHERE CD_PACIENTE = ? LIMIT 1");
                $stmt->execute([$cd_paciente]);
                $paciente = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($paciente) {
                    echo json_encode(['success' => true, 'paciente' => $paciente]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Paciente não encontrado']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => 'Erro ao buscar paciente']);
            }
            break;

        case 'buscar_produto':
            $nome = $_GET['nome'] ?? '';
            $tp_saida = $_GET['tp_saida'] ?? '';
            // Se for Consumo Interno, filtra SN_CONSUMO = 'S'
            if ($tp_saida === 'C') {
                $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME, UNI_CON, SN_LOTE_VAL FROM CAD_PRO WHERE NOME LIKE ? AND SN_CONSUMO = 'S' LIMIT 15");
                $stmt->execute(["%$nome%"]);
            } else {
                $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME, UNI_CON, SN_LOTE_VAL FROM CAD_PRO WHERE NOME LIKE ? LIMIT 15");
                $stmt->execute(["%$nome%"]);
            }
            $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            header('Content-Type: text/html');
            foreach ($produtos as $p) {
                    $sn = isset($p['SN_LOTE_VAL']) ? $p['SN_LOTE_VAL'] : 'N';
                    $nome_esc = htmlspecialchars($p['NOME'], ENT_QUOTES);
                    echo "<tr>
                        <td>{$p['CD_PRODUTO']}</td>
                        <td>{$p['NOME']}</td>
                        <td>{$p['UNI_CON']}</td>
                        <td><button type='button' class='btn btn-primary btn-sm btn-selecionar-modal selecionar-produto'
                            data-codigo='{$p['CD_PRODUTO']}'
                            data-nome='{$nome_esc}'
                            data-unidade='{$p['UNI_CON']}'
                            data-sn-lote='{$sn}'><span class='icone-selecao' aria-hidden='true'>&#10003;</span><span>Selecionar</span></button></td>
                        </tr>";
            }
            break;

        case 'buscar_produto_por_codigo':
            header('Content-Type: application/json');
            $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME, UNI_CON, SN_LOTE_VAL, SN_CONSUMO FROM CAD_PRO WHERE CD_PRODUTO = ?");
            $stmt->execute([$_GET['cd_produto']]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($res) {
                if (!isset($res['SN_LOTE_VAL'])) $res['SN_LOTE_VAL'] = 'N';
                if (!isset($res['SN_CONSUMO'])) $res['SN_CONSUMO'] = 'N';
                echo json_encode($res);
            } else {
                echo json_encode(['error' => 'Não encontrado']);
            }
            break;

        case 'buscar_lotes_produto':
            header('Content-Type: application/json');
            $sql = "SELECT l.CD_LOTE, l.IDENTIFICADOR_LOTE, DATE_FORMAT(l.DT_VALIDADE, '%d/%m/%Y') as VALIDADE,
                           fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) as SALDO
                    FROM CAD_LOTE l
                    WHERE l.CD_PRODUTO = ?
                    HAVING SALDO > 0
                    ORDER BY l.DT_VALIDADE ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cd_unidade_logada, $_GET['cd_produto']]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;
        case 'saldo_total_produto':
            header('Content-Type: application/json');
            $cd_p = $_GET['cd_produto'] ?? null;
            $sql = "SELECT IFNULL(SUM(m.QUANTIDADE * CASE WHEN m.TP_MOVIMENTO = 'E' THEN 1 ELSE -1 END),0) AS SALDO
                FROM MOV_EST m
                WHERE m.CD_PRODUTO = ? AND m.CD_UNIDADE = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cd_p, $cd_unidade_logada]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['SALDO' => $res['SALDO'] ?? 0]);
            break;

        case 'validar_paciente_30_dias':
            header('Content-Type: application/json');
            try {
                $cd_paciente = $_GET['cd_paciente'] ?? null;
                $dt_saida_input = $_GET['dt_saida'] ?? date('d/m/Y');
                $cd_sai_pro_atual = $_GET['cd_sai_pro'] ?? null;
                $itens_json = $_GET['itens'] ?? '[]';

                $itens = json_decode($itens_json, true);
                if (!is_array($itens)) {
                    $itens = [];
                }

                $codigos = [];
                foreach ($itens as $item) {
                    $codigo = $item['codigo'] ?? null;
                    if ($codigo !== null && $codigo !== '') {
                        $codigos[] = (int)$codigo;
                    }
                }
                $codigos = array_values(array_unique($codigos));

                if (empty($cd_paciente) || empty($codigos)) {
                    echo json_encode(['success' => true, 'possui_retirada_30_dias' => false, 'retiradas' => []]);
                    break;
                }

                $dt_saida_ref = DateTime::createFromFormat('d/m/Y', $dt_saida_input);
                $dt_saida_ref = $dt_saida_ref ? $dt_saida_ref->format('Y-m-d') : date('Y-m-d');

                $retiradas = buscarRetiradasPacienteUltimos30Dias(
                    $pdo,
                    $cd_paciente,
                    $codigos,
                    $dt_saida_ref,
                    ($cd_sai_pro_atual !== null && $cd_sai_pro_atual !== '') ? (int)$cd_sai_pro_atual : null
                );

                echo json_encode([
                    'success' => true,
                    'possui_retirada_30_dias' => !empty($retiradas),
                    'retiradas' => $retiradas
                ]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'listar_saidas_por_periodo':
            header('Content-Type: application/json');
            try {
                $usarFiltroData = ($_GET['usar_filtro_data'] ?? 'S') === 'S';
                $usarFiltroTipo = ($_GET['usar_filtro_tipo'] ?? 'N') === 'S';
                $usarFiltroDestino = ($_GET['usar_filtro_destino'] ?? 'N') === 'S';
                $usarFiltroStatus = ($_GET['usar_filtro_status'] ?? 'N') === 'S';
                $pagina = max(0, intval($_GET['pagina'] ?? 0));
                $limite = 10;
                $offset = $pagina * $limite;

                $dataInicio = $_GET['data_inicio'] ?? date('Y-m-d', strtotime('-30 days'));
                $dataFim = $_GET['data_fim'] ?? date('Y-m-d');
                $tipoSaida = strtoupper(trim($_GET['tipo_saida'] ?? ''));
                $destino = trim($_GET['destino'] ?? '');
                $statusSaida = strtoupper(trim($_GET['status_saida'] ?? ''));
                $mostrarPacienteAcamado = $usarFiltroTipo && $tipoSaida === 'A';

            $selectBase = "SELECT s.CD_SAI_PRO, s.TP_SAIDA, s.DT_SAIDA, s.CD_PACIENTE, s.CD_UNIDADE, s.CD_CEN_CUSTO,
                           CASE
                               WHEN IFNULL(s.ACAMADO, 'N') = 'S' THEN COALESCE(u_origem.DESCRICAO, 'N/A')
                               ELSE COALESCE(p.NOME, c.DESCRICAO, 'N/A')
                           END as DESTINO,
                           COALESCE(p.NOME, 'N/A') as NM_PACIENTE,
                           CASE 
                               WHEN IFNULL(s.CANCELADO, 'N') = 'S' THEN 'CANCELADO'
                               WHEN IFNULL(st.SN_CONSOLIDADO, 'N') = 'S' THEN 'CONSOLIDADO'
                               WHEN IFNULL(st.SN_SALVO, 'N') = 'S' THEN 'SALVO'
                               ELSE 'PENDENTE'
                           END AS STATUS_SAIDA,
                           CASE WHEN IFNULL(s.ACAMADO, 'N') = 'S' THEN 'Acamados'
                                WHEN s.TP_SAIDA = 'P' THEN 'Paciente' 
                                WHEN s.TP_SAIDA = 'C' THEN 'Consumo'
                                WHEN s.TP_SAIDA = 'D' THEN 'Departamento'
                                WHEN s.TP_SAIDA = 'Q' THEN 'Perda por Quebra'
                                WHEN s.TP_SAIDA = 'V' THEN 'Perda por Validade'
                                ELSE s.TP_SAIDA END as TP_DESC";

            $fromBase = " FROM SAI_PRO s
                    LEFT JOIN CAD_PAC p ON s.CD_PACIENTE = p.CD_PACIENTE
                    LEFT JOIN CEN_CUSTO c ON s.CD_CEN_CUSTO = c.CD_CEN_CUSTO
                    LEFT JOIN SOL_ACAMADO sa ON sa.CD_SOLICITACAO = s.CD_SOLICITACAO
                    LEFT JOIN UNIDADE u_origem ON u_origem.CD_UNIDADE = sa.CD_UNIDADE
                    LEFT JOIN (
                        SELECT CD_SAI_PRO,
                               CASE WHEN SUM(CASE WHEN CANCELADO = 'N' AND SN_SALVO = 'S' THEN 1 ELSE 0 END) > 0 THEN 'S' ELSE 'N' END AS SN_SALVO,
                               CASE WHEN SUM(CASE WHEN CANCELADO = 'N' AND SN_CONSOLIDADO = 'S' THEN 1 ELSE 0 END) > 0 THEN 'S' ELSE 'N' END AS SN_CONSOLIDADO
                        FROM IT_SAI_PRO
                        GROUP BY CD_SAI_PRO
                    ) st ON st.CD_SAI_PRO = s.CD_SAI_PRO
                    WHERE s.CD_UNIDADE = ?";

            $where = '';

                $params = [$cd_unidade_logada];

                if ($usarFiltroData) {
                    $where .= " AND DATE(s.DT_SAIDA) BETWEEN ? AND ?";
                    $params[] = $dataInicio;
                    $params[] = $dataFim;
                }

                if ($usarFiltroTipo && $tipoSaida !== '') {
                    if ($tipoSaida === 'A') {
                        $where .= " AND IFNULL(s.ACAMADO, 'N') = 'S'";
                    } else {
                        $where .= " AND s.TP_SAIDA = ? AND IFNULL(s.ACAMADO, 'N') <> 'S'";
                        $params[] = $tipoSaida;
                    }
                }

                if ($usarFiltroDestino && $destino !== '') {
                    $where .= " AND (CASE WHEN IFNULL(s.ACAMADO, 'N') = 'S' THEN COALESCE(u_origem.DESCRICAO, '') ELSE COALESCE(p.NOME, c.DESCRICAO, '') END) LIKE ?";
                    $params[] = "%{$destino}%";
                }

                if ($usarFiltroStatus && $statusSaida !== '') {
                    if ($statusSaida === 'CANCELADO') {
                        $where .= " AND IFNULL(s.CANCELADO, 'N') = 'S'";
                    } elseif ($statusSaida === 'CONSOLIDADO') {
                        $where .= " AND IFNULL(s.CANCELADO, 'N') = 'N' AND IFNULL(st.SN_CONSOLIDADO, 'N') = 'S'";
                    } elseif ($statusSaida === 'SALVO') {
                        $where .= " AND IFNULL(s.CANCELADO, 'N') = 'N' AND IFNULL(st.SN_CONSOLIDADO, 'N') = 'N' AND IFNULL(st.SN_SALVO, 'N') = 'S'";
                    } elseif ($statusSaida === 'PENDENTE') {
                        $where .= " AND IFNULL(s.CANCELADO, 'N') = 'N' AND IFNULL(st.SN_CONSOLIDADO, 'N') = 'N' AND IFNULL(st.SN_SALVO, 'N') = 'N'";
                    }
                }

                $sqlCount = "SELECT COUNT(*)" . $fromBase . $where;

                $stmtCount = $pdo->prepare($sqlCount);
                $stmtCount->execute($params);
                $totalRegistros = (int)$stmtCount->fetchColumn();
                $totalPaginas = (int)ceil($totalRegistros / $limite);

                $sqlBusca = $selectBase . $fromBase . $where . " ORDER BY s.DT_SAIDA DESC LIMIT ? OFFSET ?";

                $stmt = $pdo->prepare($sqlBusca);
                $idx = 1;
                foreach ($params as $valor) {
                    $stmt->bindValue($idx, $valor);
                    $idx++;
                }
                $stmt->bindValue($idx, (int)$limite, PDO::PARAM_INT);
                $idx++;
                $stmt->bindValue($idx, (int)$offset, PDO::PARAM_INT);
                $stmt->execute();
                $saidas = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $html = '';
                foreach ($saidas as $saida) {
                    $dataf = date('d/m/Y', strtotime($saida['DT_SAIDA']));
                    $status = $saida['STATUS_SAIDA'] ?? 'PENDENTE';
                    $nmPaciente = htmlspecialchars($saida['NM_PACIENTE'] ?? 'N/A', ENT_QUOTES, 'UTF-8');
                    $statusHtml = "<span class='font-weight-bold text-muted'>{$status}</span>";
                    if ($status === 'SALVO') {
                        $statusHtml = "<span class='font-weight-bold text-success'>SALVO</span>";
                    } elseif ($status === 'CONSOLIDADO') {
                        $statusHtml = "<span class='font-weight-bold text-primary'>CONSOLIDADO</span>";
                    }

                    $colunaPacienteHtml = '';
                    if ($mostrarPacienteAcamado) {
                        $colunaPacienteHtml = "<td>{$nmPaciente}</td>";
                    }

                    $html .= "<tr>
                            <td>{$saida['CD_SAI_PRO']}</td>
                            <td>{$saida['TP_DESC']}</td>
                            {$colunaPacienteHtml}
                            <td>{$saida['DESTINO']}</td>
                            <td>{$dataf}</td>
                            <td>{$statusHtml}</td>
                            <td class='text-center'><button type='button' class='btn btn-primary btn-sm btn-selecionar-modal btn-selecionar-saida' data-codigo='{$saida['CD_SAI_PRO']}'><span class='icone-selecao' aria-hidden='true'>&#10003;</span><span>Selecionar</span></button></td>
                          </tr>";
                }

                if ($html === '') {
                    $colspan = $mostrarPacienteAcamado ? 7 : 6;
                    $html = "<tr><td colspan='{$colspan}'>Nenhuma saída encontrada.</td></tr>";
                }

                echo json_encode([
                    'html' => $html,
                    'pagina' => $pagina,
                    'totalPaginas' => $totalPaginas,
                    'totalRegistros' => $totalRegistros,
                    'mostrarPacienteAcamado' => $mostrarPacienteAcamado
                ]);
            } catch (Exception $e) {
                $colspanErro = (isset($mostrarPacienteAcamado) && $mostrarPacienteAcamado) ? 7 : 6;
                echo json_encode([
                    'html' => "<tr><td colspan='{$colspanErro}'>Erro ao buscar saídas: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</td></tr>",
                    'pagina' => 0,
                    'totalPaginas' => 0,
                    'totalRegistros' => 0,
                    'mostrarPacienteAcamado' => false
                ]);
            }
            break;

        case 'buscar_saida_por_codigo':
            header('Content-Type: application/json');
            $cd_sai = $_GET['cd_sai_pro'] ?? null;
            if(!$cd_sai) { echo json_encode(['error' => 'Código inválido']); break; }
            
                 // Busca cabeçalho da saída
                 $sql = "SELECT s.CD_SAI_PRO, s.TP_SAIDA, s.DT_SAIDA, s.CD_PACIENTE, s.CD_UNIDADE, s.CD_CEN_CUSTO, s.OBSERVACAO, s.CANCELADO,
                           p.NOME as NOME_PACIENTE, c.DESCRICAO as NOME_DEPARTAMENTO
                    FROM SAI_PRO s
                    LEFT JOIN CAD_PAC p ON s.CD_PACIENTE = p.CD_PACIENTE
                    LEFT JOIN CEN_CUSTO c ON s.CD_CEN_CUSTO = c.CD_CEN_CUSTO
                    WHERE s.CD_SAI_PRO = ? AND s.CD_UNIDADE = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cd_sai, $cd_unidade_logada]);
            $saida = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if(!$saida) { echo json_encode(['error' => 'Saída não encontrada']); break; }
            
            $stmtStatus = $pdo->prepare("SELECT
                CASE WHEN SUM(CASE WHEN CANCELADO = 'N' AND SN_SALVO = 'S' THEN 1 ELSE 0 END) > 0 THEN 'S' ELSE 'N' END AS SN_SALVO,
                CASE WHEN SUM(CASE WHEN CANCELADO = 'N' AND SN_CONSOLIDADO = 'S' THEN 1 ELSE 0 END) > 0 THEN 'S' ELSE 'N' END AS SN_CONSOLIDADO
                FROM IT_SAI_PRO
                WHERE CD_SAI_PRO = ?");
            $stmtStatus->execute([$cd_sai]);
            $status = $stmtStatus->fetch(PDO::FETCH_ASSOC) ?: ['SN_SALVO' => 'N', 'SN_CONSOLIDADO' => 'N'];
            $saida['SN_SALVO'] = $status['SN_SALVO'] ?? 'N';
            $saida['SN_CONSOLIDADO'] = $status['SN_CONSOLIDADO'] ?? 'N';
            $saida['CANCELADO'] = $saida['CANCELADO'] ?? 'N';

            // Busca itens da saída
            $sqlItens = "SELECT i.CD_PRODUTO, i.CD_LOTE, i.UNI_CON, i.QUANTIDADE, p.NOME, l.IDENTIFICADOR_LOTE
                         FROM IT_SAI_PRO i
                         JOIN CAD_PRO p ON i.CD_PRODUTO = p.CD_PRODUTO
                         LEFT JOIN CAD_LOTE l ON i.CD_LOTE = l.CD_LOTE
                         WHERE i.CD_SAI_PRO = ?
                         ORDER BY p.NOME";
            $stmtItens = $pdo->prepare($sqlItens);
            $stmtItens->execute([$cd_sai]);
            $itens = $stmtItens->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'saida' => $saida,
                'itens' => $itens
            ]);
            break;
    }
    exit();
}

if ($acao === 'salvar_saida') {
    header('Content-Type: application/json');
    try {
        $itens = json_decode($_POST['itens'], true);
        if (!is_array($itens) || empty($itens)) {
            throw new Exception("A saída deve conter pelo menos um item.");
        }

        $cd_sai_pro_post = $_POST['cd_sai_pro'] ?? null;
        $cd_sai_pro_post = ($cd_sai_pro_post !== null && $cd_sai_pro_post !== '') ? (int)$cd_sai_pro_post : null;
        $tp_saida = $_POST['tp_saida'] ?? null;
        $cd_paciente = $_POST['cd_paciente'] ?? null;
        $cd_departamento = $_POST['cd_departamento'] ?? null;
        $cd_unidade = $_POST['cd_unidade'] ?? $cd_unidade_logada;
        $observacao = $_POST['observacao'] ?? null;
        
        // Validações de tipo de saída
        if ($tp_saida === 'P' && empty($cd_paciente)) {
            throw new Exception("Código do paciente obrigatório para saída tipo Paciente");
        }
        if ($tp_saida === 'D' && empty($cd_departamento)) {
            throw new Exception("Departamento obrigatório para saída tipo Departamento");
        }

        $pdo->beginTransaction();
        $dt_saida = DateTime::createFromFormat('d/m/Y', $_POST['dt_saida'])->format('Y-m-d H:i:s');

        if ($cd_sai_pro_post) {
            $stmtValida = $pdo->prepare("SELECT 1 FROM SAI_PRO WHERE CD_SAI_PRO = ? AND CD_UNIDADE = ? LIMIT 1");
            $stmtValida->execute([$cd_sai_pro_post, $cd_unidade_logada]);
            if (!$stmtValida->fetch()) {
                throw new Exception("Saída não encontrada ou sem permissão de edição.");
            }

            $stmtCab = $pdo->prepare("SELECT CANCELADO FROM SAI_PRO WHERE CD_SAI_PRO = ?");
            $stmtCab->execute([$cd_sai_pro_post]);
            $cab = $stmtCab->fetch(PDO::FETCH_ASSOC);
            if (($cab['CANCELADO'] ?? 'N') === 'S') {
                throw new Exception('Saída cancelada não pode ser editada.');
            }

            $stmtCons = $pdo->prepare("SELECT COUNT(*) AS TOTAL_CONSOLIDADO FROM IT_SAI_PRO WHERE CD_SAI_PRO = ? AND CANCELADO = 'N' AND SN_CONSOLIDADO = 'S'");
            $stmtCons->execute([$cd_sai_pro_post]);
            $cons = $stmtCons->fetch(PDO::FETCH_ASSOC);
            if (($cons['TOTAL_CONSOLIDADO'] ?? 0) > 0) {
                throw new Exception("Saída já consolidada. Não é permitido editar.");
            }

            $sql = "UPDATE SAI_PRO SET DT_SAIDA = ?, CD_USUARIO = ?, TP_SAIDA = ?, CD_PACIENTE = ?, CD_CEN_CUSTO = ?, CD_UNIDADE = ?, OBSERVACAO = ? WHERE CD_SAI_PRO = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $dt_saida,
                $_POST['cd_usuario'],
                $tp_saida,
                ($tp_saida === 'P' ? $cd_paciente : null),
                ($tp_saida === 'D' ? $cd_departamento : null),
                $cd_unidade,
                $observacao,
                $cd_sai_pro_post
            ]);
            $cd_sai_pro = $cd_sai_pro_post;

            $stmtDel = $pdo->prepare("DELETE FROM IT_SAI_PRO WHERE CD_SAI_PRO = ?");
            $stmtDel->execute([$cd_sai_pro]);
        } else {
            $sql = "INSERT INTO SAI_PRO (DT_SAIDA, CD_USUARIO, TP_SAIDA, CD_PACIENTE, CD_CEN_CUSTO, CD_UNIDADE, OBSERVACAO) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $dt_saida,
                $_POST['cd_usuario'],
                $tp_saida,
                ($tp_saida === 'P' ? $cd_paciente : null),
                ($tp_saida === 'D' ? $cd_departamento : null),
                $cd_unidade,
                $observacao
            ]);
            $cd_sai_pro = $pdo->lastInsertId();
        }

        $sqlI = "INSERT INTO IT_SAI_PRO (CD_SAI_PRO, CD_PRODUTO, CD_LOTE, UNI_CON, QUANTIDADE, DT_SAIDA, CD_USUARIO, CANCELADO, SN_SALVO, SN_CONSOLIDADO) VALUES (?, ?, ?, ?, ?, ?, ?, 'N', 'S', 'N')";
        $stmtI = $pdo->prepare($sqlI);

        foreach ($itens as $item) {
            $cdLote = isset($item['cd_lote']) && $item['cd_lote'] !== '' ? $item['cd_lote'] : null;
            $stmtI->execute([$cd_sai_pro, $item['codigo'], $cdLote, $item['unidade'], floatval($item['quantidade']), $dt_saida, $_POST['cd_usuario']]);
        }
        $pdo->commit();
        echo json_encode([
            'success' => true,
            'cd_sai_pro' => $cd_sai_pro,
            'SN_SALVO' => 'S',
            'SN_CONSOLIDADO' => 'N'
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit();
}

if ($acao === 'consolidar_saida') {
    header('Content-Type: application/json');
    try {
        $cd_sai_pro = $_POST['cd_sai_pro'] ?? null;
        if (!$cd_sai_pro) {
            throw new Exception("Código da saída é obrigatório para consolidar.");
        }

        $pdo->beginTransaction();

        $stmtValida = $pdo->prepare("SELECT 1 FROM SAI_PRO WHERE CD_SAI_PRO = ? AND CD_UNIDADE = ? LIMIT 1");
        $stmtValida->execute([$cd_sai_pro, $cd_unidade_logada]);
        if (!$stmtValida->fetch()) {
            throw new Exception("Saída não encontrada ou sem permissão.");
        }

        $stmtCab = $pdo->prepare("SELECT CANCELADO FROM SAI_PRO WHERE CD_SAI_PRO = ?");
        $stmtCab->execute([$cd_sai_pro]);
        $cab = $stmtCab->fetch(PDO::FETCH_ASSOC);
        if (($cab['CANCELADO'] ?? 'N') === 'S') {
            throw new Exception('Saída cancelada não pode ser consolidada.');
        }

        $stmtItens = $pdo->prepare("SELECT COUNT(*) AS TOTAL_ITENS, SUM(CASE WHEN SN_CONSOLIDADO = 'S' THEN 1 ELSE 0 END) AS TOTAL_CONSOLIDADOS FROM IT_SAI_PRO WHERE CD_SAI_PRO = ? AND CANCELADO = 'N'");
        $stmtItens->execute([$cd_sai_pro]);
        $totais = $stmtItens->fetch(PDO::FETCH_ASSOC);

        if (($totais['TOTAL_ITENS'] ?? 0) == 0) {
            throw new Exception("Saída sem itens. Não é possível consolidar.");
        }
        if (($totais['TOTAL_CONSOLIDADOS'] ?? 0) > 0) {
            throw new Exception("Saída já está consolidada.");
        }

        // Validação em lote: uma única query ao invés de N chamadas individuais a fn_calcular_saldo_atual
        $stmtValidaBulk = $pdo->prepare("
            SELECT i.CD_PRODUTO, p.NOME, i.CD_LOTE, i.QUANTIDADE, p.SN_LOTE_VAL,
                   CASE
                       WHEN p.SN_LOTE_VAL = 'S' THEN fn_calcular_saldo_atual(i.CD_PRODUTO, ?, i.CD_LOTE)
                       ELSE fn_calcular_saldo_atual(i.CD_PRODUTO, ?, NULL)
                   END AS SALDO_ATUAL
            FROM IT_SAI_PRO i
            JOIN CAD_PRO p ON p.CD_PRODUTO = i.CD_PRODUTO
            WHERE i.CD_SAI_PRO = ? AND i.CANCELADO = 'N'
            HAVING SALDO_ATUAL < i.QUANTIDADE
               OR (p.SN_LOTE_VAL = 'S' AND i.CD_LOTE IS NULL)
        ");
        $stmtValidaBulk->execute([$cd_unidade_logada, $cd_unidade_logada, $cd_sai_pro]);
        $itensInvalidos = $stmtValidaBulk->fetchAll(PDO::FETCH_ASSOC);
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

        $stmtConsolida = $pdo->prepare("UPDATE IT_SAI_PRO SET SN_SALVO = 'S', SN_CONSOLIDADO = 'S' WHERE CD_SAI_PRO = ? AND CANCELADO = 'N'");
        $stmtConsolida->execute([$cd_sai_pro]);

        $pdo->commit();
        echo json_encode([
            'success' => true,
            'cd_sai_pro' => $cd_sai_pro,
            'SN_SALVO' => 'S',
            'SN_CONSOLIDADO' => 'S'
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit();
}

if ($acao === 'cancelar_saida') {
    header('Content-Type: application/json');
    try {
        $cd_sai_pro = $_POST['cd_sai_pro'] ?? null;
        if (!$cd_sai_pro) {
            throw new Exception('Código da saída é obrigatório para cancelar.');
        }

        $pdo->beginTransaction();

        $stmtCab = $pdo->prepare("SELECT * FROM SAI_PRO WHERE CD_SAI_PRO = ? AND CD_UNIDADE = ? LIMIT 1");
        $stmtCab->execute([$cd_sai_pro, $cd_unidade_logada]);
        $saida = $stmtCab->fetch(PDO::FETCH_ASSOC);
        if (!$saida) {
            throw new Exception('Saída não encontrada ou sem permissão.');
        }
        if (($saida['CANCELADO'] ?? 'N') === 'S') {
            throw new Exception('Saída já está cancelada.');
        }

        $stmtItens = $pdo->prepare("SELECT i.*, p.NOME AS NOME_PRODUTO
                                    FROM IT_SAI_PRO i
                                    JOIN CAD_PRO p ON p.CD_PRODUTO = i.CD_PRODUTO
                                    WHERE i.CD_SAI_PRO = ? AND i.CANCELADO = 'N'");
        $stmtItens->execute([$cd_sai_pro]);
        $itens = $stmtItens->fetchAll(PDO::FETCH_ASSOC);
        if (empty($itens)) {
            throw new Exception('Nenhum item ativo encontrado na saída.');
        }

        $stmtMov = $pdo->prepare("INSERT INTO MOV_EST (CD_PRODUTO, CD_LOTE, CD_UNIDADE, CD_USUARIO, DT_MOVIMENTO, QUANTIDADE, TP_MOVIMENTO, CD_ITEM_REF, TABELA_REF)
                                  VALUES (?, ?, ?, ?, NOW(), ?, 'E', ?, 'IT_SAI_PRO')");
        foreach ($itens as $item) {
            if (($item['SN_CONSOLIDADO'] ?? 'N') !== 'S') {
                continue;
            }
            $stmtMov->execute([$item['CD_PRODUTO'], $item['CD_LOTE'], $saida['CD_UNIDADE'], $_SESSION['cd_usuario'], $item['QUANTIDADE'], $item['CD_IT_SAI_PRO']]);
        }

        $pdo->prepare("UPDATE IT_SAI_PRO SET CANCELADO='S', SN_SALVO='N', SN_CONSOLIDADO='N', DT_CANCELAMENTO=NOW() WHERE CD_SAI_PRO = ? AND CANCELADO = 'N'")->execute([$cd_sai_pro]);
        $pdo->prepare("UPDATE SAI_PRO SET CANCELADO='S', DT_CANCELAMENTO=NOW() WHERE CD_SAI_PRO = ?")->execute([$cd_sai_pro]);

        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit();
}

function buscarRetiradasPacienteUltimos30Dias($pdo, $cd_paciente, $itens_codigos, $dt_saida_ref, $cd_sai_pro_atual = null) {
    if (empty($cd_paciente) || empty($itens_codigos)) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($itens_codigos), '?'));
    $sql = "SELECT
                s.CD_SAI_PRO,
                DATE_FORMAT(s.DT_SAIDA, '%d/%m/%Y') AS DT_SAIDA_FORMATADA,
                s.CD_UNIDADE,
                u.DESCRICAO AS DESCRICAO_UNIDADE,
                i.CD_PRODUTO,
                p.NOME AS NOME_PRODUTO
            FROM SAI_PRO s
            JOIN IT_SAI_PRO i ON i.CD_SAI_PRO = s.CD_SAI_PRO
            JOIN CAD_PRO p ON p.CD_PRODUTO = i.CD_PRODUTO
            JOIN UNIDADE u ON u.CD_UNIDADE = s.CD_UNIDADE
            WHERE s.TP_SAIDA = 'P'
              AND s.CD_PACIENTE = ?
              AND IFNULL(s.CANCELADO, 'N') = 'N'
              AND IFNULL(i.CANCELADO, 'N') = 'N'
              AND DATE(s.DT_SAIDA) BETWEEN DATE_SUB(DATE(?), INTERVAL 30 DAY) AND DATE(?)
              AND i.CD_PRODUTO IN ($placeholders)";

    $params = [$cd_paciente, $dt_saida_ref, $dt_saida_ref];
    foreach ($itens_codigos as $codigo) {
        $params[] = $codigo;
    }

    if (!empty($cd_sai_pro_atual)) {
        $sql .= " AND s.CD_SAI_PRO <> ?";
        $params[] = $cd_sai_pro_atual;
    }

    $sql .= " ORDER BY s.DT_SAIDA DESC, s.CD_SAI_PRO DESC, p.NOME ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        return [];
    }

    $agrupado = [];
    foreach ($rows as $r) {
        $chave = (string)$r['CD_SAI_PRO'];
        if (!isset($agrupado[$chave])) {
            $agrupado[$chave] = [
                'cd_sai_pro' => $r['CD_SAI_PRO'],
                'dt_saida' => $r['DT_SAIDA_FORMATADA'],
                'cd_unidade' => $r['CD_UNIDADE'],
                'descricao_unidade' => $r['DESCRICAO_UNIDADE'],
                'itens' => []
            ];
        }
        if (!in_array($r['NOME_PRODUTO'], $agrupado[$chave]['itens'], true)) {
            $agrupado[$chave]['itens'][] = $r['NOME_PRODUTO'];
        }
    }

    return array_values($agrupado);
}