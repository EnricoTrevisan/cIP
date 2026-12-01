<?php
require_once __DIR__ . '/../conexao.php';

$mensagemSucesso = '';
$ocorrencias = [];

if (isset($pdo) && $pdo instanceof PDO) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tcc_ocorrencias (
            id INT AUTO_INCREMENT PRIMARY KEY,
            protocolo VARCHAR(40) NOT NULL,
            suspeito_id INT NULL,
            suspeito_nome VARCHAR(150) NOT NULL,
            suspeito_email VARCHAR(150) NOT NULL,
            vitima_nome VARCHAR(150) NOT NULL,
            ip_address VARCHAR(60) NOT NULL,
            user_agent VARCHAR(255) NOT NULL,
            tipo_crime VARCHAR(120) NOT NULL,
            nivel_risco VARCHAR(30) DEFAULT 'CRÍTICO',
            mensagem_flagrada TEXT NOT NULL,
            historico_json LONGTEXT NOT NULL,
            caminho_print VARCHAR(255) NOT NULL,
            status_policia ENUM('PENDENTE', 'ENVIADO_POLICIA') DEFAULT 'PENDENTE',
            data_ocorrencia DATETIME DEFAULT CURRENT_TIMESTAMP,
            data_envio_policia DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_policia_id'])) {
        $id = (int)$_POST['enviar_policia_id'];
        $stmt = $pdo->prepare("UPDATE tcc_ocorrencias SET status_policia = 'ENVIADO_POLICIA', data_envio_policia = NOW() WHERE id = ?");
        if ($stmt->execute([$id])) {
            $mensagemSucesso = "Dossiê #$id encaminhado oficialmente às autoridades policiais com todas as provas anexadas.";
        }
    }

    $stmt = $pdo->query("SELECT * FROM tcc_ocorrencias ORDER BY id DESC");
    $ocorrencias = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
} else {
    $db = $conn ?? $conexao ?? null;
    if ($db) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_policia_id'])) {
            $id = (int)$_POST['enviar_policia_id'];
            $stmt = $db->prepare("UPDATE tcc_ocorrencias SET status_policia = 'ENVIADO_POLICIA', data_envio_policia = NOW() WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $mensagemSucesso = "Dossiê #$id encaminhado oficialmente às autoridades policiais com todas as provas anexadas.";
            }
        }
        $res = $db->query("SELECT * FROM tcc_ocorrencias ORDER BY id DESC");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $ocorrencias[] = $row;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sherbot Holmes — Painel Corporativo de Provas</title>
    <style>
        @font-face {
            font-family: 'Atlantic Cruise';
            src: url('../../fonts/AtlanticCruise.ttf') format('truetype');
        }
        @font-face {
            font-family: 'MADE Tommy Soft';
            src: url('../../fonts/MADETommySoft.ttf') format('truetype');
        }

        :root {
            --bg-externo: #dcd7d0;
            --marrom-borda: #826143;
            --marrom-fundo: #44311c;
            --marrom-escuro: #322313;
            --bege-faixa: #b38b61;
            --cinza-card-claro: #8c8c8c;
            --cinza-card-escuro: #4a4a4a;
            --cinza-modal: #b8b8b8;
            --btn-escuro: #3d3d3d;
            --texto-claro: #f5f2ed;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background-color: var(--bg-externo);
            font-family: 'MADE Tommy Soft', 'Segoe UI', Tahoma, sans-serif;
            min-height: 100vh;
            padding: 28px;
            color: var(--texto-claro);
        }

        /* Moldura Principal igual ao mockup */
        .app-frame {
            max-width: 1220px;
            margin: 0 auto;
            background-color: var(--marrom-fundo);
            border: 14px solid var(--marrom-borda);
            border-radius: 18px;
            padding: 26px 32px 36px;
            box-shadow: 0 12px 30px rgba(30, 20, 10, 0.28);
            position: relative;
        }

        /* Cabeçalho superior estilo faixa bege + logo + botão Voltar */
        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 28px;
            flex-wrap: wrap;
        }

        .title-ribbon {
            background-color: var(--bege-faixa);
            color: #ffffff;
            padding: 10px 28px 10px 24px;
            border-radius: 8px 24px 24px 8px;
            display: flex;
            align-items: center;
            gap: 24px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.22);
        }

        .title-ribbon h1 {
            font-family: 'Atlantic Cruise', 'Segoe UI', sans-serif;
            font-size: 32px;
            font-weight: 400;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin: 0;
        }

        .brand-mini {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(50, 35, 19, 0.22);
            padding: 5px 12px;
            border-radius: 14px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: #2b1d0e;
        }

        .brand-mini img {
            height: 28px;
            width: auto;
        }

        .btn-voltar {
            background-color: var(--bege-faixa);
            color: #ffffff;
            text-decoration: none;
            padding: 10px 32px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.22);
            transition: transform 0.15s ease, background-color 0.2s ease;
        }

        .btn-voltar:hover {
            background-color: #9e774f;
            transform: translateY(-1px);
        }

        /* Bloco de Caso / Dossiê */
        .case-wrapper {
            background-color: var(--marrom-escuro);
            border: 2px solid var(--marrom-borda);
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 28px;
        }

        .case-banner {
            background-color: var(--bege-faixa);
            color: #ffffff;
            text-align: center;
            padding: 10px 20px;
            border-radius: 6px;
            font-family: 'Atlantic Cruise', 'Segoe UI', sans-serif;
            font-size: 22px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 22px;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.2);
        }

        /* Grade 2x2 de Provas inspirada na primeira tela do mockup */
        .provas-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 24px;
        }

        @media (max-width: 860px) {
            .provas-grid {
                grid-template-columns: 1fr;
            }
        }

        .prova-box {
            border-radius: 10px;
            padding: 20px 22px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 210px;
        }

        .prova-box.claro {
            background-color: var(--cinza-card-claro);
            color: #ffffff;
        }

        .prova-box.escuro {
            background-color: var(--cinza-card-escuro);
            color: #f1f1f1;
        }

        .prova-box h3 {
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.9;
            margin-bottom: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.22);
            padding-bottom: 6px;
        }

        .prova-box p {
            font-size: 14px;
            line-height: 1.55;
            margin-bottom: 6px;
            word-break: break-word;
        }

        .ip-destaque {
            display: inline-block;
            background: rgba(0, 0, 0, 0.35);
            padding: 3px 10px;
            border-radius: 6px;
            font-family: Consolas, monospace;
            font-weight: 700;
            color: #ffe0a3;
        }

        .msg-crime-texto {
            background: rgba(127, 29, 29, 0.45);
            border-left: 4px solid #fca5a5;
            padding: 10px 12px;
            border-radius: 6px;
            font-style: italic;
            font-size: 14px;
        }

        .print-thumb {
            width: 100%;
            max-height: 220px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid rgba(255, 255, 255, 0.4);
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .print-thumb:hover {
            transform: scale(1.02);
        }

        .link-print {
            display: inline-block;
            margin-top: 8px;
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
            text-decoration: underline;
        }

        /* Área de Ação Inferior ("Enviar para Departamento Policial") */
        .action-footer {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            padding-top: 8px;
        }

        .btn-enviar-policia {
            background-color: var(--marrom-borda);
            border: 2px solid var(--bege-faixa);
            color: #ffffff;
            padding: 13px 44px;
            border-radius: 10px;
            font-family: 'Atlantic Cruise', 'Segoe UI', sans-serif;
            font-size: 20px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            cursor: pointer;
            box-shadow: 0 5px 14px rgba(0, 0, 0, 0.3);
            transition: all 0.2s ease;
        }

        .btn-enviar-policia:hover {
            background-color: var(--bege-faixa);
            transform: translateY(-2px);
        }

        .btn-enviar-policia:disabled {
            background-color: var(--cinza-card-escuro);
            border-color: #6b6b6b;
            color: #cccccc;
            cursor: default;
            transform: none;
        }

        /* Modal "DENUNCIA ENVIADA COM SUCESSO!" igual ao 2º quadro do mockup */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(34, 22, 11, 0.72);
            backdrop-filter: blur(5px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            padding: 20px;
        }

        .modal-card {
            background-color: #dcdcdc;
            width: 100%;
            max-width: 440px;
            border-radius: 14px;
            padding: 32px 28px;
            text-align: center;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.45);
            position: relative;
        }

        .modal-logo {
            width: 72px;
            height: auto;
            margin-bottom: 14px;
        }

        .modal-inner-box {
            background-color: var(--cinza-modal);
            border-radius: 10px;
            padding: 22px 18px;
            color: #2b2623;
        }

        .modal-inner-box h2 {
            font-family: 'Atlantic Cruise', 'Segoe UI', sans-serif;
            font-size: 24px;
            font-weight: 400;
            letter-spacing: 1px;
            margin-bottom: 8px;
            color: #1f1b18;
        }

        .modal-inner-box p {
            font-size: 13px;
            color: #3a3430;
            margin-bottom: 18px;
        }

        .btn-fechar-modal {
            background-color: var(--btn-escuro);
            color: #ffffff;
            border: none;
            padding: 10px 42px;
            border-radius: 8px;
            font-family: 'Atlantic Cruise', 'Segoe UI', sans-serif;
            font-size: 18px;
            letter-spacing: 1px;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .btn-fechar-modal:hover {
            background-color: #242424;
        }

        .empty-msg {
            text-align: center;
            padding: 48px 20px;
            background: var(--marrom-escuro);
            border-radius: 12px;
            color: #d6cbbd;
        }
    </style>
</head>
<body>

<?php if ($mensagemSucesso): ?>
<div class="modal-overlay" id="modalSucesso">
    <div class="modal-card">
        <img src="../../imgs/logo.png" alt="Sherbot Holmes" class="modal-logo" onerror="this.style.display='none'">
        <div class="modal-inner-box">
            <h2>DENÚNCIA ENVIADA COM SUCESSO!</h2>
            <p><?= htmlspecialchars($mensagemSucesso) ?></p>
            <button type="button" class="btn-fechar-modal" onclick="document.getElementById('modalSucesso').style.display='none'">FECHAR</button>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="app-frame">
    <header class="top-bar">
        <div class="title-ribbon">
            <h1>PROVAS</h1>
            <div class="brand-mini">
                <img src="../../imgs/logo.png" alt="Logo" onerror="this.style.display='none'">
                <span>Sherbot Holmes</span>
            </div>
        </div>
        <a href="../encontrar-pessoas.php" class="btn-voltar">Voltar</a>
    </header>

    <?php if (empty($ocorrencias)): ?>
        <div class="empty-msg">
            <h3>Nenhuma prova coletada ainda</h3>
            <p style="margin-top:8px;">Inicie a conversa no chat para o Sherbot Holmes detectar a infração, coletar os dados e gerar o print automaticamente.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($ocorrencias as $oc): ?>
        <section class="case-wrapper">
            <div class="case-banner">
                DENÚNCIA DO PERFIL DE: <?= htmlspecialchars(mb_strtoupper($oc['suspeito_nome'])) ?> &nbsp;|&nbsp; PROTOCOLO: <?= htmlspecialchars($oc['protocolo']) ?>
            </div>

            <div class="provas-grid">
                <!-- Card 1 (Cinza Claro): Identificação do Infrator -->
                <div class="prova-box claro">
                    <div>
                        <h3>01. Identificação do Suspeito</h3>
                        <p><strong>Nome Cadastrado:</strong> <?= htmlspecialchars($oc['suspeito_nome']) ?></p>
                        <p><strong>E-mail:</strong> <?= htmlspecialchars($oc['suspeito_email']) ?></p>
                        <p><strong>Vítima:</strong> <?= htmlspecialchars($oc['vitima_nome']) ?></p>
                        <p><strong>Data/Hora:</strong> <?= date('d/m/Y \à\s H:i:s', strtotime($oc['data_ocorrencia'])) ?></p>
                    </div>
                </div>

                <!-- Card 2 (Cinza Escuro): Rastreamento de Rede e Dispositivo -->
                <div class="prova-box escuro">
                    <div>
                        <h3>02. Rastreamento de IP e Dispositivo</h3>
                        <p><strong>Endereço IP Coletado:</strong><br><span class="ip-destaque"><?= htmlspecialchars($oc['ip_address']) ?></span></p>
                        <p style="margin-top:10px;"><strong>Navegador / Sistema:</strong><br><span style="font-size:12px; opacity:0.9;"><?= htmlspecialchars($oc['user_agent']) ?></span></p>
                    </div>
                </div>

                <!-- Card 3 (Cinza Escuro): Tipificação e Mensagem Flagrada -->
                <div class="prova-box escuro">
                    <div>
                        <h3>03. Tipificação Criminal (Análise do Bot)</h3>
                        <p><strong>Infração:</strong> <?= htmlspecialchars($oc['tipo_crime']) ?></p>
                        <p style="margin-top:8px;"><strong>Mensagem Flagrada:</strong></p>
                        <div class="msg-crime-texto">"<?= htmlspecialchars($oc['mensagem_flagrada']) ?>"</div>
                    </div>
                </div>

                <!-- Card 4 (Cinza Claro): Print da Prova Coletada -->
                <div class="prova-box claro">
                    <div>
                        <h3>04. Evidência Digital (Print da Conversa)</h3>
                        <?php if (!empty($oc['caminho_print'])): ?>
                            <a href="<?= htmlspecialchars($oc['caminho_print']) ?>" target="_blank" title="Clique para ampliar o print">
                                <img src="<?= htmlspecialchars($oc['caminho_print']) ?>" alt="Print da conversa" class="print-thumb">
                            </a>
                            <a href="<?= htmlspecialchars($oc['caminho_print']) ?>" target="_blank" class="link-print">Abrir print em tamanho real ↗</a>
                        <?php else: ?>
                            <p>Print não disponível.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="action-footer">
                <form method="POST">
                    <input type="hidden" name="enviar_policia_id" value="<?= (int)$oc['id'] ?>">
                    <?php if ($oc['status_policia'] === 'ENVIADO_POLICIA'): ?>
                        <button type="button" class="btn-enviar-policia" disabled>
                            ✓ ENVIADO PARA DEPARTAMENTO POLICIAL (<?= date('d/m/Y H:i', strtotime($oc['data_envio_policia'])) ?>)
                        </button>
                    <?php else: ?>
                        <button type="submit" class="btn-enviar-policia">
                            ENVIAR PARA DEPARTAMENTO POLICIAL
                        </button>
                    <?php endif; ?>
                </form>
            </div>
        </section>
    <?php endforeach; ?>
</div>

</body>
</html>
