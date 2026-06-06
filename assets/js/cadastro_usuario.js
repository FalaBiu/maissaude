// js/cadastro_usuario.js

$(document).ready(function() {
    // Função para buscar usuários
    $("#buscarUsuario").on("input", function() {
        var nome = $(this).val();

        // Verifica se o campo de busca não está vazio
        if (nome.length > 2) {
            $.ajax({
                url: "cadastro_usuario.php", // Arquivo PHP para buscar no banco
                method: "GET",
                data: { nome: nome },
                success: function(response) {
                    var usuarios = JSON.parse(response);
                    var lista = '';
                    usuarios.forEach(function(usuario) {
                        lista += `<li class="list-group-item itemResultado" data-id="${usuario.CD_USUARIO}">${usuario.NOME}</li>`;
                    });
                    $("#resultadosBusca").html(lista).show();
                }
            });
        } else {
            $("#resultadosBusca").hide();
        }
    });

    // Quando um item da lista for clicado
    $(document).on("click", ".itemResultado", function() {
        var usuarioId = $(this).data("id");
        carregarUsuario(usuarioId);
        $("#resultadosBusca").hide(); // Fecha a lista
    });

    // Função para carregar os dados do usuário no formulário
    function carregarUsuario(usuarioId) {
        $.ajax({
            url: "cadastro_usuario.php", // Arquivo PHP para carregar os dados do usuário
            method: "GET",
            data: { id: usuarioId },
            success: function(response) {
                var dadosUsuario = JSON.parse(response);
                $("#cd_usuario").val(dadosUsuario.CD_USUARIO);
                $("#nome").val(dadosUsuario.NOME);
                $("#email").val(dadosUsuario.EMAIL);
                $("#telefone").val(dadosUsuario.TELEFONE);
                $("#observacoes").val(dadosUsuario.OBSERVACOES);
            }
        });
    }

    // Limpar o formulário
    $("#limparForm").on("click", function() {
        $("#formCadastroUsuario")[0].reset();
        $("#resultadosBusca").hide();
    });
});
