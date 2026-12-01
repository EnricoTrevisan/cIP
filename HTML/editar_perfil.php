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

$id_logado = $_SESSION['usuario_id'] ?? 0;

// Diretório para salvar os uploads
$diretorio_upload = "uploads/";
if (!is_dir($diretorio_upload)) {
    mkdir($diretorio_upload, 0755, true);
}

// Processa o Formulário de Edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. Atualizar Nome do Usuário
    if (isset($_POST['nome'])) {
        $novo_nome = trim($_POST['nome']);
        if (!empty($novo_nome)) {
            try {
                $stmt = $pdo->prepare("UPDATE usuarios SET nome = :nome WHERE id_usuarios = :id_logado");
                $stmt->bindValue(':nome', $novo_nome, PDO::PARAM_STR);
                $stmt->bindValue(':id_logado', $id_logado, PDO::PARAM_INT);
                $stmt->execute();
            } catch (PDOException $e) {
                // Tratamento de erro silencioso
            }
        }
    }

    // 2. Atualizar Descrição
    if (isset($_POST['descricao'])) {
        $nova_descricao = trim($_POST['descricao']);
        try {
            $stmt = $pdo->prepare("UPDATE usuarios SET descricao = :descricao WHERE id_usuarios = :id_logado");
            $stmt->bindValue(':descricao', $nova_descricao, PDO::PARAM_STR);
            $stmt->bindValue(':id_logado', $id_logado, PDO::PARAM_INT);
            $stmt->execute();
        } catch (PDOException $e) {
            // Tratamento de erro silencioso
        }
    }

    // 3. Upload da Foto de Perfil
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION));
        $extissoes_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($ext, $extissoes_permitidas)) {
            $nome_foto = "perfil_" . $id_logado . "_" . time() . "." . $ext;
            $caminho_foto = $diretorio_upload . $nome_foto;

            if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $caminho_foto)) {
                try {
                    $stmt = $pdo->prepare("UPDATE usuarios SET foto = :foto WHERE id_usuarios = :id_logado");
                    $stmt->bindValue(':foto', $caminho_foto, PDO::PARAM_STR);
                    $stmt->bindValue(':id_logado', $id_logado, PDO::PARAM_INT);
                    $stmt->execute();
                } catch (PDOException $e) {
                    // Tratamento de erro silencioso
                }
            }
        }
    }

    // 4. Upload do Banner
    if (isset($_FILES['foto_banner']) && $_FILES['foto_banner']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['foto_banner']['name'], PATHINFO_EXTENSION));
        $extissoes_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($ext, $extissoes_permitidas)) {
            $nome_banner = "banner_" . $id_logado . "_" . time() . "." . $ext;
            $caminho_banner = $diretorio_upload . $nome_banner;

            if (move_uploaded_file($_FILES['foto_banner']['tmp_name'], $caminho_banner)) {
                try {
                    $stmt = $pdo->prepare("UPDATE usuarios SET banner = :banner WHERE id_usuarios = :id_logado");
                    $stmt->bindValue(':banner', $caminho_banner, PDO::PARAM_STR);
                    $stmt->bindValue(':id_logado', $id_logado, PDO::PARAM_INT);
                    $stmt->execute();
                } catch (PDOException $e) {
                    // Tratamento de erro silencioso
                }
            }
        }
    }
}

// Busca os dados atualizados do Usuário Logado
$usuario_logado = null;
try {
    $stmt_logado = $pdo->prepare("SELECT * FROM usuarios WHERE id_usuarios = :id_logado");
    $stmt_logado->bindValue(':id_logado', $id_logado, PDO::PARAM_INT);
    $stmt_logado->execute();
    $usuario_logado = $stmt_logado->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Tratamento de erro silencioso
}

// Tratamento de campos padrão/fallback
$nome_usuario = $usuario_logado['nome'] ?? "Usuário";

$data_entrada = "19/05/2026";
if (!empty($usuario_logado['created_at'])) {
    $data_entrada = date('d/m/Y', strtotime($usuario_logado['created_at']));
} elseif (!empty($usuario_logado['data_cadastro'])) {
    $data_entrada = date('d/m/Y', strtotime($usuario_logado['data_cadastro']));
}

$descricao_atual = $usuario_logado['descricao'] ?? "Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec non est facilisis, eleifend lorem at, euismod nulla. Duis tortor sapien, congue et porttitor a, tincidunt nec orci. Vestibulum justo enim, vulputate ac ullamcorper quis, ornare non orci. Etiam et nisl ultricies, dapibus dui et, dapibus lacus.";
$foto_perfil = $usuario_logado['foto'] ?? null;
$foto_banner = $usuario_logado['banner'] ?? null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil - Editar</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background-color: #e9e9e9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        /* Container Principal do Card */
        .profile-card {
            width: 100%;
            max-width: 850px;
            background-color: #725339;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            position: relative;
            overflow: hidden;
            margin-top: 40px;
        }

        /* Topo / Banner */
        .card-header-top {
            background-color: #f0f0f0;
            height: 160px;
            position: relative;
            background-size: cover;
            background-position: center;
            border-top-left-radius: 20px;
            border-top-right-radius: 20px;
            border-bottom: 1px solid #ccc;
        }

        /* Botão/Ícone da Câmera para trocar Banner */
        .banner-upload-label {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            cursor: pointer;
            opacity: 0.6;
            transition: opacity 0.2s, transform 0.2s;
            background: rgba(255, 255, 255, 0.4);
            padding: 10px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .banner-upload-label:hover {
            opacity: 1;
            transform: translate(-50%, -50%) scale(1.1);
        }

        .camera-icon {
            width: 60px;
            height: 45px;
        }

        /* Container da Foto de Perfil */
        .avatar-container {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background-color: #d1c7bd;
            border: 6px solid #fff;
            position: absolute;
            top: 40px;
            left: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #4a341b;
            font-size: 70px;
            font-weight: bold;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            z-index: 10;
            overflow: hidden;
        }

        .avatar-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Ícone para trocar Foto de Perfil */
        .avatar-upload-label {
            position: absolute;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
            opacity: 0;
            cursor: pointer;
            transition: opacity 0.2s;
        }

        .avatar-container:hover .avatar-upload-label {
            opacity: 1;
        }

        /* Corpo do Card */
        .card-body {
            padding: 20px 40px 40px 40px;
            color: white;
        }

        /* Linha do Nome + Botão Voltar */
        .user-title-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-left: 190px;
            min-height: 50px;
        }

        .name-container {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-grow: 1;
        }

        .user-name-input {
            font-size: 45px;
            font-weight: 300;
            letter-spacing: 1px;
            color: white;
            background: transparent;
            border: 1px dashed transparent;
            outline: none;
            border-radius: 8px;
            padding: 2px 8px;
            width: 100%;
            max-width: 450px;
            transition: border-color 0.2s, background-color 0.2s;
        }

        .user-name-input.editable {
            background: rgba(0, 0, 0, 0.15);
            border-color: #fff;
        }

        .btn-edit-icon {
            cursor: pointer;
            font-size: 22px;
            opacity: 0.8;
            transition: opacity 0.2s;
            user-select: none;
        }

        .btn-edit-icon:hover {
            opacity: 1;
        }

        .back-btn {
            color: white;
            text-decoration: none;
            font-size: 30px;
            transition: transform 0.2s;
        }

        .back-btn:hover {
            transform: translateX(5px);
        }

        /* Badge Data de Entrada */
        .date-badge-container {
            margin-left: 190px;
            margin-top: -5px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
        }

        .date-badge {
            display: inline-flex;
            align-items: center;
            background-color: #3b2816;
            border-radius: 12px;
            overflow: hidden;
            font-size: 14px;
        }

        .date-label {
            background-color: #f0f0f0;
            color: #333;
            padding: 6px 14px;
            border-radius: 12px 0 0 12px;
            font-size: 13px;
            line-height: 1.1;
            text-align: center;
        }

        .date-value {
            color: white;
            padding: 6px 16px;
            font-weight: bold;
        }

        /* Seção de Descrição */
        .section-description {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .section-header-dark {
            background-color: #3b2816;
            padding: 6px 16px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            width: fit-content;
            cursor: pointer;
            user-select: none;
            transition: background 0.2s;
        }

        .section-header-dark:hover {
            background-color: #523921;
        }

        .section-header-dark h2 {
            font-size: 26px;
            font-weight: 300;
        }

        .description-textarea {
            width: 100%;
            height: 150px;
            background: transparent;
            border: 1px dashed transparent;
            color: #e0e0e0;
            font-size: 15px;
            line-height: 1.6;
            resize: vertical;
            outline: none;
            padding: 8px;
            border-radius: 8px;
            transition: border-color 0.2s, background-color 0.2s;
        }

        .description-textarea.editable {
            background: rgba(0, 0, 0, 0.15);
            border-color: #fff;
        }

        /* Botão Salvar */
        .btn-save-main {
            background-color: #3b2816;
            color: white;
            border: 1px solid #fff;
            padding: 10px 24px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            align-self: flex-start;
            transition: background 0.2s;
            display: none; /* Oculto por padrão */
        }

        .btn-save-main:hover {
            background-color: #523921;
        }

        /* Oculta inputs de arquivo padrão */
        input[type="file"] {
            display: none;
        }
    </style>
</head>
<body>

    <!-- Formulário Único -->
    <form method="POST" action="" enctype="multipart/form-data" class="profile-card">

        <!-- Topo / Banner -->
        <div class="card-header-top" style="<?php echo $foto_banner ? "background-image: url('".htmlspecialchars($foto_banner)."');" : ""; ?>">
            <label for="input-banner" class="banner-upload-label" title="Clique para alterar a imagem do banner">
                <svg class="camera-icon" viewBox="0 0 24 24" fill="none" stroke="#333" stroke-width="1.5">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>
            </label>
            <input type="file" name="foto_banner" id="input-banner" accept="image/*" onchange="this.form.submit()">
        </div>

        <!-- Foto de Perfil Sobreposta -->
        <div class="avatar-container">
            <?php if ($foto_perfil): ?>
                <img src="<?php echo htmlspecialchars($foto_perfil); ?>" alt="Perfil">
            <?php else: ?>
                <?php echo strtoupper(substr($nome_usuario, 0, 1)); ?>
            <?php endif; ?>

            <label for="input-perfil" class="avatar-upload-label" title="Clique para alterar sua foto">
                📷 Alterar
            </label>
            <input type="file" name="foto_perfil" id="input-perfil" accept="image/*" onchange="this.form.submit()">
        </div>

        <!-- Corpo do Card -->
        <div class="card-body">

            <!-- Linha do Nome e Voltar -->
            <div class="user-title-row">
                <div class="name-container">
                    <input type="text" name="nome" id="nome-input" class="user-name-input" value="<?php echo htmlspecialchars($nome_usuario); ?>" readonly required>
                    <span class="btn-edit-icon" id="btn-editar-nome" title="Clique para editar o nome">✏️</span>
                </div>
                <a href="encontrar-pessoas.php" class="back-btn" title="Voltar para Encontrar Pessoas">➔</a>
            </div>

            <!-- Badge Data de Entrada -->
            <div class="date-badge-container">
                <div class="date-badge">
                    <div class="date-label">Data de<br>entrada:</div>
                    <div class="date-value"><?php echo $data_entrada; ?></div>
                </div>
            </div>

            <!-- Seção de Descrição -->
            <div class="section-description">
                <div class="section-header-dark" id="btn-editar-descricao" title="Clique para editar a descrição">
                    <h2>Descrição</h2>
                    <span style="font-size: 18px;">✏️</span>
                </div>

                <textarea name="descricao" id="descricao-textarea" class="description-textarea" readonly placeholder="Escreva sua descrição aqui..."><?php echo htmlspecialchars($descricao_atual); ?></textarea>

                <button type="submit" id="btn-salvar-main" class="btn-save-main">Salvar Alterações</button>
            </div>

        </div>

    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Edição do Nome
            const btnEditarNome = document.getElementById('btn-editar-nome');
            const nomeInput = document.getElementById('nome-input');
            const btnSalvar = document.getElementById('btn-salvar-main');

            btnEditarNome.addEventListener('click', function() {
                nomeInput.removeAttribute('readonly');
                nomeInput.classList.add('editable');
                nomeInput.focus();
                btnSalvar.style.display = 'block';
            });

            // Edição da Descrição
            const btnEditarDescricao = document.getElementById('btn-editar-descricao');
            const textareaDescricao = document.getElementById('descricao-textarea');

            btnEditarDescricao.addEventListener('click', function() {
                textareaDescricao.removeAttribute('readonly');
                textareaDescricao.classList.add('editable');
                textareaDescricao.focus();
                btnSalvar.style.display = 'block';
            });
        });
    </script>
</body>
</html>