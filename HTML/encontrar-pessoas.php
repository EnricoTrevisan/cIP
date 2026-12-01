<?php
// Exibe erros em desenvolvimento
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Protege a página para apenas usuários logados
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// Inclui a conexão PDO
require_once 'conexao.php';

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pageTitle = "ENCONTRAR NOVAS PESSOAS";
$id_logado = $_SESSION['usuario_id'] ?? 0;

// Busca os dados do Usuário Logado (nome e foto)
$usuario_logado = null;
try {
    $stmt_logado = $pdo->prepare("SELECT nome, foto FROM usuarios WHERE id_usuarios = :id_logado");
    $stmt_logado->bindValue(':id_logado', $id_logado, PDO::PARAM_INT);
    $stmt_logado->execute();
    $usuario_logado = $stmt_logado->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Mantém fallback se falhar
}

// Lógica de Pesquisa
$termo_pesquisa = "";
if (isset($_GET['pesquisa']) && !empty(trim($_GET['pesquisa']))) {
    $termo_pesquisa = trim($_GET['pesquisa']);
}

$usuarios = [];
$erro_busca = null;

try {
    if (!empty($termo_pesquisa)) {
        $sql = "SELECT id_usuarios, nome, foto, descricao FROM usuarios WHERE id_usuarios != :id_logado AND nome LIKE :pesquisa ORDER BY nome ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':id_logado', $id_logado, PDO::PARAM_INT);
        $stmt->bindValue(':pesquisa', '%' . $termo_pesquisa . '%', PDO::PARAM_STR);
    } else {
        $sql = "SELECT id_usuarios, nome, foto, descricao FROM usuarios WHERE id_usuarios != :id_logado ORDER BY nome ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':id_logado', $id_logado, PDO::PARAM_INT);
    }

    $stmt->execute();
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $erro_busca = "Erro na consulta: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="../assets/encontrar.css">
</head>
<body>

<!-- Conteúdo Principal Esquerdo -->
<div class="main-content">

    <div class="top-bar">
        <!-- Título -->
        <div class="title-badge">
            ENCONTRAR
            <small>NOVAS<br>PESSOAS</small>
        </div>

        <!-- Perfil do Usuário Logado (Mostra Foto ou Inicial) -->
        <a href="editar_perfil.php" class="profile-logado" title="Clique para editar seu perfil">
            <?php if (!empty($usuario_logado['foto'])): ?>
                <img src="<?php echo htmlspecialchars($usuario_logado['foto']); ?>" alt="Meu Perfil">
            <?php else: ?>
                <?php echo strtoupper(substr($usuario_logado['nome'] ?? 'U', 0, 1)); ?>
            <?php endif; ?>
        </a>
    </div>

    <!-- Mensagem de Erro -->
    <?php if (isset($_SESSION['erro'])): ?>
        <p style="color: red; margin-bottom: 15px;">
            <?php
                echo $_SESSION['erro'];
                unset($_SESSION['erro']);
            ?>
        </p>
    <?php endif; ?>

    <!-- Lista de Cards -->
    <div class="cards-list">
        <?php if (!empty($usuarios)): ?>
            <?php foreach ($usuarios as $usuario): ?>
                <?php
                    // Foto: se já vier com pasta (ex.: uploads/foto.jpg) usa como está; senão busca em ../imgs/
                    $foto_card = '';
                    if (!empty($usuario['foto'])) {
                        $foto_card = (strpos($usuario['foto'], '/') !== false)
                            ? $usuario['foto']
                            : '../imgs/' . $usuario['foto'];
                    }
                ?>
                <div class="card-user" role="button" tabindex="0"
                     data-nome="<?php echo htmlspecialchars($usuario['nome']); ?>"
                     data-foto="<?php echo htmlspecialchars($foto_card); ?>"
                     data-descricao="<?php echo htmlspecialchars($usuario['descricao'] ?? ''); ?>"
                     data-chat="chat.php?id=<?php echo htmlspecialchars($usuario['id_usuarios'] ?? ''); ?>">

                    <div class="card-avatar">
                        <?php if ($foto_card !== ''): ?>
                            <img src="<?php echo htmlspecialchars($foto_card); ?>" alt="Foto">
                        <?php else: ?>
                            <?php echo strtoupper(substr($usuario['nome'] ?? 'U', 0, 1)); ?>
                        <?php endif; ?>
                    </div>

                    <span class="card-name"><?php echo htmlspecialchars($usuario['nome']); ?></span>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="sem-resultado">Nenhum usuário encontrado.</p>
        <?php endif; ?>
    </div>

</div> <!-- Fecha a main-content -->

<!-- Barra Lateral Direita (Pesquisa + Detalhe do perfil) -->
<div class="sidebar">
    <form action="" method="GET">
        <input type="text" name="pesquisa" class="search-input" value="<?php echo htmlspecialchars($termo_pesquisa ?? ''); ?>" placeholder="Pesquise aqui..." onchange="this.form.submit()">
        <?php if (!empty($termo_pesquisa)): ?>
            <a href="?" class="clear-link">Limpar filtro</a>
        <?php endif; ?>
    </form>

    <p id="detalhe-vazio" class="detalhe-vazio">Clique em uma pessoa para ver a descrição.</p>

    <section id="detalhe" class="detalhe" hidden>
        <div id="detalhe-avatar" class="detalhe-avatar"></div>
        <h2 id="detalhe-nome" class="detalhe-nome"></h2>
        <p id="detalhe-descricao" class="detalhe-descricao"></p>
        <a id="detalhe-conversar" class="btn-conversar" href="#">Conversar</a>
    </section>
</div>

<script src="../js/encontrar.js"></script>
</body>
</html>