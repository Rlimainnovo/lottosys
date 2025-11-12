/* global $, bootstrap, window, document */
(function () {
  "use strict";

  // =========================
  // ROTAS / CONFIG
  // =========================
  const R = (window.SC_ROUTES && window.SC_ROUTES.chamados) || {};

  // elementos que podem existir só dentro da modal
  const elOp  = document.getElementById('f_operador_id');
  const elLoc = document.getElementById('f_operador_local_id');
  const elMaq = document.getElementById('f_equipamentos');

  const RS = {
    index: R.index || '',
    lista: R.lista || '',
    show:  R.show  || '',
    store: R.store || '',

    // data-driven
    tiposCategorias: R.tiposCategorias || '',
    tiposListar:     R.tiposListar     || '',

    // APIs Gecko
    s2Operadores: R.s2Operadores || (elOp  && elOp.dataset  ? elOp.dataset.url  : ''),
    s2Locais:     R.s2Locais     || (elLoc && elLoc.dataset ? elLoc.dataset.url : ''),
    s2Maquinas:   R.s2Maquinas   || (elMaq && elMaq.dataset ? elMaq.dataset.url : ''),

    // encadeamentos (estoque – ainda presentes, mas ocultáveis no UI)
    galpoesByDeposito: R.galpoesByDeposito || '',
    locaisByGalpao:    R.locaisByGalpao    || '',
  };

  const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  // =========================
  // HELPERS
  // =========================
  const $$ = (sel, root) => (root || document).querySelector(sel);
  const fmtDateTime = (v) => {
    if (!v) return '';
    const d = new Date(v);
    if (Number.isNaN(+d)) return '';
    try { return new Intl.DateTimeFormat('pt-BR',{dateStyle:'short',timeStyle:'short'}).format(d); }
    catch { return d.toLocaleString(); }
  };
  const norm = (s) => String(s||'').normalize('NFD').replace(/\p{Diacritic}/gu,'').toLowerCase().trim();
  const slug = (s) => norm(s).replace(/[^\p{Letter}\p{Number}]+/gu,'_'); // robusto p/ "Manutenção Externa" -> manutencao_externa

  function ensureSelect2(sel, opts, $parent) {
    if (!window.jQuery || !$.fn || !$.fn.select2) return false;
    const base = Object.assign({
      width:'100%', theme:'bootstrap-5', allowClear:true, minimumInputLength:0,
      placeholder:'— selecione —',
      dropdownParent: $parent && $parent.length ? $parent : $(document.body),
      language:{ inputTooShort:()=> 'Digite para pesquisar', noResults:()=> 'Sem resultados' }
    }, opts||{});
    const $el = $(sel);
    if ($el.hasClass('select2-hidden-accessible')) $el.select2('destroy'); // evita re-init
    $el.select2(base);
    return true;
  }

  // força a 1ª busca vazia quando o dropdown do Select2 abre
  function primeOnOpen($sel){
    $sel.off('select2:open.prime').on('select2:open.prime', function(){
      const $inp = $('.select2-container--open .select2-search__field');
      $inp.trigger('input').focus();
    });
  }

  async function fetchJSON(url, init = {}) {
    const headers = Object.assign({
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest'
    }, (init.headers || {}));
    if (!('body' in init) && !headers['Content-Type']) {
      headers['Content-Type'] = 'application/json';
    }
    if (CSRF) headers['X-CSRF-TOKEN'] = CSRF;

    const resp = await fetch(url, Object.assign({}, init, { headers }));
    let json = null;
    try { json = await resp.json(); } catch (_) {}
    if (!resp.ok) {
      const msg = (json && (json.error || json.message)) || `HTTP ${resp.status}`;
      throw new Error(msg);
    }
    return json ?? {};
  }

  async function fillSelectPlain(el, url, params = {}) {
    if (!el || !url) return;
    try {
      const qs = new URLSearchParams(params);
      const full = url + (qs.toString() ? ('?' + qs.toString()) : '');
      const json = await fetchJSON(full, { method:'GET' });
      const list = Array.isArray(json) ? json : (json.results || []);
      const options = list.map(r => {
        const id = r.id ?? r.value ?? r.key ?? '';
        const text = r.text ?? r.nome ?? r.label ?? String(id);
        const extra = r.extra ? ` data-extra="${encodeURIComponent(JSON.stringify(r.extra))}"` : '';
        return id ? `<option value="${id}"${extra}>${text}</option>` : '';
      }).join('');
      el.innerHTML = `<option value="">— selecione —</option>` + options;
      el.disabled = false;
    } catch (e) {
      console.warn('[Chamados] Falha ao carregar', url, e);
      el.innerHTML = `<option value="">—</option>`;
      el.disabled = true;
    }
  }

  // ===========================================================
  // LISTA (index)
  // ===========================================================
  let DT = null;

  function bootLista() {
    if (!window.jQuery || !$.fn.DataTable) return;
    if (!$('#tb-chamados').length || !RS.lista) return;

    function params() {
      return {
        status: $('#f-status').val() || '',
        prioridade: $('#f-prioridade').val() || '', // a API pode ignorar por ora
        tipo: $('#f-tipo').val() || '',             // filtra mc.tipo (enum interno)
        q: $('#f-q').val() || ''
      };
    }

    DT = $('#tb-chamados').DataTable({
      ajax: { url: RS.lista, data: (d) => Object.assign(d, params()) },
      serverSide: false, processing: true, searching: false,
      order: [[6, 'desc']], pageLength: 25,
      columns: [
        {
          data: 'numero_chamado',
          render: (v,_,row)=>{
            const href = RS.show ? RS.show.replace('__ID__', row.id) : `${location.origin}/supplychain/chamados/${row.id}`;
            return `<a href="${href}" class="js-load">${v || '-'}</a>`;
          }
        },
        { data:'tipo_categoria',        defaultContent:'-' }, // Categoria
        { data:'tipo_nome',             defaultContent:'-' }, // Tipo (nome do tipo_chamado)
        { data:'operador_nome',         defaultContent:'-' },
        { data:'operador_local_nome',   defaultContent:'-' },
        { data:'equipamento_nome',      defaultContent:'-' },
        {
          data:'data_abertura',
          render:(v,_,row)=> fmtDateTime(v || row.created_at),
          defaultContent:'-'
        },
        {
          data:null, orderable:false,
          render:(_,__,row)=>{
            const href = RS.show ? RS.show.replace('__ID__', row.id) : `${location.origin}/supplychain/chamados/${row.id}`;
            return `<div class="btn-group btn-group-sm">
                      <a class="btn btn-outline-primary" href="${href}" title="Ver">
                        <i class="fa fa-eye"></i>
                      </a>
                    </div>`;
          }
        }
      ],
      dom: 'Bfrtip',
      buttons: ( $.fn.dataTable.Buttons
        ? [{extend:'excel',title:'Chamados'},{extend:'csv',title:'Chamados'},{extend:'print',title:'Chamados'}]
        : [] ),
      language: { url:'//cdn.datatables.net/plug-ins/1.13.6/i18n/pt-BR.json' }
    });

    ['#f-status','#f-prioridade','#f-tipo'].forEach(sel=>{
      $(sel).on('change', ()=> DT.ajax.reload());
    });
    $('#f-q').on('keyup', (e)=>{ if(e.key==='Enter') DT.ajax.reload(); });

    // Ajuste responsivo de colunas quando mudar o tamanho da tela
    window.addEventListener('resize', () => { try { DT.columns.adjust(); } catch(_){} }, { passive:true });
  }

  // ===========================================================
  // CREATE (modal) — DATA-DRIVEN
  // ===========================================================
  function bootCreateModal() {
    const mdl = document.getElementById('mdlChamado');
    if (!mdl) return;

    const $mdl  = $(mdl);
    const form  = $('#frm-chamado');

    let currentFlags = { exige_pecas:false, exige_operador:false, exige_local:false, exige_equipamentos:false };
    let submitting = false;

    // refs dentro da modal
    const catSel   = $('#f_categoria')[0];
    const tipoSel  = $('#f_tipo')[0];
    const boxExt   = $('#box-ext')[0];
    const boxEnd   = $('#box-endereco')?.[0] || null;
    const boxMat   = $('#box-materiais')?.[0] || null;
    const depSel   = $('#f_dep')?.[0] || null;
    const galpSel  = $('#f_galp')?.[0] || null;
    const localSel = $('#f_local')?.[0] || null;

    // abre: carrega categorias/tipos + inicia Select2 com dropdownParent = modal
    mdl.addEventListener('shown.bs.modal', async () => {
      // categorias
      if (RS.tiposCategorias) {
        await fillSelectPlain(catSel, RS.tiposCategorias);
        if (catSel && catSel.options.length > 1 && !catSel.value) {
          catSel.selectedIndex = 1;
          catSel.dispatchEvent(new Event('change'));
        }
      }

      // -------- Operador --------
      ensureSelect2('#f_operador_id', {
        ajax:{ url:RS.s2Operadores, dataType:'json', delay:300, data:p=>({ q:p.term||'' }),
               processResults:d=>({ results:d.results||[] }) }
      }, $mdl);
      primeOnOpen($('#f_operador_id'));

      // -------- Local do Operador --------
      ensureSelect2('#f_operador_local_id', {
        ajax:{
          delay:300,
          cache:false,
          transport:function(params, success, failure){
            const term = params?.data?.term || '';
            const opId = $('#f_operador_id').val(); // vazio → sem filtro
            const data = { q: term, _: Date.now() };
            if (opId) data.operador_id = opId;      // só envia se houver
            $.ajax({ url:RS.s2Locais, dataType:'json', data, success, error:failure });
          },
          processResults:data=>({ results:data.results||[] })
        }
      }, $mdl);
      primeOnOpen($('#f_operador_local_id'));

      // guardar nome do local selecionado no hidden
      $('#f_operador_local_id')
        .off('select2:select.setname')
        .on('select2:select.setname', function (e) {
          const nome = (e.params && e.params.data && e.params.data.text) ? e.params.data.text : '';
          $('#f_operador_local_nome').val(nome);
        })
        .off('change.s2equip')
        .on('change.s2equip', function(){
          $('#f_equipamentos').val(null).trigger('change');
          if (!$(this).val()) $('#f_operador_local_nome').val('');
        });

      // -------- Equipamentos --------
      (function setupEquipamentos(){
        if (!RS.s2Maquinas) return;
        const $eq = $('#f_equipamentos');
        if ($eq.hasClass('select2-hidden-accessible')) $eq.select2('destroy');
        if (!$eq.find('option[value=""]').length) $eq.prepend('<option value=""></option>');
        $eq.select2({
          theme:'bootstrap-5', width:'100%', multiple:true, closeOnSelect:false, allowClear:true,
          placeholder:'— selecione —', minimumInputLength:0, dropdownParent:$mdl,
          language:{inputTooShort:()=> 'Digite para pesquisar', noResults:()=> 'Sem resultados', searching:()=> 'Buscando…'},
          ajax:{
            delay:300,
            cache:false,
            transport:function(params, success, failure){
              const term    = params?.data?.term || '';
              const idLocal = $('#f_operador_local_id').val(); // vazio → sem filtro
              const data    = { q: term, _: Date.now() };
              if (idLocal) data.id_local = idLocal;           // só envia se houver
              $.ajax({ url:RS.s2Maquinas, dataType:'json', data, success, error:failure });
            },
            processResults:(data)=>{
              const list = Array.isArray(data) ? data : (data?.results || []);
              return { results:list.map(r=>({ id:String(r.id ?? r.value ?? r.numero ?? ''), text:String(r.text ?? r.nome ?? r.descricao ?? '') })).filter(r=>r.id) };
            }
          },
          templateResult:(i)=> i.text,
          templateSelection:(i)=> i.text?.length>60 ? (i.text.slice(0,60)+'…') : i.text,
          escapeMarkup:(m)=> m
        });
        primeOnOpen($eq);
      })();

      // mudou o OPERADOR → limpa local e equipamentos
      $('#f_operador_id')
        .off('change.s2loc')
        .on('change.s2loc', function(){
          $('#f_operador_local_id').val(null).trigger('change');
          $('#f_operador_local_nome').val('');
          $('#f_equipamentos').val(null).trigger('change');
        });
    });

    // ao fechar: limpar formulário/estado
    mdl.addEventListener('hidden.bs.modal', () => {
      form[0].reset();
      submitting = false;
      currentFlags = { exige_pecas:false, exige_operador:false, exige_local:false, exige_equipamentos:false };
      if (tipoSel)  { tipoSel.innerHTML  = '<option value="">Selecione a categoria…</option>'; }
      if (depSel)   { depSel.value = ''; }
      if (galpSel)  { galpSel.innerHTML  = '<option value="">— selecione —</option>'; galpSel.disabled = true; }
      if (localSel) { localSel.innerHTML = '<option value="">— selecione —</option>'; localSel.disabled = true; }
      if (boxExt)   boxExt.style.display = 'none';
      if (boxEnd)   boxEnd.style.display = 'none';
      if (boxMat)   boxMat.style.display = 'none';
      $('#tblItens tbody').html('<tr id="rowEmpty"><td colspan="7" class="text-center text-muted py-3">Nenhum material adicionado.</td></tr>');
      ['#f_operador_id','#f_operador_local_id','#f_equipamentos'].forEach(sel=>{
        const $el=$(sel);
        if ($el.hasClass('select2-hidden-accessible')) $el.select2('destroy');
        $el.val(null);
      });
      $('#f_operador_local_nome').val('');
    });

    // ===== eventos de UI/flags =====
    catSel?.addEventListener('change', async function(){
      const categoria = this.value || '';
      await fillSelectPlain(tipoSel, RS.tiposListar, categoria ? {categoria} : {});
      const isExt = (slug(categoria) === 'manutencao_externa'); // slug robusto
      if (boxExt) boxExt.style.display = isExt ? '' : 'none';
      currentFlags = { exige_pecas:false, exige_operador:isExt, exige_local:isExt, exige_equipamentos:false };
      applyFlagsUI();
    });

    tipoSel?.addEventListener('change', function(){
      const opt = this.options[this.selectedIndex];
      let extra = {};
      try {
        extra = (opt && opt.dataset && opt.dataset.extra)
          ? JSON.parse(decodeURIComponent(opt.dataset.extra))
          : {};
      } catch (e) { console.warn('[Chamados] extra inválido:', e); }
      currentFlags = {
        exige_pecas:        !!extra.exige_pecas,
        exige_operador:     !!extra.exige_operador,
        exige_local:        !!extra.exige_local,
        exige_equipamentos: !!extra.exige_equipamentos,
      };
      applyFlagsUI();
    });

    function applyFlagsUI(){
      const showExt = (slug($('#f_categoria').val() || '') === 'manutencao_externa') ||
                      currentFlags.exige_operador || currentFlags.exige_local || currentFlags.exige_equipamentos;
      if (boxExt) boxExt.style.display = showExt ? '' : 'none';

      $('#f_operador_id').prop('required', !!currentFlags.exige_operador);
      $('#f_operador_local_id').prop('required', !!currentFlags.exige_local);
      $('#f_equipamentos').prop('required', !!currentFlags.exige_equipamentos);

      const onPecas = !!currentFlags.exige_pecas;
      if (boxEnd) boxEnd.style.display = onPecas ? '' : 'none';
      if (boxMat) boxMat.style.display = onPecas ? '' : 'none';

      if (!onPecas) {
        if (depSel)  depSel.value = '';
        if (galpSel){ galpSel.innerHTML = `<option value="">— selecione —</option>`; galpSel.disabled = true; }
        if (localSel){ localSel.innerHTML = `<option value="">— selecione —</option>`; localSel.disabled = true; }
      }
    }

    // (estoque) Encadeamento Depósito→Galpão→Local — permanece funcional
    $('#f_dep').on('change', async function () {
      const id = this.value || '';
      if (!RS.galpoesByDeposito || !galpSel || !localSel) return;
      galpSel.disabled = true;  galpSel.innerHTML  = `<option value="">Carregando…</option>`;
      localSel.disabled = true; localSel.innerHTML = `<option value="">— selecione —</option>`;
      if (!id) { galpSel.disabled = true; galpSel.innerHTML = `<option value="">— selecione —</option>`; return; }
      try {
        const url = RS.galpoesByDeposito.replace('__ID__', id);
        const arr = await fetchJSON(url, { method:'GET' });
        const list = Array.isArray(arr) ? arr : (arr.results || []);
        const opts = ['<option value="">— selecione —</option>'].concat((list||[]).map(g=>`<option value="${g.id}">${g.text||g.nome||g.descricao||g.galpao}</option>`)).join('');
        galpSel.disabled = false; galpSel.innerHTML = opts;
      } catch (_) { galpSel.disabled = true; galpSel.innerHTML = `<option value="">— selecione —</option>`; }
    });

    $('#f_galp').on('change', async function () {
      const id = this.value || '';
      if (!RS.locaisByGalpao || !localSel) return;
      localSel.disabled = true; localSel.innerHTML = `<option value="">Carregando…</option>`;
      if (!id) { localSel.disabled = true; localSel.innerHTML = `<option value="">— selecione —</option>`; return; }
      try {
        const url = RS.locaisByGalpao.replace('__ID__', id);
        const arr = await fetchJSON(url, { method:'GET' });
        const list = Array.isArray(arr) ? arr : (arr.results || []);
        const opts = ['<option value="">— selecione —</option>'].concat((list||[]).map(l=>`<option value="${l.id}">${l.text || (l.local??'')}${l.rua?' — '+l.rua:''}</option>`)).join('');
        localSel.disabled = false; localSel.innerHTML = opts;
      } catch (_) { localSel.disabled = true; localSel.innerHTML = `<option value="">— selecione —</option>`; }
    });

    // Materiais (linhas dinâmicas) — mantidos caso você habilite a flag exige_pecas no futuro
    const tbody = $('#tblItens tbody');
    function ensureEmptyRow(){ if(!tbody.find('tr[data-row]').length) $('#rowEmpty').show(); else $('#rowEmpty').hide(); }
    ensureEmptyRow();

    $('#btnAddItem').on('click', function () {
      const idx = tbody.find('tr[data-row]').length;
      const optsDepositos = (depSel ? Array.from(depSel.options).map(o=>o.value?`<option value="${o.value}">${o.text}</option>`:'').join('') : '');
      const row = `
      <tr data-row>
        <td><input type="number" min="1" class="form-control form-control-sm" name="itens[${idx}][produto_id]" required></td>
        <td><input type="text" class="form-control form-control-sm" name="itens[${idx}][unidade]" placeholder="UN" maxlength="10"></td>
        <td><input type="number" step="0.0001" min="0.0001" class="form-control form-control-sm" name="itens[${idx}][qtd]" required></td>
        <td><select class="form-select form-select-sm i-dep"  name="itens[${idx}][origem_deposito_id]"><option value="">—</option>${optsDepositos}</select></td>
        <td><select class="form-select form-select-sm i-galp" name="itens[${idx}][origem_galpao_id]" disabled><option value="">—</option></select></td>
        <td><select class="form-select form-select-sm i-local"name="itens[${idx}][origem_local_id]"  disabled><option value="">—</option></select></td>
        <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger btnDel"><i class="fa fa-trash"></i></button></td>
      </tr>`;
      tbody.append(row);
      ensureEmptyRow();
    });

    tbody.on('change', '.i-dep', async function () {
      const $tr=$(this).closest('tr'); const dep=this.value||'';
      const $g=$tr.find('.i-galp'), $l=$tr.find('.i-local');
      $g.prop('disabled',true).html('<option value="">Carregando…</option>');
      $l.prop('disabled',true).html('<option value="">—</option>');
      if(!dep||!RS.galpoesByDeposito){ $g.prop('disabled',true).html('<option value="">—</option>'); return; }
      try{
        const url=RS.galpoesByDeposito.replace('__ID__', dep);
        const arr=await fetchJSON(url, { method:'GET' });
        const list = Array.isArray(arr) ? arr : (arr.results || []);
        const opts=['<option value="">—</option>'].concat((list||[]).map(g=>`<option value="${g.id}">${g.text||g.nome||g.descricao||g.galpao}</option>`)).join('');
        $g.prop('disabled',false).html(opts);
      }catch(_){ $g.prop('disabled',true).html('<option value="">—</option>'); }
    });

    tbody.on('change', '.i-galp', async function () {
      const $tr=$(this).closest('tr'); const galp=this.value||''; const $l=$tr.find('.i-local');
      $l.prop('disabled',true).html('<option value="">Carregando…</option>');
      if(!galp||!RS.locaisByGalpao){ $l.prop('disabled',true).html('<option value="">—</option>'); return; }
      try{
        const url=RS.locaisByGalpao.replace('__ID__', galp);
        const arr=await fetchJSON(url, { method:'GET' });
        const list = Array.isArray(arr) ? arr : (arr.results || []);
        const opts=['<option value="">—</option>'].concat((list||[]).map(l=>`<option value="${l.id}">${l.text || (l.local??'')}${l.rua?' — '+l.rua:''}</option>`)).join('');
        $l.prop('disabled',false).html(opts);
      }catch(_){ $l.prop('disabled',true).html('<option value="">—</option>'); }
    });

    tbody.on('click', '.btnDel', function(){ $(this).closest('tr').remove(); ensureEmptyRow(); });

    // Submit (fecha modal e recarrega a lista)
    form.on('submit', async (e) => {
      e.preventDefault();
      if (submitting) return;
      submitting = true;

      if (boxExt && boxExt.style.display !== 'none') {
        if (currentFlags.exige_operador && !$('#f_operador_id').val())  { submitting = false; return alert('Selecione o operador.'); }
        if (currentFlags.exige_local && !$('#f_operador_local_id').val()) { submitting = false; return alert('Selecione o local do operador.'); }
        if (currentFlags.exige_equipamentos && !($('#f_equipamentos').val()||[]).length) { submitting = false; return alert('Selecione ao menos um equipamento.'); }
      }
      if (currentFlags.exige_pecas && !$('#f_dep').val()) { submitting = false; return alert('Selecione o Depósito.'); }
      if (currentFlags.exige_pecas && !$('#tblItens tbody tr[data-row]').length) {
        if (!confirm('Nenhum material foi adicionado. Continuar mesmo assim?')) { submitting = false; return; }
      }

      const fd = new FormData(form[0]);
      ($('#f_equipamentos').val() || []).forEach(v => fd.append('equipamentos[]', v));

      try {
        const resp = await fetch(RS.store, {
          method:'POST',
          headers:{ 'X-Requested-With':'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF || '' },
          body:fd
        });
        const j = await resp.json().catch(()=>null);
        if (!resp.ok || (j && j.ok===false)) throw new Error(j?.error || j?.message || 'Erro ao salvar.');

        const bsModal = bootstrap.Modal.getOrCreateInstance(mdl);
        bsModal.hide();
        if (DT) DT.ajax.reload(null, false);
      } catch (err) {
        alert(err.message || 'Falha na comunicação.');
      } finally {
        submitting = false;
      }
    });
  }

  // =========================
  // BOOT
  // =========================
  document.addEventListener('DOMContentLoaded', function () {
    try { bootLista(); }         catch (e) { console.warn('[Chamados] bootLista:', e); }
    try { bootCreateModal(); }   catch (e) { console.warn('[Chamados] bootCreateModal:', e); }
  });
})();
