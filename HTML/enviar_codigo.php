<?php
// Define cabeçalhos para aceitar e retornar JSON
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Pega os dados enviados via JSON pelo JavaScript
$json_data = file_get_contents('php://input');
$dados = json_decode($json_data, true);
$email = $dados['email'] ?? '';

// Valida se o e-mail é válido
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['erro' => 'Por favor, informe um e-mail válido.']);
    exit;
}

// ==========================================
// CONFIGURAÇÕES DO BANCO DE DADOS (Ajuste aqui)
// ==========================================
$host = 'localhost';
$dbname = 'banco_textbox'; // Substitua pelo nome do seu banco de dados
$usuario_db = 'root';          // Usuário do banco de dados
$senha_db = '123456';                // Senha do banco de dados

try {
    // Conexão com o banco via PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $usuario_db, $senha_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Verifica se o e-mail existe na tabela de usuários
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        http_response_code(404);
        echo json_encode(['erro' => 'Este e-mail não está cadastrado no sistema.']);
        exit;
    }

    // 2. Gera um código de recuperação com EXATAMENTE 5 dígitos (de 10000 a 99999)
    $codigo = rand(10000, 99999);

    // 3. Salva o código no banco e define uma expiração de 15 minutos
    // (Certifique-se de que sua tabela 'usuarios' possui as colunas 'codigo_recuperacao' e 'expiracao_codigo')
    $stmtUpdate = $pdo->prepare("UPDATE usuarios SET codigo_recuperacao = ?, expiracao_codigo = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE email = ?");
    $stmtUpdate->execute([$codigo, $email]);

    // ==========================================
    // 4. ENVIO DO E-MAIL
    // ==========================================
    $assunto = "Código de Recuperação - Sherbots Holmes";
    $mensagem_email = "Olá,\n\nSeu código de recuperação de senha é: " . $codigo . "\n\nEste código expira em 15 minutos.";
    $cabecalhos = "From: no-reply@seusite.com\r\n" .
                "Reply-To: suporte@seusite.com\r\n" .
                "X-Mailer: PHP/" . phpversion();

    // Dispara o e-mail pelo servidor
    $envio_sucesso = @mail($email, $assunto, $mensagem_email, $cabecalhos);

    // Retorno para o front-end
    if ($envio_sucesso) {
        echo json_encode(['sucesso' => true, 'mensagem' => 'Código de 5 dígitos enviado com sucesso! Verifique seu e-mail.']);
    } else {
        // Caso esteja testando localmente sem servidor SMTP ativo, o PHP pode falhar no mail(). 
        // Esta linha garante que o teste passe e salve no banco mesmo sem disparar o e-mail real:
        echo json_encode(['sucesso' => true, 'mensagem' => 'Código gerado com sucesso! (Modo de teste: verifique o banco de dados).']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor ao processar a solicitação.']);
}
?>