/* Acessibilidade — Nexos
   Controla: tamanho da letra (A- / A+), alto contraste e abertura da barra.
   A escolha fica salva no navegador (localStorage) e vale para todas as páginas. */
(function () {
  'use strict';

  var CHAVE = 'nexos_acessibilidade';
  var NIVEIS = [85, 100, 115, 130, 150];   // % do tamanho padrão
  var NIVEL_PADRAO = 1;                    // 100%

  function limitar(n) {
    n = parseInt(n, 10);
    if (isNaN(n)) return NIVEL_PADRAO;
    return Math.max(0, Math.min(NIVEIS.length - 1, n));
  }

  function ler() {
    try {
      var v = JSON.parse(localStorage.getItem(CHAVE));
      if (v && typeof v === 'object') {
        return { nivel: limitar(v.nivel), contraste: v.contraste === true };
      }
    } catch (e) { /* sem acesso ao armazenamento */ }
    return { nivel: NIVEL_PADRAO, contraste: false };
  }

  function salvar(estado) {
    try { localStorage.setItem(CHAVE, JSON.stringify(estado)); } catch (e) { /* ignorado */ }
  }

  var estado = ler();

  var raiz = document.documentElement;
  var barra, painel, botaoAbrir, btnMais, btnMenos, btnContraste, btnReset, valor, aviso;

  function aplicar(anunciar) {
    raiz.style.fontSize = NIVEIS[estado.nivel] + '%';
    raiz.classList.toggle('alto-contraste', estado.contraste);

    if (!barra) return;
    valor.textContent = NIVEIS[estado.nivel] + '%';
    btnMenos.disabled = estado.nivel === 0;
    btnMais.disabled = estado.nivel === NIVEIS.length - 1;
    btnContraste.setAttribute('aria-pressed', estado.contraste ? 'true' : 'false');
    btnContraste.querySelector('.a11y-estado').textContent = estado.contraste ? 'Ligado' : 'Desligado';

    if (anunciar) {
      aviso.textContent = 'Tamanho da letra: ' + NIVEIS[estado.nivel] + '%. ' +
        'Alto contraste: ' + (estado.contraste ? 'ligado' : 'desligado') + '.';
    }
  }

  function mudar(novo) {
    estado.nivel = limitar(novo);
    salvar(estado);
    aplicar(true);
  }

  function abrir(abrirPainel) {
    painel.hidden = !abrirPainel;
    botaoAbrir.setAttribute('aria-expanded', abrirPainel ? 'true' : 'false');
  }

  function iniciar() {
    barra = document.getElementById('barraAcessibilidade');
    if (!barra) { aplicar(false); return; }

    painel = document.getElementById('painelAcessibilidade');
    botaoAbrir = document.getElementById('btnAcessibilidade');
    btnMais = document.getElementById('a11yMais');
    btnMenos = document.getElementById('a11yMenos');
    btnContraste = document.getElementById('a11yContraste');
    btnReset = document.getElementById('a11yReset');
    valor = document.getElementById('a11yValor');
    aviso = document.getElementById('a11yAviso');

    botaoAbrir.addEventListener('click', function () { abrir(painel.hidden); });
    btnMais.addEventListener('click', function () { mudar(estado.nivel + 1); });
    btnMenos.addEventListener('click', function () { mudar(estado.nivel - 1); });
    btnContraste.addEventListener('click', function () {
      estado.contraste = !estado.contraste;
      salvar(estado);
      aplicar(true);
    });
    btnReset.addEventListener('click', function () {
      estado = { nivel: NIVEL_PADRAO, contraste: false };
      salvar(estado);
      aplicar(true);
    });

    // Fecha com Esc (e devolve o foco ao botão) ou ao clicar fora
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && !painel.hidden) {
        abrir(false);
        botaoAbrir.focus();
      }
    });
    document.addEventListener('click', function (ev) {
      if (!painel.hidden && !barra.contains(ev.target)) abrir(false);
    });

    aplicar(false);
  }

  // Aplica já no carregamento (evita "piscar" ao trocar de página)
  aplicar(false);

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
