/*
 * Tabela em cartões no celular: copia os rótulos do <thead> para data-label
 * nas células. Só apresentação; a tabela e os cabeçalhos continuam no HTML.
 * Sem este script, nada muda (a tabela continua tabela).
 */
(() => {
  'use strict';

  const limpar = (texto) => texto.replace(/\s+/g, ' ').trim();

  // Rótulo de cada coluna, lendo todas as linhas do thead. O colspan ocupa as
  // colunas que cobre; o rowspan é herdado pela última linha que tiver texto.
  const rotulosDeColuna = (tabela) => {
    const linhas = tabela.tHead ? [...tabela.tHead.rows] : [];
    const grade = [];
    linhas.forEach((tr, r) => {
      let coluna = 0;
      [...tr.cells].forEach((th) => {
        while (grade[r] && grade[r][coluna] !== undefined) coluna++;
        const largura = Math.max(1, th.colSpan || 1);
        const texto = limpar(th.textContent || '');
        for (let k = 0; k < largura; k++) {
          grade[r] = grade[r] || [];
          grade[r][coluna + k] = texto;
        }
        coluna += largura;
      });
    });
    const total = grade.reduce((n, linha) => Math.max(n, linha.length), 0);
    const rotulos = [];
    for (let i = 0; i < total; i++) {
      let rotulo = '';
      for (let r = grade.length - 1; r >= 0; r--) {
        if (grade[r] && grade[r][i]) { rotulo = grade[r][i]; break; }
      }
      rotulos[i] = rotulo;
    }
    return rotulos;
  };

  // Tabela com rowspan/colspan no corpo tem colunas deslocadas: os cartões de
  // Créditos já têm regra própria e as demais ficam como tabela.
  const complexa = (tabela) => [...tabela.tBodies].some((corpo) => [...corpo.rows].some((tr) => [...tr.cells].some((c) => c.rowSpan > 1 || c.colSpan > 1)));

  const marcar = (tabela) => {
    if (!tabela.tHead || !tabela.tBodies.length) return;
    if (tabela.dataset.cartoes === 'nao') return;
    if (tabela.classList.contains('tabela-creditos-card') || tabela.classList.contains('tabela-credito-zoom')) return;
    if (complexa(tabela)) return;
    const corpo = [...tabela.tBodies].some((tb) => tb.rows.length > 0);
    if (!corpo) return;

    const rotulos = rotulosDeColuna(tabela);
    for (const corpoTabela of tabela.tBodies) {
      for (const tr of corpoTabela.rows) {
        let coluna = 0;
        for (const celula of tr.cells) {
          const largura = Math.max(1, celula.colSpan || 1);
          if (celula.tagName === 'TH' && celula.scope === 'row' && coluna === 0) {
            celula.classList.add('tabela-cartoes__titulo');
          } else if (largura === 1 && !celula.hasAttribute('data-label') && rotulos[coluna]) {
            celula.dataset.label = rotulos[coluna];
          }
          coluna += largura;
        }
      }
    }

    tabela.classList.add('tabela-cartoes');
    tabela.setAttribute('role', 'table');
    if (tabela.tHead) tabela.tHead.setAttribute('role', 'rowgroup');
    for (const tb of tabela.tBodies) tb.setAttribute('role', 'rowgroup');
    for (const tr of tabela.rows) {
      tr.setAttribute('role', 'row');
      for (const celula of tr.cells) {
        if (celula.tagName === 'TH') celula.setAttribute('role', celula.scope === 'row' ? 'rowheader' : 'columnheader');
        else celula.setAttribute('role', 'cell');
      }
    }
    const caixa = tabela.closest('.tabela-rolante, .tabela-rolagem');
    if (caixa) caixa.classList.add('tabela-rolante--cartoes');
  };

  const iniciar = () => {
    try {
      document.querySelectorAll('table').forEach(marcar);
    } catch (erro) {
      // Se algo falhar, a tabela original continua na tela.
    }
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar, { once: true });
  else iniciar();
})();
