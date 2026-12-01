<?php
session_start();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Login</title>
  <link rel="stylesheet" href="../assets/style2.css">
</head>
<body>

  <div class="container">
    <!-- Silhueta (Esquerda) -->
    <img src="../imgs/logo.png" class="silhueta" alt="Silhueta">

    <!-- Logo (Canto Inferior) -->
    <img src="../imgs/logo2.png.png" class="logo2" alt="Logo">

    <div class="caixa-login">
      <h1>LOGIN</h1>

      <!-- Exibe mensagem de erro se houver -->
      <?php if (isset($_SESSION['erro'])): ?>
          <p style="color: red; text-align: center; font-size: 14px; margin-bottom: 15px;">
              <?php 
                  echo $_SESSION['erro']; 
                  unset($_SESSION['erro']); // Limpa a mensagem após exibir
              ?>
          </p>
      <?php endif; ?>

      <!-- O action aponta para o arquivo PHP que valida os dados -->
      <form action="processar_login.php" method="POST">
        <input type="email" name="email" placeholder="EMAIL" required>
        <input type="password" name="senha" placeholder="SENHA" required>
        
        <a href="recuperar.html" class="link">ESQUECEU SUA SENHA?</a>

        <button type="submit">ENTRAR</button>

        <a href="cadastro.html" class="link">CADASTRAR</a>
      </form>

    </div>
  </div>

</body>
</html>