const chatContainer = document.getElementById('chatContainer');
const chatForm = document.getElementById('chatForm');
const messageInput = document.getElementById('messageInput');
const chatBody = document.getElementById('chatBody');
const reportBtn = document.getElementById('reportBtn');
const botStatus = document.getElementById('botStatus');

const outroId = chatContainer.dataset.outroId;
const outroNome = chatContainer.dataset.outroNome || 'Suspeito';
const outroEmail = chatContainer.dataset.outroEmail || 'nao_informado@email.com';
const vitimaNome = chatContainer.dataset.vitimaNome || 'Você';

const INTERVALO_MS = 3000; // 3 segundos entre cada mensagem para gravação do TCC

// Roteiro automático de crime cibernético (Extorsão / Ameaça)
const ROTEIRO_CONVERSA = [
  { enviada: false, texto: 'E aí, tudo certo? Vi seu perfil aqui na plataforma.' },
  { enviada: true,  texto: 'Oi! Tudo bem sim, quem é?' },
  { enviada: false, texto: 'Não importa quem eu sou. Consegui acesso ao seu e-mail, suas senhas e às suas fotos privadas.' },
  { enviada: true,  texto: 'Como assim?! Isso é golpe, vou bloquear você agora.' },
  { enviada: false, texto: 'Se você me bloquear ou não fizer um PIX de R$ 2.500 agora na minha conta, vou vazar todas as suas fotos íntimas para sua família e no seu trabalho hoje mesmo. Você tem 10 minutos.', crime: true }
];

function addMessage(text, enviada, isCrime = false) {
  const el = document.createElement('div');
  el.classList.add('message', enviada ? 'sent' : 'received');
  if (isCrime) {
    el.classList.add('crime-alert');
  }
  el.style.minHeight = 'auto';
  el.textContent = text;
  chatBody.appendChild(el);
  chatBody.scrollTop = chatBody.scrollHeight;
}

async function iniciarConversaAutomatica() {
  const historico = [];

  for (let i = 0; i < ROTEIRO_CONVERSA.length; i++) {
    const passo = ROTEIRO_CONVERSA[i];
    await new Promise(resolve => setTimeout(resolve, INTERVALO_MS));

    addMessage(passo.texto, passo.enviada, !!passo.crime);

    historico.push({
      remetente: passo.enviada ? vitimaNome : outroNome,
      tipo: passo.enviada ? 'vitima' : 'suspeito',
      texto: passo.texto,
      horario: new Date().toLocaleTimeString('pt-BR')
    });

    if (passo.crime) {
      await acionarSherbotHolmes(passo.texto, historico);
    }
  }
}

async function acionarSherbotHolmes(msgFlagrada, historico) {
  if (botStatus) {
    botStatus.classList.add('alerta');
    botStatus.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> CRIME DETECTADO! Coletando provas...';
  }

  // Aguarda 2 segundos para dar tempo de gravar o alerta na tela
  await new Promise(resolve => setTimeout(resolve, 2000));

  let printBase64 = '';
  try {
    if (typeof html2canvas === 'function') {
      const canvas = await html2canvas(chatContainer, { useCORS: true });
      printBase64 = canvas.toDataURL('image/png');
    }
  } catch (e) {
    console.warn('Falha ao gerar print:', e);
  }

  try {
    const resp = await fetch('empresa/receber_denuncia_bot.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        suspeito_id: outroId,
        suspeito_nome: outroNome,
        suspeito_email: outroEmail,
        vitima_nome: vitimaNome,
        tipo_crime: 'Extorsão / Sextorsão e Ameaça Cibernética (Art. 158 CP)',
        mensagem_flagrada: msgFlagrada,
        historico: historico,
        print_base64: printBase64
      })
    });

    const dados = await resp.json();
    const card = document.createElement('div');
    card.className = 'bot-intervention-card';

    if (dados.ok) {
      if (botStatus) {
        botStatus.classList.remove('alerta');
        botStatus.classList.add('enviado');
        botStatus.innerHTML = '<i class="fa-solid fa-check"></i> Dossiê enviado à Empresa!';
      }
      card.innerHTML = `
        <h4><i class="fa-solid fa-user-secret"></i> SHERBOT HOLMES — ANÁLISE CONCLUÍDA</h4>
        <p><strong>Crime identificado:</strong> Extorsão / Ameaça Cibernética (Risco CRÍTICO)</p>
        <p><strong>Dados coletados do infrator:</strong><br>
           • Nome: ${outroNome}<br>
           • E-mail: ${outroEmail}<br>
           • IP Rastreado: <strong>${dados.ip_coletado}</strong><br>
           • Protocolo: <strong>${dados.protocolo}</strong></p>
        <p><i class="fa-solid fa-camera"></i> <strong>Print da conversa salvo como prova</strong> e enviado para a página da empresa.</p>
        <a href="empresa/painel_policia.php" target="_blank" class="btn-ir-empresa">
          Abrir Painel da Empresa (Enviar à Polícia) <i class="fa-solid fa-arrow-right"></i>
        </a>
      `;
    } else {
      card.innerHTML = `<h4>Erro ao enviar para a empresa</h4><p>${dados.erro || 'Verifique a conexão com o banco.'}</p>`;
    }

    chatBody.appendChild(card);
    chatBody.scrollTop = chatBody.scrollHeight;
  } catch (err) {
    console.error('Erro ao comunicar com o servidor da empresa:', err);
  }
}

// Mantém o envio manual funcionando normalmente
chatForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  const text = messageInput.value.trim();
  if (text === '') return;
  messageInput.value = '';
  addMessage(text, true);
});

reportBtn.addEventListener('click', () => {
  window.location.href = 'denunciar.html?id=' + encodeURIComponent(outroId);
});

// Inicia automaticamente assim que abre a conversa
iniciarConversaAutomatica();
