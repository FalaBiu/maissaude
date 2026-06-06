<?php
require_once '../config/db.php';
date_default_timezone_set('America/Sao_Paulo');

// Função auxiliar para buscar o valor unitário de um produto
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

// Busca valor unitário priorizando o lote para manter consistência entre saldo e saídas
function buscarValorUnitarioLote($pdo, $cd_produto, $cd_lote = null) {
    if (!empty($cd_lote)) {
        $sql = "SELECT VL_UNITARIO
                FROM IT_ENT_PRO
                WHERE CD_PRODUTO = ? AND CD_LOTE = ?
                ORDER BY DT_ENTRADA DESC, CD_ENT_PRO DESC
                LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_produto, $cd_lote]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($res && $res['VL_UNITARIO'] > 0) {
            return (float)$res['VL_UNITARIO'];
        }
    }

    $valorProduto = buscarValorUnitarioProduto($pdo, $cd_produto);
    return $valorProduto !== null ? (float)$valorProduto : 0.0;
}

// Parâmetros de filtro
$cd_unidade = $_GET['cd_unidade'] ?? null;
$mes_ano = $_GET['mes_ano'] ?? date('Y-m');

// Se não tiver unidade, busca a primeira disponível
if (!$cd_unidade) {
    $stmt = $pdo->prepare("SELECT CD_UNIDADE FROM UNIDADE LIMIT 1");
    $stmt->execute();
    $cd_unidade = $stmt->fetchColumn();
}

// Busca todas as unidades
$stmt_un = $pdo->prepare("SELECT CD_UNIDADE, DESCRICAO FROM UNIDADE ORDER BY DESCRICAO");
$stmt_un->execute();
$unidades = $stmt_un->fetchAll(PDO::FETCH_ASSOC);

// Extrai mês e ano para queries
$mes_ano_parts = explode('-', $mes_ano);
$ano = (int)$mes_ano_parts[0];
$mes = (int)($mes_ano_parts[1] ?? date('m'));

// Variáveis dos indicadores
$vence30a30 = 0;
$vence31a60 = 0;
$vence61a90 = 0;
$vence91a120 = 0;
$valor_estoque = 0;
$valor_entradas_mes = 0;
$valor_entradas_transferencia_mes = 0;
$valor_saidas_mes = 0;
$total_saidas_paciente = 0;
$custo_por_paciente = 0;
$custo_consumo = 0;
$custo_acamados = 0;

if ($cd_unidade) {
    try {
        // ===== INDICADORES DE VENCIMENTO (não sofrem influência do filtro de mês) =====
        
        // 1-30 dias
        $sql = "SELECT COUNT(*) FROM CAD_LOTE l 
                WHERE l.DT_VALIDADE BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                AND fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) > 0";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade]);
        $vence30a30 = $stmt->fetchColumn();

        // 31-60 dias
        $sql = "SELECT COUNT(*) FROM CAD_LOTE l 
                WHERE l.DT_VALIDADE BETWEEN DATE_ADD(CURDATE(), INTERVAL 31 DAY) AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
                AND fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) > 0";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade]);
        $vence31a60 = $stmt->fetchColumn();

        // 61-90 dias
        $sql = "SELECT COUNT(*) FROM CAD_LOTE l 
                WHERE l.DT_VALIDADE BETWEEN DATE_ADD(CURDATE(), INTERVAL 61 DAY) AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)
                AND fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) > 0";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade]);
        $vence61a90 = $stmt->fetchColumn();

        // 91-120 dias
        $sql = "SELECT COUNT(*) FROM CAD_LOTE l 
                WHERE l.DT_VALIDADE BETWEEN DATE_ADD(CURDATE(), INTERVAL 91 DAY) AND DATE_ADD(CURDATE(), INTERVAL 120 DAY)
                AND fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) > 0";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade]);
        $vence91a120 = $stmt->fetchColumn();

        // ===== INDICADORES DEPENDENTES DO MÊS =====
        
        // Valor de estoque atual (saldo real por produto+lote em MOV_EST)
        // Inclui itens sem lote, evitando subestimativa do valor em estoque.
        $sql = "SELECT m.CD_PRODUTO,
                   m.CD_LOTE,
                   SUM(CASE WHEN m.TP_MOVIMENTO = 'E' THEN m.QUANTIDADE ELSE -m.QUANTIDADE END) AS SALDO
            FROM MOV_EST m
            WHERE m.CD_UNIDADE = ?
            GROUP BY m.CD_PRODUTO, m.CD_LOTE
            HAVING SALDO > 0";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade]);
        $lotes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($lotes as $lote) {
            $vl_unitario = buscarValorUnitarioLote($pdo, $lote['CD_PRODUTO'], $lote['CD_LOTE']);
            $valor_estoque += $lote['SALDO'] * $vl_unitario;
        }

        // Valor de entradas no mês
        $data_inicio_mes = "$ano-" . str_pad($mes, 2, '0', STR_PAD_LEFT) . "-01";
        $data_fim_mes = date('Y-m-t', strtotime($data_inicio_mes));
        
        $sql = "SELECT COALESCE(SUM(
                ite.QUANTIDADE *
                COALESCE(NULLIF(ite.VL_UNITARIO, 0), NULLIF(p.CUSTO, 0), 0)
            ), 0)
            FROM IT_ENT_PRO ite
            JOIN ENT_PRO e ON ite.CD_ENT_PRO = e.CD_ENT_PRO
            JOIN CAD_PRO p ON p.CD_PRODUTO = ite.CD_PRODUTO
            WHERE e.CD_UNIDADE = ? 
            AND DATE(ite.DT_ENTRADA) BETWEEN ? AND ?
            AND (e.OBSERVACAO IS NULL OR e.OBSERVACAO NOT LIKE 'Ajuste Inventário #%')
            AND e.TP_ENTRADA IN ('F', 'A', 'E', 'D')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade, $data_inicio_mes, $data_fim_mes]);
        $valor_entradas_mes = (float)$stmt->fetchColumn();

        // Entradas por transferência no mês (MOV_EST)
        $sql = "SELECT m.CD_PRODUTO, m.CD_LOTE, m.QUANTIDADE
            FROM MOV_EST m
            WHERE m.CD_UNIDADE = ?
            AND m.TP_MOVIMENTO = 'E'
            AND IFNULL(m.SN_TRANSFERENCIA, 'N') = 'S'
            AND DATE(m.DT_MOVIMENTO) BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade, $data_inicio_mes, $data_fim_mes]);
        $itensEntradaTransferenciaMes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($itensEntradaTransferenciaMes as $itemEntradaTransferencia) {
            $vl_unitario = buscarValorUnitarioLote($pdo, $itemEntradaTransferencia['CD_PRODUTO'], $itemEntradaTransferencia['CD_LOTE']);
            $valor_entradas_transferencia_mes += ((float)$itemEntradaTransferencia['QUANTIDADE']) * $vl_unitario;
        }

        // Entradas totais = operacionais + transferências
        $valor_entradas_mes += $valor_entradas_transferencia_mes;

        // Valor total de saídas no mês (mesma base de valorização do estoque)
        $sql = "SELECT its.CD_PRODUTO, its.CD_LOTE, its.QUANTIDADE
            FROM IT_SAI_PRO its
            JOIN SAI_PRO s ON its.CD_SAI_PRO = s.CD_SAI_PRO
            WHERE s.CD_UNIDADE = ?
            AND (s.OBSERVACAO IS NULL OR s.OBSERVACAO NOT LIKE 'Ajuste Inventário #%')
            AND DATE(its.DT_SAIDA) BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade, $data_inicio_mes, $data_fim_mes]);
        $itensSaidaMes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($itensSaidaMes as $itemSaida) {
            $vl_unitario = buscarValorUnitarioLote($pdo, $itemSaida['CD_PRODUTO'], $itemSaida['CD_LOTE']);
            $valor_saidas_mes += ((float)$itemSaida['QUANTIDADE']) * $vl_unitario;
        }

        // Valor total de saídas para pacientes no mês
        $sql = "SELECT its.CD_PRODUTO, its.CD_LOTE, its.QUANTIDADE
            FROM IT_SAI_PRO its
            JOIN SAI_PRO s ON its.CD_SAI_PRO = s.CD_SAI_PRO
            WHERE s.CD_UNIDADE = ?
            AND s.TP_SAIDA = 'P'
            AND DATE(its.DT_SAIDA) BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade, $data_inicio_mes, $data_fim_mes]);
        $itensSaidaPacienteMes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($itensSaidaPacienteMes as $itemSaidaPaciente) {
            $vl_unitario = buscarValorUnitarioLote($pdo, $itemSaidaPaciente['CD_PRODUTO'], $itemSaidaPaciente['CD_LOTE']);
            $total_saidas_paciente += ((float)$itemSaidaPaciente['QUANTIDADE']) * $vl_unitario;
        }

        // Custo por paciente (soma das saídas para pacientes / quantidade única de pacientes)
        $sql = "SELECT COUNT(DISTINCT s.CD_PACIENTE)
            FROM SAI_PRO s
                WHERE s.CD_UNIDADE = ?
                AND s.TP_SAIDA = 'P'
            AND DATE(s.DT_SAIDA) BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade, $data_inicio_mes, $data_fim_mes]);
        $qtdPacientesMes = (int)$stmt->fetchColumn();
        $custo_por_paciente = $qtdPacientesMes > 0 ? ($total_saidas_paciente / $qtdPacientesMes) : 0;

        // Custo de saídas por consumo
        $sql = "SELECT its.CD_PRODUTO, its.CD_LOTE, its.QUANTIDADE
                FROM IT_SAI_PRO its
                JOIN SAI_PRO s ON its.CD_SAI_PRO = s.CD_SAI_PRO
                WHERE s.CD_UNIDADE = ?
                AND s.TP_SAIDA = 'C'
            AND (s.OBSERVACAO IS NULL OR s.OBSERVACAO NOT LIKE 'Ajuste Inventário #%')
            AND DATE(its.DT_SAIDA) BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade, $data_inicio_mes, $data_fim_mes]);
        $itensConsumoMes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($itensConsumoMes as $itemConsumo) {
            $vl_unitario = buscarValorUnitarioLote($pdo, $itemConsumo['CD_PRODUTO'], $itemConsumo['CD_LOTE']);
            $custo_consumo += ((float)$itemConsumo['QUANTIDADE']) * $vl_unitario;
        }

        // Custo pacientes acamados
        // Soma das saídas para acamados / quantidade de pacientes acamados
        $sql = "SELECT its.CD_PRODUTO, its.CD_LOTE, its.QUANTIDADE
                FROM IT_SAI_PRO its
                JOIN SAI_PRO s ON its.CD_SAI_PRO = s.CD_SAI_PRO
                WHERE s.CD_UNIDADE = ?
            AND s.ACAMADO = 'S'
                AND s.CD_PACIENTE IS NOT NULL
            AND DATE(its.DT_SAIDA) BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade, $data_inicio_mes, $data_fim_mes]);
        $itensAcamadosMes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalSaidasAcamados = 0;
        foreach ($itensAcamadosMes as $itemAcamado) {
            $vl_unitario = buscarValorUnitarioLote($pdo, $itemAcamado['CD_PRODUTO'], $itemAcamado['CD_LOTE']);
            $totalSaidasAcamados += ((float)$itemAcamado['QUANTIDADE']) * $vl_unitario;
        }

        $sql = "SELECT COUNT(DISTINCT s.CD_PACIENTE)
            FROM SAI_PRO s
            WHERE s.CD_UNIDADE = ?
            AND s.ACAMADO = 'S'
            AND s.CD_PACIENTE IS NOT NULL
            AND DATE(s.DT_SAIDA) BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade, $data_inicio_mes, $data_fim_mes]);
        $qtdPacientesAcamados = (int)$stmt->fetchColumn();

        $custo_acamados = $qtdPacientesAcamados > 0 ? ($totalSaidasAcamados / $qtdPacientesAcamados) : 0;

    } catch (Exception $e) {
        error_log("Erro ao buscar indicadores do painel_gestao: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Gestão - MaisSaúde</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --primary: #0f3460;
            --secondary: #e94560;
            --accent-blue: #16213e;
            --light-bg: #f5f7fa;
            --border-color: #e0e7ff;
            --text-primary: #1a202c;
            --text-secondary: #718096;
            --shadow-sm: 0 2px 8px rgba(15, 52, 96, 0.08);
            --shadow-md: 0 4px 20px rgba(15, 52, 96, 0.12);
            --shadow-lg: 0 20px 40px rgba(15, 52, 96, 0.15);
        }
        
        html {
            scroll-behavior: smooth;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e8ecf1 100%);
            min-height: 100vh;
            padding: 25px 15px;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            color: var(--text-primary);
        }
        
        .container-gestao {
            max-width: 1600px;
            margin: 0 auto;
        }
        
        /* ========== HEADER ========== */
        .header-gestao {
            background: white;
            border-radius: 16px;
            padding: 35px;
            margin-bottom: 35px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
        }
        
        .header-gestao h1 {
            margin-bottom: 25px;
            color: var(--primary);
            font-weight: 800;
            font-size: 2rem;
            display: flex;
            align-items: center;
            gap: 12px;
            letter-spacing: -0.5px;
        }
        
        .header-gestao h1 i {
            font-size: 2.2rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .header-gestao p {
            color: var(--text-secondary);
            font-size: 0.95rem;
            margin-bottom: 20px;
            margin-top: -15px;
        }
        
        .filters-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 10px;
            display: block;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .filter-group label i {
            margin-right: 8px;
            color: var(--secondary);
        }
        
        .filter-group select {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 15px;
            background-color: white;
            color: var(--text-primary);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 600;
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%230f3460' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 20px;
            padding-right: 40px;
        }
        
        .filter-group select:hover {
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(233, 69, 96, 0.1);
        }
        
        .filter-group select:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(233, 69, 96, 0.15);
        }
        
        /* ========== GRID DE CARDS ========== */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .dash-card {
            background: white;
            border-radius: 14px;
            padding: 28px;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid var(--border-color);
            border-top: 4px solid var(--primary);
            position: relative;
            overflow: hidden;
        }
        
        .dash-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: radial-gradient(circle, rgba(233, 69, 96, 0.05) 0%, transparent 70%);
            border-radius: 50%;
            transform: translate(25%, -25%);
        }
        
        .dash-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-top-color: var(--secondary);
        }
        
        .dash-card.clickable:hover {
            cursor: pointer;
        }
        
        .dash-card h3 {
            font-size: 0.8rem;
            color: var(--text-secondary);
            font-weight: 700;
            margin-bottom: 18px;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            gap: 10px;
            position: relative;
            z-index: 1;
        }
        
        .dash-card .icon {
            font-size: 1.6rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .dash-card .value-container {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            position: relative;
            z-index: 1;
        }
        
        .dash-card .value {
            font-size: 2.2rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 6px;
            letter-spacing: -0.5px;
        }
        
        .dash-card .subtitle {
            font-size: 0.8rem;
            color: var(--text-secondary);
            font-weight: 500;
        }
        
        /* ========== CORES ESPECÍFICAS ========== */
        .card-vencer-1 { --color: #dc3545; border-top-color: #dc3545; }
        .card-vencer-2 { --color: #ff6b6b; border-top-color: #ff6b6b; }
        .card-vencer-3 { --color: #ffc107; border-top-color: #ffc107; }
        .card-vencer-4 { --color: #17a2b8; border-top-color: #17a2b8; }
        .card-estoque { --color: #28a745; border-top-color: #28a745; }
        .card-entradas { --color: #20c997; border-top-color: #20c997; }
        .card-saidas { --color: #dc3545; border-top-color: #dc3545; }
        .card-saidas-paciente { --color: #fd7e14; border-top-color: #fd7e14; }
        .card-custo { --color: #6f42c1; border-top-color: #6f42c1; }
        .card-consumo { --color: #e83e8c; border-top-color: #e83e8c; }
        .card-acamado { --color: #fd7e14; border-top-color: #fd7e14; }
        
        .card-vencer-1 .value { color: #dc3545; }
        .card-vencer-2 .value { color: #ff6b6b; }
        .card-vencer-3 .value { color: #ffc107; }
        .card-vencer-4 .value { color: #17a2b8; }
        .card-estoque .value { color: #28a745; }
        .card-entradas .value { color: #20c997; }
        .card-saidas .value { color: #dc3545; }
        .card-saidas-paciente .value { color: #fd7e14; }
        .card-custo .value { color: #6f42c1; }
        .card-consumo .value { color: #e83e8c; }
        .card-acamado .value { color: #fd7e14; }
        
        /* ========== MODAL ========== */
        .modal-content {
            border: 1px solid var(--border-color);
            border-radius: 14px;
            box-shadow: var(--shadow-lg);
        }
        
        .modal-header {
            border-bottom: 2px solid var(--border-color);
            padding: 25px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent-blue) 100%);
        }
        
        .modal-header .modal-title {
            font-weight: 800;
            color: white;
            font-size: 1.3rem;
        }
        
        .modal-header .close {
            color: white;
            font-size: 1.5rem;
            opacity: 0.7;
            transition: opacity 0.3s;
        }
        
        .modal-header .close:hover {
            opacity: 1;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table thead {
            background: linear-gradient(135deg, #f5f7fa 0%, #e8ecf1 100%);
            border-bottom: 2px solid var(--border-color);
        }
        
        .table thead th {
            font-weight: 700;
            color: var(--text-primary);
            border: none;
            padding: 16px 12px;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }
        
        .table tbody tr {
            transition: all 0.2s ease;
            border-bottom: 1px solid var(--border-color);
        }
        
        .table tbody tr:hover {
            background-color: #f9fafb;
        }
        
        .table tbody td {
            padding: 14px 12px;
            vertical-align: middle;
            color: var(--text-secondary);
        }
        
        .badge {
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.75rem;
        }
        
        /* ========== RESPONSIVO TABLET ========== */
        @media (max-width: 1200px) {
            .dashboard-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        @media (max-width: 991px) {
            .filters-row {
                grid-template-columns: 1fr;
            }
            
            .dashboard-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .header-gestao {
                padding: 25px;
            }
            
            .header-gestao h1 {
                font-size: 1.7rem;
            }
        }
        
        /* ========== RESPONSIVO CELULAR ========== */
        @media (max-width: 576px) {
            body {
                padding: 12px;
            }
            
            .header-gestao {
                padding: 20px;
                margin-bottom: 20px;
            }
            
            .header-gestao h1 {
                font-size: 1.4rem;
                margin-bottom: 15px;
            }
            
            .header-gestao p {
                font-size: 0.85rem;
            }
            
            .filters-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .dashboard-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .dash-card {
                padding: 20px;
                border-radius: 12px;
            }
            
            .dash-card:hover {
                transform: translateY(-4px);
            }
            
            .dash-card h3 {
                font-size: 0.75rem;
                margin-bottom: 14px;
            }
            
            .dash-card .value {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="container-gestao">
        <!-- HEADER COM FILTROS -->
        <div class="header-gestao">
            <h1>
                <i class="fas fa-chart-line"></i>
                Painel de Gestão
            </h1>
            <p>Acompanhe os indicadores de estoque e gestão da sua unidade</p>
            
            <div class="filters-row">
                <div class="filter-group">
                    <label for="cd_unidade"><i class="fas fa-hospital"></i> Unidade</label>
                    <select id="cd_unidade" name="cd_unidade" onchange="atualizarFiltros()">
                        <?php foreach ($unidades as $un): ?>
                            <option value="<?php echo $un['CD_UNIDADE']; ?>" <?php echo ($un['CD_UNIDADE'] == $cd_unidade) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($un['DESCRICAO']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="mes_ano"><i class="fas fa-calendar-alt"></i> Período</label>
                    <select id="mes_ano" name="mes_ano" onchange="atualizarFiltros()">
                        <?php
                        $data_atual = new DateTime();
                        for ($i = 12; $i >= 0; $i--) {
                            $data = clone $data_atual;
                            $data->modify("-$i months");
                            $valor = $data->format('Y-m');
                            $label = $data->format('m/Y');
                            $selected = ($valor === $mes_ano) ? 'selected' : '';
                            echo "<option value='$valor' $selected>$label</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>
        </div>
        
        <!-- GRID DE INDICADORES 4x3 -->
        <div class="dashboard-grid">
            <!-- LINHA 1: Produtos a Vencer -->
            <div class="dash-card card-vencer-1 clickable" onclick="abrirDetalhesVencimento(1, 30)">
                <h3><i class="fas fa-exclamation-circle icon"></i> A Vencer (1-30d)</h3>
                <div class="value-container">
                    <div class="value"><?php echo number_format($vence30a30, 0, ',', '.'); ?></div>
                    <div class="subtitle">Lotes com saldo</div>
                </div>
            </div>
            
            <div class="dash-card card-vencer-2 clickable" onclick="abrirDetalhesVencimento(31, 60)">
                <h3><i class="fas fa-exclamation-triangle icon"></i> A Vencer (31-60d)</h3>
                <div class="value-container">
                    <div class="value"><?php echo number_format($vence31a60, 0, ',', '.'); ?></div>
                    <div class="subtitle">Lotes com saldo</div>
                </div>
            </div>
            
            <div class="dash-card card-vencer-3 clickable" onclick="abrirDetalhesVencimento(61, 90)">
                <h3><i class="fas fa-clock icon"></i> A Vencer (61-90d)</h3>
                <div class="value-container">
                    <div class="value"><?php echo number_format($vence61a90, 0, ',', '.'); ?></div>
                    <div class="subtitle">Lotes com saldo</div>
                </div>
            </div>
            
            <div class="dash-card card-vencer-4 clickable" onclick="abrirDetalhesVencimento(91, 120)">
                <h3><i class="fas fa-calendar-check icon"></i> A Vencer (91-120d)</h3>
                <div class="value-container">
                    <div class="value"><?php echo number_format($vence91a120, 0, ',', '.'); ?></div>
                    <div class="subtitle">Lotes com saldo</div>
                </div>
            </div>
            
            <!-- LINHA 2: Indicadores Financeiros -->
            <div class="dash-card card-estoque clickable" onclick="abrirDetalhesIndicador('listar_estoque_valor', 'Detalhes do Valor de Estoque')">
                <h3><i class="fas fa-cube icon"></i> Valor Estoque</h3>
                <div class="value-container">
                    <div class="value">R$ <?php echo number_format($valor_estoque, 2, ',', '.'); ?></div>
                    <div class="subtitle">Valor em estoque</div>
                </div>
            </div>
            
            <div class="dash-card card-entradas clickable" onclick="abrirDetalhesIndicador('listar_entradas', 'Detalhes de Entradas')">
                <h3><i class="fas fa-arrow-down icon"></i> Entradas</h3>
                <div class="value-container">
                    <div class="value">R$ <?php echo number_format($valor_entradas_mes, 2, ',', '.'); ?></div>
                    <div class="subtitle">Operacionais + transferências</div>
                </div>
            </div>

            <div class="dash-card card-saidas clickable" onclick="abrirDetalhesIndicador('listar_saidas', 'Detalhes de Saídas')">
                <h3><i class="fas fa-arrow-up icon"></i> Saídas</h3>
                <div class="value-container">
                    <div class="value">R$ <?php echo number_format($valor_saidas_mes, 2, ',', '.'); ?></div>
                    <div class="subtitle">Total de saídas</div>
                </div>
            </div>

            <div class="dash-card card-saidas-paciente clickable" onclick="abrirDetalhesIndicador('listar_saidas_paciente', 'Saídas por Paciente')">
                <h3><i class="fas fa-user-minus icon"></i> Saídas/Paciente</h3>
                <div class="value-container">
                    <div class="value">R$ <?php echo number_format($total_saidas_paciente, 2, ',', '.'); ?></div>
                    <div class="subtitle">Total para pacientes</div>
                </div>
            </div>
            
            <div class="dash-card card-custo">
                <h3><i class="fas fa-user-injured icon"></i> Custo/Paciente</h3>
                <div class="value-container">
                    <div class="value">R$ <?php echo number_format($custo_por_paciente, 2, ',', '.'); ?></div>
                    <div class="subtitle">Média por paciente</div>
                </div>
            </div>
            
            <div class="dash-card card-consumo clickable" onclick="abrirDetalhesIndicador('listar_custo_consumo', 'Detalhes de Custo Consumo')">
                <h3><i class="fas fa-prescription-bottle-alt icon"></i> Custo Consumo</h3>
                <div class="value-container">
                    <div class="value">R$ <?php echo number_format($custo_consumo, 2, ',', '.'); ?></div>
                    <div class="subtitle">Saídas consumo</div>
                </div>
            </div>
            
            <!-- LINHA 3: Indicadores Adicionais -->
            <div class="dash-card card-acamado">
                <h3><i class="fas fa-hospital-user icon"></i> Custo Acamados</h3>
                <div class="value-container">
                    <div class="value">R$ <?php echo number_format($custo_acamados, 2, ',', '.'); ?></div>
                    <div class="subtitle">Saídas acamados</div>
                </div>
            </div>
            
            <div class="dash-card">
                <h3><i class="fas fa-chart-pie icon"></i> Indicador 1</h3>
                <div class="value-container">
                    <div class="value">-</div>
                    <div class="subtitle">A ser definido</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para detalhes de vencimento -->
    <div class="modal fade" id="modalDetalhesVencimento" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Produtos a Vencer</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="modalBody">
                    <p>Carregando...</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function atualizarFiltros() {
            const cd_unidade = document.getElementById('cd_unidade').value;
            const mes_ano = document.getElementById('mes_ano').value;
            window.location.href = `?cd_unidade=${cd_unidade}&mes_ano=${mes_ano}`;
        }

        function abrirDetalhesIndicador(action, titulo) {
            const cd_unidade = document.getElementById('cd_unidade').value;
            const mes_ano = document.getElementById('mes_ano').value;
            const url = `painel_gestao_detalhes.php?action=${action}&cd_unidade=${cd_unidade}&mes_ano=${mes_ano}`;

            fetch(url)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('modalBody').innerHTML = html;
                    document.getElementById('modalTitle').textContent = titulo;
                    $('#modalDetalhesVencimento').modal('show');
                })
                .catch(error => {
                    alert('Erro ao carregar os detalhes: ' + error);
                });
        }
        
        function abrirDetalhesVencimento(dia_inicio, dia_fim) {
            const cd_unidade = document.getElementById('cd_unidade').value;
            const url = `painel_gestao_detalhes.php?action=listar_vencimentos&cd_unidade=${cd_unidade}&dia_inicio=${dia_inicio}&dia_fim=${dia_fim}`;
            
            fetch(url)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('modalBody').innerHTML = html;
                    document.getElementById('modalTitle').textContent = `Produtos a Vencer (${dia_inicio}-${dia_fim} dias)`;
                    $('#modalDetalhesVencimento').modal('show');
                })
                .catch(error => {
                    alert('Erro ao carregar os detalhes: ' + error);
                });
        }
    </script>

</body>
</html>
