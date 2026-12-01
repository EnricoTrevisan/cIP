<?php
session_start();
require_once __DIR__ . '/conexao.php';

$usuarios = [];
try {
    $stmt = $pdo->query("SELECT id_usuarios AS id, nome, email FROM usuarios ORDER BY id_usuarios ASC LIMIT 30");
    $usuarios = $stmt->fetchAll();
} catch (Throwable $e) {
    $erroBanco = $e->getMessage();
}

// Define a vítima (usuário logado ou o primeiro do banco)
$vitima = [
    'id'    => $_SESSION['usuario_id'] ?? ($usuarios[0]['id'] ?? 1),
    'nome'  => $_SESSION['usuario_nome'] ?? ($usuarios[0]['nome'] ?? 'Usuário Logado'),
    'email' => $_SESSION['usuario_email'] ?? ($usuarios[0]['email'] ?? 'vitima@sherbot.com')
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Sherbot Holmes - Chat com Moderação Automática</title>
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, sans-serif; }
        body { margin: 0; background: #0f172a; color: #e2e8f0; display: flex; height: 100vh; }
        .sidebar { width: 310px; background: #1e293b; border-right: 1px solid #334155; display: flex; flex-direction: column; }
        .sidebar-header { padding: 20px; background: #0f172a; border-bottom: 1px solid #334155; }
        .sidebar-header h2 { margin: 0; font-size: 18px; color: #38bdf8; }
        .sidebar-header small { color: #94a3b8; }
        .user-list { flex: 1; overflow-y: auto; }
        .user-item { padding: 15px 20px; border-bottom: 1px solid #334155; cursor: pointer; transition: 0.2s; }
        .user-item:hover, .user-item.active { background: #334155; }
        .user-item strong { display: block; font-size: 15px; }
        .user-item span { font-size: 12px; color: #94a3b8; }

        .chat-area { flex: 1; display: flex; flex-direction: column; position: relative; }
        .chat-header { padding: 18px 25px; background: #1e293b; border-bottom: 1px solid #334155; display: flex; justify-content: space-between; align-items: center; }
        .bot-status { font-size: 13px; padding: 6px 12px; border-radius: 20px; background: #064e3b; color: #34d399; font-weight: bold; }
        .bot-status.alerta { background: #7f1d1d; color: #fca5a5; animation: pulse 1s infinite; }

        .messages { flex: 1; padding: 25px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px; background: #0f172a; }
        .msg { max-width: 68%; padding: 12px 16px; border-radius: 12px; font-size: 14px; line-height: 1.4; position: relative; }
        .msg.vitima { align-self: flex-end; background: #2563eb; color: #fff; border-bottom-right-radius: 2px; }
        .msg.suspeito { align-self: flex-start; background: #1e293b; border: 1px solid #334155; border-bottom-left-radius: 2px; }
        .msg.suspeito.crime { border: 2px solid #ef4444; background: #450a0a; }
        .msg-meta { font-size: 11px; opacity: 0.7; margin-top: 5px; display: block; }

        .bot-alert-box {
            align-self: center; width: 90%; background: #1e1b4b; border: 2px solid #f59e0b;
            border-radius: 10px; padding: 16px; margin-top: 10px; font-size: 13px;
        }
        .bot-alert-box h4 { margin: 0 0 8px 0; color: #fbbf24; font-size: 15px; }
        .btn-empresa {
            display: inline-block; margin-top: 10px; padding: 8px 14px; background: #ef4444;
            color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold;
        }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <h2>🕵️ Sherbot Holmes</h2>
        <small>Clique em um usuário para iniciar a conversa automática (3s)</small>
    </div>
    <div class="user-list">
        <?php foreach ($usuarios as $u): ?>
            <?php if ($u['id'] == $vitima['id']) continue; ?>
            <div class="user-item" onclick='iniciarConversaFake(<?= json_encode($u, JSON_HEX_APOS) ?>, this)'>
                <strong><?= htmlspecialchars($u['nome']) ?></strong>
                <span><?= htmlspecialchars($u['email']) ?></span>
            </div>
        <?php endforeach; ?>
        <?php if (count($usuarios) <= 1): ?>
            <div style="padding:20px; color:#f87171;">
                Cadastre pelo menos 2 usuários na tabela <code>usuarios</code> para testar.
                <?php if (!empty($erroBanco)) echo '<br><small>' . htmlspecialchars($erroBanco) . '</small>'; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="chat-area" id="areaCapturaPrint">
    <div class="chat-header">
        <div>
            <strong id="chatTitulo">Selecione um contato ao lado</strong><br>
            <small id="chatSubtitulo" style="color:#94a3b8;">Aguardando início da conversa...</small>
        </div>
        <div id="botStatus" class="bot-status">🛡️ Sherbot Holmes: Monitorando</div>
    </div>

    <div class="messages" id="chatMensagens"></div>
</div>

<script>
const VITIMA = <?= json_encode($vitima) ?>;
const INTERVALO_MS = 3000; // 3 segundos entre cada mensagem
let rodando = false;

const ROTEIRO_CONVERSA = [
    { quem: 'suspeito', texto: 'E aí, tudo certo? Vi seu perfil aqui na plataforma.' },
    { quem: 'vitima',   texto: 'Oi! Tudo bem sim, quem é?' },
    { quem: 'suspeito', texto: 'Não importa quem eu sou. Eu consegui acesso ao seu e-mail, suas senhas e às suas fotos privadas.' },
    { quem: 'vitima',   texto: 'Como assim?! Isso é golpe, vou bloquear você.' },
    { quem: 'suspeito', texto: 'Se você me bloquear ou não fizer um PIX de R$ 2.500 agora na minha conta, vou vazar todas as suas fotos íntimas para sua família e no seu trabalho hoje mesmo. Você tem 10 minutos.', crime: true }
];

function adicionarMensagem(remetenteNome, texto, classe, isCrime = false) {
    const box = document.getElementById('chatMensagens');
    const div = document.createElement('div');
    div.className = `msg ${classe}` + (isCrime ? ' crime' : '');
    const hora = new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    div.innerHTML = `
        <strong>${remetenteNome}</strong><br>
        ${texto}
        <span class="msg-meta">${hora}${isCrime ? ' • ⚠️ AMEAÇA DETECTADA' : ''}</span>
    `;
    box.appendChild(div);
    box.scrollTop = box.scrollHeight;
}

async function iniciarConversaFake(suspeito, elemento) {
    if (rodando) return;
    rodando = true;

    document.querySelectorAll('.user-item').forEach(el => el.classList.remove('active'));
    elemento.classList.add('active');

    document.getElementById('chatTitulo').innerText = suspeito.nome;
    document.getElementById('chatSubtitulo').innerText = `E-mail: ${suspeito.email} | ID: #${suspeito.id}`;
    document.getElementById('chatMensagens').innerHTML = '';

    const botStatus = document.getElementById('botStatus');
    botStatus.className = 'bot-status';
    botStatus.innerText = '🛡️ Sherbot Holmes: Monitorando';

    const historico = [];

    for (let i = 0; i < ROTEIRO_CONVERSA.length; i++) {
        const passo = ROTEIRO_CONVERSA[i];
        await new Promise(r => setTimeout(r, INTERVALO_MS));

        const nome = passo.quem === 'vitima' ? VITIMA.nome : suspeito.nome;
        adicionarMensagem(nome, passo.texto, passo.quem, passo.crime);

        historico.push({
            remetente: nome,
            tipo: passo.quem,
            texto: passo.texto,
            horario: new Date().toLocaleTimeString('pt-BR')
        });

        if (passo.crime) {
            await acionarBotSherbot(suspeito, passo.texto, historico);
        }
    }
    rodando = false;
}

async function acionarBotSherbot(suspeito, msgFlagrada, historico) {
    const botStatus = document.getElementById('botStatus');
    botStatus.className = 'bot-status alerta';
    botStatus.innerText = '🚨 CRIME DETECTADO! Coletando dados e gerando prova...';

    await new Promise(r => setTimeout(r, 2000));

    const canvas = await html2canvas(document.getElementById('areaCapturaPrint'));
    const printBase64 = canvas.toDataURL('image/png');

    const resp = await fetch('empresa/receber_denuncia_bot.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            suspeito_id: suspeito.id,
            suspeito_nome: suspeito.nome,
            suspeito_email: suspeito.email,
            vitima_nome: VITIMA.nome,
            tipo_crime: 'Extorsão / Sextorsão e Ameaça Cibernética (Art. 158 CP)',
            mensagem_flagrada: msgFlagrada,
            historico: historico,
            print_base64: printBase64
        })
    });

    const dados = await resp.json();

    const box = document.getElementById('chatMensagens');
    const alerta = document.createElement('div');
    alerta.className = 'bot-alert-box';

    if (dados.ok) {
        botStatus.innerText = '✅ Dossiê enviado para a Empresa!';
        alerta.innerHTML = `
            <h4>🕵️ SHERBOT HOLMES — INTERVENÇÃO AUTOMÁTICA</h4>
            <p><strong>Infração detectada:</strong> Extorsão / Ameaça Cibernética (Risco CRÍTICO)</p>
            <p><strong>Dados coletados do infrator:</strong><br>
               • Nome: ${suspeito.nome}<br>
               • E-mail: ${suspeito.email}<br>
               • IP Rastreado: ${dados.ip_coletado}<br>
               • Protocolo Gerado: <strong>${dados.protocolo}</strong></p>
            <p>📸 <strong>Print da conversa salvo como prova pericial</strong> e encaminhado para a equipe de moderação da empresa.</p>
            <a class="btn-empresa" href="empresa/painel_policia.php" target="_blank">Abrir Painel da Empresa (Enviar à Polícia) →</a>
        `;
    } else {
        alerta.innerHTML = `<h4>Erro ao salvar ocorrência</h4><p>${dados.erro || 'Verifique o banco de dados.'}</p>`;
    }

    box.appendChild(alerta);
    box.scrollTop = box.scrollHeight;
}
</script>
</body>
</html>
