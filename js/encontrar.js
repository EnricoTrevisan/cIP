document.addEventListener('DOMContentLoaded', () => {
  const cards = Array.from(document.querySelectorAll('.card-user'));
  const detalhe = document.getElementById('detalhe');
  const vazio = document.getElementById('detalhe-vazio');

  const avatar = document.getElementById('detalhe-avatar');
  const nome = document.getElementById('detalhe-nome');
  const descricao = document.getElementById('detalhe-descricao');
  const conversar = document.getElementById('detalhe-conversar');

  function selecionar(card) {
    cards.forEach(c => c.classList.toggle('selected', c === card));

    const d = card.dataset;

    avatar.textContent = '';
    if (d.foto) {
      const img = document.createElement('img');
      img.src = d.foto;
      img.alt = 'Foto de ' + d.nome;
      avatar.appendChild(img);
    } else {
      avatar.textContent = (d.nome || '?').charAt(0).toUpperCase();
    }

    nome.textContent = d.nome;
    descricao.textContent = d.descricao && d.descricao.trim()
      ? d.descricao
      : 'Esta pessoa ainda não escreveu uma descrição.';
    conversar.href = d.chat;

    vazio.hidden = true;
    detalhe.hidden = false;
  }

  cards.forEach(card => {
    card.addEventListener('click', () => selecionar(card));
    card.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        selecionar(card);
      }
    });
  });
});
