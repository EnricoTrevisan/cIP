const denunciaForm = document.getElementById('denunciaForm');
const denunciadoId = new URLSearchParams(window.location.search).get('id');

denunciaForm.addEventListener('submit', async (e) => {
  e.preventDefault();

  const pessoa = document.getElementById('pessoaInput').value;
  const oqueFez = document.getElementById('oqueFezInput').value;
  const descricao = document.getElementById('descricaoInput').value;

  if (!(pessoa && oqueFez)) {
    alert('Por favor, preencha os campos obrigatórios.');
    return;
  }
  if (!denunciadoId) {
    alert('Abra a denúncia pelo botão "Denunciar" dentro do chat.');
    return;
  }

  const body = new URLSearchParams({ id_denunciado: denunciadoId, oque: oqueFez, descricao });
  try {
    const r = await fetch('enviar_denuncia.php', { method: 'POST', body });
    const data = await r.json();
    if (!data.ok) throw new Error();
    alert('Denúncia enviada com sucesso! Nossa equipe vai analisar.');
    window.location.href = 'chat.php?id=' + encodeURIComponent(denunciadoId);
  } catch (err) {
    alert('Não foi possível enviar a denúncia. Tente novamente.');
  }
});
