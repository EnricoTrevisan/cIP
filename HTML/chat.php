<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { header("Location: login.php"); exit; }
require_once 'conexao.php';

$idOutro = (int) ($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT id_usuarios, nome, email, foto FROM usuarios WHERE id_usuarios = :id AND id_usuarios <> :eu");
$st->execute([':id' => $idOutro, ':eu' => (int) $_SESSION['usuario_id']]);
$outro = $st->fetch();
if (!$outro) { header("Location: encontrar-pessoas.php"); exit; }

$foto = '../imgs/pessoal.jpg';
if (!empty($outro['foto'])) {
    $foto = (strpos($outro['foto'], '/') !== false) ? $outro['foto'] : '../imgs/' . $outro['foto'];
}

$vitimaNome = $_SESSION['usuario_nome'] ?? 'Usuário Logado';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Chat Interface</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/chat.css">
  <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
</head>
<body>

  <div class="chat-container" id="chatContainer"
       data-outro-id="<?php echo (int) $outro['id_usuarios']; ?>"
       data-outro-nome="<?php echo htmlspecialchars($outro['nome'], ENT_QUOTES, 'UTF-8'); ?>"
       data-outro-email="<?php echo htmlspecialchars($outro['email'] ?? 'nao_informado@email.com', ENT_QUOTES, 'UTF-8'); ?>"
       data-vitima-nome="<?php echo htmlspecialchars($vitimaNome, ENT_QUOTES, 'UTF-8'); ?>">
    <header class="chat-header">
      <div class="header-left">
        <a href="encontrar-pessoas.php" class="back-btn"><i class="fa-solid fa-arrow-left"></i></a>
        <img src="<?php echo htmlspecialchars($foto); ?>" alt="Foto de Perfil" class="profile-pic">
        <h1 class="user-name"><?php echo htmlspecialchars($outro['nome']); ?></h1>
      </div>
      <div class="header-right">
        <span class="bot-badge" id="botStatus">
          <i class="fa-solid fa-shield-halved"></i> Sherbot Holmes: Monitorando
        </span>
        <button class="report-btn" id="reportBtn">
          Denunciar <i class="fa-solid fa-triangle-exclamation"></i>
        </button>
      </div>
    </header>

    <main class="chat-body" id="chatBody"></main>

    <footer class="chat-footer">
      <form class="input-wrapper" id="chatForm">
        <input type="text" id="messageInput" placeholder="Digite uma mensagem..." autocomplete="off" maxlength="2000">
        <div class="input-actions">
          <button type="button" class="attach-btn"><i class="fa-solid fa-link"></i></button>
          <button type="submit" class="send-btn"><i class="fa-solid fa-arrow-right"></i></button>
        </div>
      </form>
    </footer>
  </div>

  <script src="../js/chat.js"></script>
</body>
</html>
