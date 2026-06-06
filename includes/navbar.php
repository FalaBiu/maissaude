<!-- includes/navbar.php -->
<nav class="navbar navbar-expand-lg navbar-light bg-light">
    <a class="navbar-brand" href="#">+Mais Saude</a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav mr-auto">
            <li class="nav-item active">
                <a class="nav-link" href="index.php?page=Home">Home</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="index.php?page=Painel">Painel</a>
            </li>
            <!-- Adicione mais links conforme necessário -->
        </ul>
        <ul class="navbar-nav">
            <?php if (isset($_SESSION['usuario']) && isset($_SESSION['cd_unidade'])): ?>
                <li class="nav-item">
                    <span class="navbar-text" style="font-size: 0.9em;">
                        <?php echo htmlspecialchars($_SESSION['usuario']) . ' - ' . htmlspecialchars($_SESSION['cd_unidade']) . ' - ' . htmlspecialchars($_SESSION['descricao_unidade']); ?>
                    </span>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="modules/usuarios/logout.php">Sair</a>
                </li>
            <?php endif; ?>
        </ul>
    </div>
</nav>
