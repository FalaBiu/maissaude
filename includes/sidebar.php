<!-- includes/sidebar.php -->
<div class="d-flex flex-column p-3 bg-light" style="width: 250px; height: 100vh;">
    <h4>Menu</h4>
    <ul class="nav nav-pills flex-column mb-auto" id="sidebarAccordion">
        <?php foreach ($paginas as $grupo => $itens): ?>
            <?php if (is_array($itens)): ?>
                <!-- Exibe o grupo de páginas (se for um array) -->
                <?php
                    // Cria um ID seguro para o collapse, removendo espaços e caracteres especiais.
                    $grupo_id = preg_replace('/[^a-zA-Z0-9\-]/', '', str_replace(' ', '-', strtolower($grupo)));

                    // Verifica se o grupo atual corresponde à página principal (grupo) na URL
                    $is_group_active = (isset($page) && $page === $grupo);
                    // Define a classe para o collapse: 'show' se for o grupo ativo, senão apenas 'collapse'
                    $collapse_class = $is_group_active ? 'collapse show' : 'collapse';
                    // Define o atributo aria-expanded para acessibilidade
                    $aria_expanded = $is_group_active ? 'true' : 'false';
                ?>
                <li class="nav-item mb-1">
                    <!-- Grupo clicável para expandir/ocultar (efeito accordion) -->
                    <a class="nav-link" data-toggle="collapse" href="#collapse-<?php echo $grupo_id; ?>" role="button" aria-expanded="<?php echo $aria_expanded; ?>" aria-controls="collapse-<?php echo $grupo_id; ?>" style="font-weight: bold; color: black;">
                        <?php echo $grupo; ?>
                    </a>
                    <div class="<?php echo $collapse_class; ?>" id="collapse-<?php echo $grupo_id; ?>" data-parent="#sidebarAccordion">
                        <ul class="nav flex-column ml-4">
                        <?php foreach ($itens as $titulo => $caminho): ?>
                            <?php
                                // Verifica se a subpágina atual corresponde à página e subpágina na URL
                                $is_subpage_active = (isset($page) && $page === $grupo && isset($subpage) && $subpage === $titulo);
                            ?>
                            <li class="nav-item">
                                <!-- Itens clicáveis -->
                                <a href="<?php echo $caminho; ?>" class="nav-link <?php echo $is_subpage_active ? 'active' : ''; ?>"><?php echo $titulo; ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    </div>
                </li>
            <?php else: ?>
                <!-- Caso contrário, exibe a página diretamente (se não for um grupo) -->
                <?php
                    // Verifica se a página direta atual corresponde à página na URL (e não há subpágina)
                    $is_page_active = (isset($page) && $page === $grupo && empty($subpage));
                ?>
                <li class="nav-item">
                    <a href="<?php echo $itens; ?>" class="nav-link <?php echo $is_page_active ? 'active' : ''; ?>" style="color: black;"><?php echo $grupo; ?></a>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ul>
</div>
