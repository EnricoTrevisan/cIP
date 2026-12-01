// Aguarda o carregamento do DOM
document.addEventListener('DOMContentLoaded', () => {
  const cards = document.querySelectorAll('.card');
  const rightPanel = document.querySelector('.right-panel');

  // Dados fictícios para cada perfil
  const perfis = {
    'Pessoa 1': {
      foto: '../imgs/perfil1.jpg',
      nome: 'Pessoa 1',
      nivelClasse: 'level-icon-circle',
      descricao: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.'
    },
    'Pessoa 2': {
      foto: '../imgs/perfil2.jpg',
      nome: 'Pessoa 2',
      nivelClasse: 'level-icon-circle gold',
      descricao: 'Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident.'
    },
    'Pessoa 3': {
      foto: '../imgs/perfil3.jpg',
      nome: 'Pessoa 3',
      nivelClasse: 'level-icon-circle gold',
      descricao: 'Sed ut perspiciatis unde omnis iste natus error sit voluptatem accusantium doloremque laudantium, totam rem aperiam, eaque ipsa quae ab illo inventore.'
    },
    'Pessoa 4': {
      foto: '../imgs/perfil4.jpg',
      nome: 'Pessoa 4',
      nivelClasse: 'level-icon-alert',
      descricao: 'Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia consequuntur magni dolores eos qui ratione voluptatem sequi nesciunt.'
    },
    'Pessoa 5': {
      foto: '../imgs/perfil5.jpg',
      nome: 'Pessoa 5',
      nivelClasse: 'level-icon-alert',
      descricao: 'Neque porro quisquam est, qui dolorem ipsum quia dolor sit amet, consectetur, adipisci velit, sed quia non numquam eius modi tempora incidunt.'
    }
  };

  cards.forEach(card => {
    card.addEventListener('click', () => {
      // Remove o botão e a classe ativa de todos os cards
      cards.forEach(c => {
        c.classList.remove('active');
        const btnExistente = c.querySelector('.btn-conversar');
        if (btnExistente) btnExistente.remove();
      });

      // Adiciona o estado ativo no card clicado
      card.classList.add('active');

      // Adiciona o botão "CONVERSAR" ao card clicado
      const btnConversar = document.createElement('button');
      btnConversar.className = 'btn-conversar';
      btnConversar.textContent = 'CONVERSAR';
      
      const levelContainer = card.querySelector('.level-container');
      card.insertBefore(btnConversar, levelContainer);

      // Atualiza as informações do painel lateral direito
      const nomePessoa = card.querySelector('.card-name').textContent.trim();
      const dados = perfis[nomePessoa];

      if (dados) {
        let nivelHTML = '';
        if (dados.nivelClasse === 'level-icon-alert') {
          nivelHTML = `<div class="level-icon-alert"></div>`;
        } else {
          nivelHTML = `<div class="${dados.nivelClasse}"></div>`;
        }

        rightPanel.innerHTML = `
          <input type="text" class="search-box" placeholder="Pesquise aqui...">
          <div class="profile-detail">
            <img src="${dados.foto}" alt="${dados.nome}" class="detail-avatar">
            <h2 class="detail-name">${dados.nome}</h2>
            <div class="detail-level">
              <span class="level-text">NÍVEL:</span>
              ${nivelHTML}
            </div>
            <p class="detail-description">${dados.descricao}</p>
          </div>
        `;
      }
    });
  });
});