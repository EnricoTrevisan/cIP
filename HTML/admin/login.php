<?php
require_once __DIR__ . '/_auth.php';
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = $pdo->prepare("SELECT * FROM administradores WHERE email = :e");
    $st->execute([':e' => trim($_POST['email'] ?? '')]);
    $a = $st->fetch();
    if ($a && password_verify($_POST['senha'] ?? '', $a['senha'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $a['id_admin'];
        $_SESSION['admin_nome'] = $a['nome'];
        header('Location: index.php'); exit;
    }
    $erro = 'E-mail ou senha inválidos.';
}
?><!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin - Sherbot Holmes</title><link rel="stylesheet" href="../../assets/admin.css"></head><body>
<div class="login card"><h2>Painel de Moderação</h2>
<?php if ($erro): ?><p style="color:#dc2626"><?= h($erro) ?></p><?php endif; ?>
<form method="post"><label>E-mail</label><input type="email" name="email" required>
<label>Senha</label><input type="password" name="senha" required><br><br><button>Entrar</button></form></div></body></html>
