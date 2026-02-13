
(function () {
  "use strict";

  function MovModule() {
    // Rotas
    let URL_DATA, URL_EXPORT;

    // DOM
    let $form, $btnFiltrar, $tbody, $btnCsv, $btnExcel, $pag, $info;

    // Estado da paginação
    const state = {
      page: 1,
      perPage: 50,
      lastPage: 1,
      total: 0
    };

    // ---------- Helpers ----------
    function esc(s) {
      return String(s ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }
    function fmtDateTime(v) {
      if (!v) return '';
      const s = String(v).replace('T', ' ').substring(0, 19); // YYYY-MM-DD HH:MM:SS
      const [date, time = ''] = s.split(' ');
      const [Y, M, D] = date.split('-');
      return `${D}/${M}/${Y}${time ? ' ' + time : ''}`;
    }
    function fmtBRL(n) {
      const val = Number(n || 0);
      return val.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    }

    // Só os filtros do form (sem paginação)
    function readFilters() {
      const fd = new FormData($form);
      return Object.fromEntries(fd.entries());
    }
    // Query para o fetch (inclui página/per_page)
    function buildFetchQuery() {
      const q = Object.assign({}, readFilters());
      q.page = state.page;
      // Se o seu back suportar per_page: q.per_page = state.perPage;
      return q;
    }

    async function fetchData() {
      const qs = new URLSearchParams(buildFetchQuery()).toString();
      const resp = await fetch(URL_DATA + '?' + qs, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });
      if (!resp.ok) throw new Error('Falha na requisição de dados');
      return await resp.json();
    }

    function setLoading(on) {
      if (!$btnFiltrar) return;
      $btnFiltrar.disabled = on;
      $btnFiltrar.innerHTML = on
        ? '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Carregando...'
        : '<i class="bi bi-search"></i> Filtrar';
    }

    // ---------- Export ----------
    // Export SEM paginação (CSV/Excel para o conjunto filtrado)
    function buildExportUrl() {
      if (!URL_EXPORT) return null;
      const qs = new URLSearchParams(readFilters()).toString(); // <- sem page
      return URL_EXPORT + '?' + qs;
    }
    function wireExportButtons() {
      const url = buildExportUrl();
      const enable = !!url;
      if ($btnCsv) {
        $btnCsv.disabled = !enable;
        $btnCsv.onclick = enable ? () => window.open(url, '_blank') : null;
      }
      if ($btnExcel) {
        $btnExcel.disabled = !enable;
        $btnExcel.onclick = enable ? () => window.open(url, '_blank') : null;
      }
    }

    // ---------- Grid ----------
    function renderRows(items) {
      if (!$tbody) return;
      $tbody.innerHTML = '';

      if (!items || items.length === 0) {
        const tr = document.createElement('tr');
        tr.innerHTML = `<td colspan="14" class="text-center text-muted py-3">Sem resultados para os filtros informados.</td>`;
        $tbody.appendChild(tr);
        return;
      }

      for (const r of items) {
        const t = String(r.tipo || '').toUpperCase();
        const qtd = Number(r.qtd ?? 0);
        const vtot = Number(r.valor_total ?? 0);

        const isE = t === 'E';
        const isS = t === 'S';
        const isTE = t === 'TE'; // Transferência (Entrada no destino)
        const isTS = t === 'TS'; // Transferência (Saída da origem)

        // Quantidades por coluna
        // Obs.: TS = saída "visual", TE = entrada "visual"
        const entradaQtd = isE ? qtd : (isTE ? qtd : 0);
        const saidaQtd = isS ? qtd : (isTS ? qtd : 0);

        // Saldo: considera só E/S puras (NÃO conta TS/TE)
        const saldoQtd = (isE ? qtd : 0) - (isS ? qtd : 0);

        // Financeiro idem: só E/S puras
        const entradaRS = isE ? vtot : 0;
        const saidaRS = isS ? vtot : 0;
        const saldoRS = entradaRS - saidaRS;

        // Badges azuis TS/TE
        const badgeTE = isTE ? ' <span class="badge bg-info">TE</span>' : '';
        const badgeTS = isTS ? ' <span class="badge bg-info">TS</span>' : '';

        const apelido = r.apelido ?? '';
        const fornecCli = r.fornecedor_cliente ?? '';
        const documento = r.documento ?? '';

        const ativo = Number(r.produto_ativo ?? 0) === 1;
        const statusHtml = ativo
          ? '<span class="badge bg-success">Ativo</span>'
          : '<span class="badge bg-secondary">Inativo</span>';

        const acoesHtml = r._acoes_html ?? '<a href="#" class="text-muted"><i class="bi bi-pencil"></i></a>';

        const tr = document.createElement('tr');
        tr.innerHTML = `
    <td>${fmtDateTime(r.created_at)}</td>
    <td>${esc(r.sku ?? '')}</td>
    <td>${esc(apelido)}</td>
    <td>${esc(r.produto ?? '')}</td>
    <td>${esc(fornecCli)}</td>
    <td>${esc(documento)}</td>

    <!-- Entrada: mostra qtd + badge TE quando for TE -->
   <td class="text-end">${entradaQtd ? (entradaQtd + badgeTE) : ''}</td>
<td class="text-end">${saidaQtd ? (saidaQtd + badgeTS) : ''}</td>
<td class="text-end">${saldoQtd}</td>
<td class="text-end">${fmtBRL(entradaRS)}</td>
<td class="text-end">${fmtBRL(saidaRS)}</td>
<td class="text-end">${fmtBRL(saldoRS)}</td>
    <td>${statusHtml}</td>
    <td class="no-export">${acoesHtml}</td>
  `;
        $tbody.appendChild(tr);
      }
    }

    // ---------- Paginação ----------
    function renderInfo(pagination, itemsLength) {
      if (!$info || !pagination) return;
      const { total, per_page, current_page } = pagination;
      const start = total === 0 ? 0 : (current_page - 1) * per_page + 1;
      const end = total === 0 ? 0 : Math.min(total, start + itemsLength - 1);
      $info.textContent = `Mostrando ${start}–${end} de ${total} registros (página ${current_page} de ${pagination.last_page})`;
    }

    function renderPagination(pagination) {
      if (!$pag || !pagination) return;

      const { current_page, last_page } = pagination;
      state.page = current_page;
      state.lastPage = last_page;
      state.perPage = pagination.per_page ?? state.perPage;
      state.total = pagination.total ?? state.total;

      const makeItem = (label, goto, disabled = false, active = false) => `
        <li class="page-item ${disabled ? 'disabled' : ''} ${active ? 'active' : ''}">
          <a class="page-link" href="#" data-goto="${goto}">${label}</a>
        </li>
      `;

      const windowSize = 5; // quantidade de páginas exibidas no miolo
      let start = Math.max(1, current_page - Math.floor(windowSize / 2));
      let end = Math.min(last_page, start + windowSize - 1);
      if (end - start + 1 < windowSize) start = Math.max(1, end - windowSize + 1);

      let html = '<ul class="pagination pagination-sm mb-0">';
      html += makeItem('&laquo;', 1, current_page === 1);
      html += makeItem('&lsaquo;', Math.max(1, current_page - 1), current_page === 1);
      for (let p = start; p <= end; p++) {
        html += makeItem(String(p), p, false, p === current_page);
      }
      html += makeItem('&rsaquo;', Math.min(last_page, current_page + 1), current_page === last_page);
      html += makeItem('&raquo;', last_page, current_page === last_page);
      html += '</ul>';

      $pag.innerHTML = html;
    }

    function bindPaginationClicks() {
      if (!$pag) return;
      $pag.addEventListener('click', function (ev) {
        const a = ev.target.closest('[data-goto]');
        if (!a) return;
        ev.preventDefault();
        const goto = a.getAttribute('data-goto');
        const num = Number(goto);
        if (!Number.isNaN(num)) {
          if (num >= 1 && num <= state.lastPage && num !== state.page) {
            state.page = num;
            run();
          }
        }
      });
    }

    // ---------- Run ----------
    async function run() {
      wireExportButtons();
      setLoading(true);
      try {
        const data = await fetchData();
        const items = data.data || [];
        renderRows(items);
        // paginação (se containers existirem no DOM)
        renderInfo(data.pagination, items.length);
        renderPagination(data.pagination);
      } catch (e) {
        console.error(e);
        alert('Não foi possível carregar os dados.');
      } finally {
        setLoading(false);
      }
    }

    function attachEvents() {
      $btnFiltrar && $btnFiltrar.addEventListener('click', () => { state.page = 1; run(); });
      $form && $form.addEventListener('change', () => { state.page = 1; wireExportButtons(); });
      $form && $form.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter') { ev.preventDefault(); state.page = 1; run(); }
      });
      bindPaginationClicks();
    }

    // ---------- Init ----------
    return {
      async init() {
        const routes = (window.SC_ROUTES && window.SC_ROUTES.mov) || {};
        URL_DATA = routes.data;
        URL_EXPORT = routes.export;
        if (!URL_DATA) { console.warn("[MOV] URL_DATA ausente"); return; }

        // Bind DOM
        $form = document.querySelector('#mov-filtros');
        $btnFiltrar = document.querySelector('#mov-buscar');
        $tbody = document.querySelector('#mov-tabela tbody');
        $btnCsv = document.querySelector('#btnCsv');
        $btnExcel = document.querySelector('#btnExcel');
        $pag = document.querySelector('#mov-pag');   // opcional
        $info = document.querySelector('#mov-info');  // opcional
        if (!($form && $btnFiltrar && $tbody)) {
          console.warn("[MOV] DOM do relatório não encontrado");
          return;
        }

        attachEvents();
        await run();
      }
    };
  }

  // singleton
  window.MOV = window.MOV || MovModule();
})();
