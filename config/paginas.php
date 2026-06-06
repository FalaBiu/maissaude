<?php

$paginas = [
    'Home' => 'pages/home_content.php',  // Página inicial
    'Painel' => 'pages/painel.php',  // Página inicial

    // Grupo de Cadastros
    'Cadastros' => [
        'Cadastro de Pacientes' => 'modules/usuarios/view_cadastro_paciente.php',
        'Cadastro de Produtos' => 'modules/estoque/view_cadastro_produto.php', 
        'Fornecedores' => 'modules/estoque/view_cadastro_fornecedor.php',
        'Espécie' => 'modules/estoque/view_cadastro_especie.php',
        'Sub-espécie' => 'modules/estoque/view_cadastro_sub_especie.php',
        'Centro de Custo' => 'modules/estoque/view_centro_custo.php',
        'Cadastro de Usuários' => 'modules/usuarios/view_cadastro_usuario.php',
        'Cadastro de Unidades' => 'modules/usuarios/view_cadastro_unidade.php',
        'Usuários por Unidade' => 'modules/usuarios/view_usuario_unidade.php', 
        // Adicione outras páginas de cadastro aqui
    ],

    'Almoxarifado' => [
        'Entrada de Produtos' => 'modules/estoque/view_entrada_produto.php',
        'Atendimento Acamados' => 'modules/estoque/view_atendimento_acamado.php', 
        'Atendimento de Pedidos' => 'modules/estoque/view_atendimento_pedidos_almoxarifado.php',
        "Ajuste de Lotes" => 'modules/estoque/view_ajusta_lote.php',
        'Inventário de Estoque' => 'modules/estoque/view_inventario.php',     
    ],

    'Operacional' => [
        'Saída de Produtos' => 'modules/estoque/view_saida_produto.php',
        'Pedido para Acamados' => 'modules/estoque/view_pedido_acamados.php',
        'Pedidos ao Almoxarifado' => 'modules/estoque/view_pedido_almoxarifado.php',
        'Transferência entre Estoques' => 'modules/estoque/view_transferencia_produto.php',
        // Adicione outras páginas de cadastro aqui
    ],

    // Outros grupos de páginas podem ser adicionados aqui
    'Relatórios e Consultas' => [
        'Saída de Produto' => 'modules/relatorios/view_r_saida_produto.php',
        'Saldo Estoque' => 'modules/consultas/c_view_saldo_unidade.php',
        'Saldo por Lote' => 'modules/consultas/c_view_saldo_lote.php',
        'Movimentação de Estoque' => 'modules/consultas/c_view_movimentacao.php',
        'Entrada de Produto (Analítico)' => 'modules/consultas/c_view_entrada_produto.php',
        'Saída para Acamados' => 'modules/consultas/c_view_saida_acamados.php',
        'Pedidos ao Almoxarifado (Analítico)' => 'modules/consultas/c_view_pedidos_almoxarifado.php',
    ],

        // Outros grupos de páginas podem ser adicionados aqui
    'Configurações' => [
        'Alteração de Senha' => 'modules/usuarios/view_alterar_senha.php',
        'Ponto de Pedido' => 'modules/configuracoes/view_ponto_pedido.php',
        'Consolida Saldo' => 'modules/configuracoes/view_consolida_saldo.php',
    ],
];
?>
