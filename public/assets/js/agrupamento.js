/*!
 * Agrupamento de Produtos – lógica da tela
 * - Origem por linha (Dep/Galpão/Local dentro da própria célula do produto)
 * - Envia payload no formato: { cabecalho: {...}, itens: [...] }
 * - Sem coluna de origem/lote na tabela
 * - Após confirmar: reseta o formulário e mantém o histórico visível
 */
(function (global) {
  "use strict";

  var R   = (global.SC_ROUTES && global.SC_ROUTES.agrupamentos) || {};
  var $id = (sel) => document.getElementById(sel);
  var fmt3 = (v) => (Number(v || 0)).toLocaleString('pt-BR', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
  var fmt2 = (v) => (Number(v || 0)).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  var rt   = (tpl, id) => String(tpl || '').replace('__ID__', id);
  var CSRF = () => ($('meta[name="csrf-token"]').attr('content') || '');

  /* ---------- SweetAlert helpers ---------- */
  function sOk(title, text) {
    if (global.Swal && Swal.fire) {
      return Swal.fire({
        icon: 'success',
        title: title || 'Tudo certo!',
        text: text || '',
        confirmButtonText: 'OK'
      });
    }
    alert(title + (text ? ('\n' + text) : ''));
    return Promise.resolve();
  }
  function sErr(title, htmlOrText) {
    if (global.Swal && Swal.fire) {
      return Swal.fire({
        icon: 'error',
        title: title || 'Erro',
        html: htmlOrText || '',
        confirmButtonText: 'OK'
      });
    }
    alert((title || 'Erro') + (htmlOrText ? ('\n' + (typeof htmlOrText === 'string' ? htmlOrText : '')) : ''));
    return Promise.resolve();
  }

  function requireRoutes() {
    var ok = !!R && !!R.historicoTpl && !!R.produtosSel2 &&
             !!R.depositosSelTpl && !!R.galpoesSelTpl && !!R.locaisSelTpl;
    if (!ok) console.error('[Agrupamento] Rotas incompletas', R);
    if (!R.produtosPorEndereco) console.warn('[Agrupamento] produtosPorEndereco ausente (Select2 dos componentes sem saldo por endereço).');
    if (!R.confirmarAll) console.warn('[Agrupamento] confirmarAll ausente – usarei fallback legado (store + itens + confirmar).');
    return ok;
  }

  // ---------- helpers de quantidade ----------
  function getQtdMae() { return Number($('#qtd_mae').val() || 0); }
  function updateRowTotal($tr) {
    var qpm   = Number($tr.find('.inp-qpm').val() || 0);
    var total = (qpm * getQtdMae()) || 0;
    $tr.find('.inp-qt').val(total.toFixed(3));
  }

  // ---------- helpers ----------
  function normalizeResults(data) {
    return (data && Array.isArray(data.results)) ? data.results : (Array.isArray(data) ? data : []);
  }

  function postJson(url, body) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': CSRF()
      },
      body: JSON.stringify(body)
    }).then(async (r) => {
      const ct = (r.headers.get('content-type') || '').toLowerCase();
      if (ct.includes('application/json')) {
        return await r.json();           // lê o body UMA única vez
      }
      const txt = await r.text();        // HTML (419/500/etc.)
      return { ok:false, message: txt || ('HTTP ' + r.status) };
    });
  }

  // ---------- estado do botão Confirmar ----------
  function updateConfirmState() {
    var hasMae   = !!$('#produto_mae_id').val();
    var depOk    = !!$('#destino_deposito_id').val();
    var galOk    = !!$('#destino_galpao_id').val();
    var locOk    = !!$('#destino_local_id').val();
    var hasRow   = $('#tbl_itens tbody tr').length > 0;
    $('#btn_confirmar').prop('disabled', !(hasMae && depOk && galOk && locOk && hasRow));
  }

  // ========== Select2 Produto Mãe ==========
  function initSelect2ProdutoMae() {
    var $el = $('#produto_mae_id');
    if (!$el.length) return;
    $el.select2({
      theme: 'bootstrap-5',
      ajax: {
        url: R.produtosSel2, dataType: 'json', delay: 250,
        data: p => ({ q: p.term || '' }),
        processResults: d => d
      },
      placeholder: 'Buscar por SKU ou Nome...',
      width: '100%'
    }).on('change', updateConfirmState);
  }

  // ========== DESTINO ==========
  function fillSelect(el, rows, vk, lk, first) {
    if (!el) return;
    var opts = ['<option value="">' + (first || 'Selecione...') + '</option>'];
    (rows || []).forEach(r => opts.push('<option value="' + r[vk] + '">' + r[lk] + '</option>'));
    el.innerHTML = opts.join('');
  }
  function normArrayPayload(d, keys) {
    if (Array.isArray(d)) return d;
    for (var i=0;i<keys.length;i++) if (Array.isArray(d && d[keys[i]])) return d[keys[i]];
    if (Array.isArray(d && d.data)) return d.data;
    return [];
  }
  function loadDepositosDestino() {
    var sel = $id('destino_deposito_id');
    if (!sel) return;
    sel.innerHTML = '<option value="">Carregando...</option>';
    fetch(R.depositosSelTpl, { headers:{ 'Accept':'application/json' } })
      .then(r => r.json())
      .then(d => {
        var rows = Array.isArray(d) ? d : (d.depositos || []);
        rows = rows.map(x => ({ id:x.id, nome:x.nome }));
        fillSelect(sel, rows, 'id', 'nome', 'Depósito');
      })
      .catch(() => sel.innerHTML = '<option value="">(erro)</option>');
  }
  function bindCascatasDestino() {
    var dep = $id('destino_deposito_id'), gal = $id('destino_galpao_id'), loc = $id('destino_local_id');
    if (!dep || !gal || !loc) return;

    dep.addEventListener('change', function () {
      gal.innerHTML = '<option value="">Selecione...</option>';
      loc.innerHTML = '<option value="">Selecione...</option>';
      updateConfirmState();
      if (!dep.value) return;
      fetch(rt(R.galpoesSelTpl, dep.value))
        .then(r=>r.json())
        .then(d=>{
          var rows = normArrayPayload(d, ['galpoes','rows']).map(g => ({ id:g.id, nome:g.nome||g.descricao||g.galpao }));
          fillSelect(gal, rows, 'id', 'nome', 'Galpão');
        })
        .catch(()=> gal.innerHTML = '<option value="">(erro)</option>');
    });

    gal.addEventListener('change', function () {
      loc.innerHTML = '<option value="">Selecione...</option>';
      updateConfirmState();
      if (!gal.value) return;
      fetch(rt(R.locaisSelTpl, gal.value))
        .then(r=>r.json())
        .then(d=>{
          var rows = normArrayPayload(d, ['locais','rows']).map(l => ({
            id:l.id,
            nome:l.nome||l.local||(l.rua ? (l.rua+' / '+(l.local||'')) : ('Local '+l.id))
          }));
          fillSelect(loc, rows, 'id', 'nome', 'Local');
        })
        .catch(()=> loc.innerHTML = '<option value="">(erro)</option>');
    });

    loc.addEventListener('change', updateConfirmState);
  }

  // ========== ORIGEM POR LINHA ==========
  function getRowOrigem($tr){ return { dep:$tr.find('.sel-dep').val(), gal:$tr.find('.sel-gal').val(), loc:$tr.find('.sel-loc').val() }; }
  function origemOk(o){ return !!(o.dep && o.gal && o.loc); }

  function fillSelectEl($el, rows, first){
    var opts = ['<option value="">' + (first || 'Selecione...') + '</option>'];
    (rows || []).forEach(r => opts.push('<option value="'+r.id+'">'+r.nome+'</option>'));
    $el.html(opts.join(''));
  }
  function loadDepositosLinha($tr){
    var $dep=$tr.find('.sel-dep'), $gal=$tr.find('.sel-gal'), $loc=$tr.find('.sel-loc');
    $dep.html('<option value="">Carregando...</option>'); $gal.html('<option value="">Galpão</option>'); $loc.html('<option value="">Local</option>');
    fetch(R.depositosSelTpl, { headers:{ 'Accept':'application/json' } })
      .then(r=>r.json())
      .then(d=>{
        var rows=(Array.isArray(d)?d:(d.depositos||[])).map(x=>({id:x.id,nome:x.nome}));
        fillSelectEl($dep, rows, 'Depósito');
      })
      .catch(()=> $dep.html('<option value="">(erro)</option>'));
  }
  function loadGalpoesLinha($tr, depId){
    var $gal=$tr.find('.sel-gal'), $loc=$tr.find('.sel-loc');
    $gal.html('<option value="">Carregando...</option>'); $loc.html('<option value="">Local</option>');
    fetch(rt(R.galpoesSelTpl, depId))
      .then(r=>r.json())
      .then(d=>{
        var rows=(d && d.galpoes? d.galpoes:[]).map(g=>({id:g.id, nome:g.nome||g.descricao||g.galpao}));
        fillSelectEl($gal, rows, 'Galpão');
      })
      .catch(()=> $gal.html('<option value="">(erro)</option>'));
  }
  function loadLocaisLinha($tr, galId){
    var $loc=$tr.find('.sel-loc');
    $loc.html('<option value="">Carregando...</option>');
    fetch(rt(R.locaisSelTpl, galId))
      .then(r=>r.json())
      .then(d=>{
        var rows=(d && d.locais? d.locais:[]).map(l=>{
          var nome = l.nome || l.local || (l.rua ? (l.rua + ' / ' + (l.local || '')) : ('Local ' + l.id));
          return { id:l.id, nome:nome };
        });
        fillSelectEl($loc, rows, 'Local');
      })
      .catch(()=> $loc.html('<option value="">(erro)</option>'));
  }

  function bindSelect2ProdutoLinha($tr){
    var $sel=$tr.find('.sel2-prod'); try{ $sel.select2('destroy'); }catch(_){}
    var pode = !R.produtosPorEndereco || origemOk(getRowOrigem($tr));
    if (!pode){
      $sel.prop('disabled',true).html('<option value="">Defina a origem desta linha</option>');
      return;
    }
    $sel.prop('disabled',false).select2({
      theme:'bootstrap-5',
      ajax:{
        url: R.produtosPorEndereco || R.produtosSel2, dataType:'json', delay:250,
        data: function(p){
          var o=getRowOrigem($tr), payload={ q:p.term||'' };
          if (R.produtosPorEndereco){
            payload.deposito_id=o.dep||'';
            payload.galpao_id  =o.gal||'';
            payload.local_id   =o.loc||'';
          }
          return payload;
        },
        processResults: d => ({ results: normalizeResults(d) })
      },
      placeholder:'Componente (SKU / Nome)...',
      templateResult: function(item){
        if (!item.id) return item.text;
        var saldo = (typeof item.saldo!=='undefined')
          ? ' <span class="badge bg-light text-muted ms-2">Saldo: '+Number(item.saldo).toLocaleString('pt-BR',{minimumFractionDigits:3,maximumFractionDigits:3})+'</span>' : '';
        return $('<div class="d-flex justify-content-between"><span>'+(item.text||'')+'</span>'+saldo+'</div>');
      },
      width:'100%'
    });
  }
  function refreshAllRowSelect2(){ $('#tbl_itens tbody tr').each(function(){ bindSelect2ProdutoLinha($(this)); }); }

  // ========== Itens ==========
  var $tbody;
  function recalcFooters(){
    var totalQtd=0, totalCusto=0;
    $('#tbl_itens tbody tr').each(function(){
      var qt=Number($(this).find('.inp-qt').val()||0);
      var cu=Number($(this).find('.inp-custo').val()||0);
      totalQtd+=qt; totalCusto+=(cu*qt);
    });
    $('#ft_qtd_total').text(fmt3(totalQtd));
    $('#ft_custo_total').text(fmt2(totalCusto));
  }

  function bindAddRow(){
    $('#btn_add_row').on('click', function(){
      var rowId='r'+Date.now();
      var tr=$(
        '<tr data-r="'+rowId+'">'+
          '<td class="text-muted">#</td>'+
          '<td style="min-width:340px">'+
            '<select class="form-select form-select-sm sel2-prod"></select>'+
            '<div class="row g-1 mt-1">'+
              '<div class="col-4"><select class="form-select form-select-sm sel-dep"><option value="">Depósito</option></select></div>'+
              '<div class="col-4"><select class="form-select form-select-sm sel-gal"><option value="">Galpão</option></select></div>'+
              '<div class="col-4"><select class="form-select form-select-sm sel-loc"><option value="">Local</option></select></div>'+
            '</div>'+
          '</td>'+
          '<td class="text-end"><input type="number" step="0.001" min="0.001" class="form-control form-control-sm inp-qpm" placeholder="0,000" value="1.000"></td>'+
          '<td class="text-end"><input type="number" step="0.001" min="0.000" class="form-control form-control-sm inp-qt" placeholder="0,000" value="0.000" readonly></td>'+
          '<td class="text-end"><input type="number" step="0.01" min="0" class="form-control form-control-sm inp-custo" placeholder="0,00"></td>'+
          '<td class="text-center"><button class="btn btn-sm btn-outline-danger btn-del-item" title="Remover"><i class="fa-solid fa-xmark"></i></button></td>'+
        '</tr>'
      );
      $tbody.append(tr);
      loadDepositosLinha(tr);
      bindSelect2ProdutoLinha(tr);
      updateRowTotal(tr);
      recalcFooters();
      updateConfirmState();
    });

    $tbody.on('change','.sel-dep',function(){
      var $tr=$(this).closest('tr'), depId=$(this).val();
      $tr.find('.sel-gal').html('<option value="">Galpão</option>');
      $tr.find('.sel-loc').html('<option value="">Local</option>');
      if (depId) loadGalpoesLinha($tr, depId);
      bindSelect2ProdutoLinha($tr);
    });
    $tbody.on('change','.sel-gal',function(){
      var $tr=$(this).closest('tr'), galId=$(this).val();
      $tr.find('.sel-loc').html('<option value="">Local</option>');
      if (galId) loadLocaisLinha($tr, galId);
      bindSelect2ProdutoLinha($tr);
    });
    $tbody.on('change','.sel-loc',function(){ bindSelect2ProdutoLinha($(this).closest('tr')); });

    $tbody.on('input','.inp-qpm',function(){ updateRowTotal($(this).closest('tr')); recalcFooters(); });
    $tbody.on('input','.inp-custo', recalcFooters);

    $tbody.on('click','.btn-del-item',function(){
      $(this).closest('tr').remove();
      recalcFooters();
      updateConfirmState();
    });
  }

  // ========== Histórico ==========
  function loadHistorico(){
    var agpId=$id('agp_id').value; if(!agpId) return Promise.resolve();
    return fetch(rt(R.historicoTpl, agpId))
      .then(r=>r.json())
      .then(json=>{
        if (!json || json.ok!==true) return;
        var tb=$('#tbl_hist tbody'); tb.empty();
        (json.rows||[]).forEach(function(r){
          tb.append(
            '<tr>'+
              '<td>'+(r.data_agrupamento||'')+'</td>'+
              '<td>'+(r.lote||'')+'</td>'+
              '<td>'+(r.produto_mae||'')+'</td>'+
              '<td class="text-end">'+fmt3(r.qtd_mae||0)+'</td>'+
              '<td>'+(r.produto_filho||'')+'</td>'+
              '<td class="text-end">'+fmt3(r.qtd_total||0)+'</td>'+
              '<td class="text-end">'+fmt2(r.custo_unit||0)+'</td>'+
            '</tr>'
          );
        });
        if ((json.rows||[]).length>0) $('#card_historico').removeClass('d-none');
      })
      .catch(e=>console.error('[Agrupamento] historico falhou:', e));
  }

  // >>>>> ZERAR O FORMULÁRIO PARA NOVO AGRUPAMENTO (mantendo histórico na tela) <<<<<
  function resetForNewAgp(){
    $('#agp_id').val('');
    $('#produto_mae_id').val(null).trigger('change');
    try {
      var today = new Date();
      var y = today.getFullYear();
      var m = String(today.getMonth()+1).padStart(2,'0');
      var d = String(today.getDate()).padStart(2,'0');
      $('#data_agrupamento').val(`${y}-${m}-${d}`);
    } catch(_) {}
    $('#qtd_mae').val('1.000');
    $('#lote').val('');

    $('#destino_deposito_id').val('');
    $('#destino_galpao_id').html('<option value="">Selecione o depósito...</option>');
    $('#destino_local_id').html('<option value="">Selecione o galpão...</option>');

    $('#tbl_itens tbody').empty();
    recalcFooters();

    $('#btn_add_row').prop('disabled', false);
    updateConfirmState();
  }

  // ========== Confirmar ==========
  function coletarItensDaTabela(){
    var itens=[], erros=[];
    $('#tbl_itens tbody tr').each(function(idx){
      var $tr=$(this);
      var produto=$tr.find('.sel2-prod').val();
      var o=getRowOrigem($tr);
      var qpm=Number($tr.find('.inp-qpm').val()||0);
      updateRowTotal($tr);
      var qt=Number($tr.find('.inp-qt').val()||0);
      var custo=$tr.find('.inp-custo').val();

      if (!produto) erros.push('Linha '+(idx+1)+': selecione o componente.');
      else if (!origemOk(o)) erros.push('Linha '+(idx+1)+': defina Depósito/Galpão/Local de origem.');
      else if (qpm<=0 || qt<=0) erros.push('Linha '+(idx+1)+': quantidades inválidas.');
      else itens.push({
        produto_filho_id: Number(produto),
        qtd_por_mae: qpm,
        qtd_total: qt,
        custo_unit: (custo!=='' && custo!=null) ? Number(custo) : null,
        origem_deposito_id: Number(o.dep),
        origem_galpao_id:   Number(o.gal),
        origem_local_id:    Number(o.loc)
      });
    });
    return { itens, erros };
  }

  function confirmarAll(payload){ return postJson(R.confirmarAll, payload); }

  // Fallback antigo (se não houver endpoint confirmarAll no backend)
  function confirmarPorFluxoLegado(payload){
    const h = payload.cabecalho;
    return postJson(R.store, {
      id: null,
      produto_mae_id: h.produto_mae_id,
      data_agrupamento: h.data_agrupamento,
      qtd_mae: h.qtd_mae,
      origem_deposito_id: payload.itens[0]?.origem_deposito_id || 0,
      origem_galpao_id:   payload.itens[0]?.origem_galpao_id   || 0,
      origem_local_id:    payload.itens[0]?.origem_local_id    || 0,
      destino_deposito_id: h.destino_deposito_id,
      destino_galpao_id:   h.destino_galpao_id,
      destino_local_id:    h.destino_local_id,
      fornecedor_id: null, observacoes: null
    }).then(function(r1){
      if (!r1 || r1.ok!==true) throw new Error(r1 && r1.message || 'Falha no store');
      var agpId=r1.id, seq=Promise.resolve();
      payload.itens.forEach(function(it){
        seq = seq.then(function(){
          return postJson(rt(R.itensAddTpl, agpId), {
            produto_filho_id: it.produto_filho_id,
            qtd_por_mae: it.qtd_por_mae,
            qtd_total: it.qtd_total,
            custo_unit: it.custo_unit,
            lote_origem: null
          }).then(ri => { if (!ri || ri.ok!==true) throw new Error('Falha ao inserir item'); });
        });
      });
      return seq.then(()=> postJson(rt(R.confirmarTpl, agpId), {}))
                .then(rc => { if (!rc || rc.ok!==true) throw new Error('Falha ao confirmar'); return { ok:true, id:agpId, cabecalho:r1.cabecalho||null }; });
    }).catch(e => ({ ok:false, message:e.message || String(e) }));
  }

  function bindConfirmar(){
    $('#btn_confirmar').on('click', function(){
      var destDep=$('#destino_deposito_id').val(),
          destGal=$('#destino_galpao_id').val(),
          destLoc=$('#destino_local_id').val();
      if (!destDep || !destGal || !destLoc){
        sErr('Destino incompleto', 'Defina Depósito, Galpão e Local do destino.');
        return;
      }
      new bootstrap.Modal(document.getElementById('modal_confirmar')).show();
    });

    $('#btn_do_confirmar').on('click', function(){
      var produtoMae=$('#produto_mae_id').val();
      if (!produtoMae){
        sErr('Produto Mãe', 'Selecione o Produto Mãe.');
        return;
      }

      var { itens, erros } = coletarItensDaTabela();
      if (erros.length){
        sErr('Validação', erros.join('<br>'));
        return;
      }
      if (itens.length===0){
        sErr('Itens', 'Adicione ao menos um componente.');
        return;
      }

      var payload = {
        cabecalho: {
          produto_mae_id: Number(produtoMae),
          data_agrupamento: $id('data_agrupamento').value,
          qtd_mae: Number($id('qtd_mae').value || 0),
          destino_deposito_id: Number($('#destino_deposito_id').val()),
          destino_galpao_id:   Number($('#destino_galpao_id').val()),
          destino_local_id:    Number($('#destino_local_id').val())
        },
        itens: itens
      };

      var doConfirm = R.confirmarAll ? confirmarAll(payload) : confirmarPorFluxoLegado(payload);
      $('#btn_do_confirmar').prop('disabled', true);

      doConfirm.then(function(json){
        $('#btn_do_confirmar').prop('disabled', false);

        if (!json || json.ok!==true){
          if (json && json.errors){
            const msgs=[]; for (const k in json.errors) { msgs.push(json.errors[k].join('<br>')); }
            sErr('Erro ao confirmar', msgs.join('<br>'));
            return;
          }
          sErr('Erro ao confirmar', (json && json.message) ? String(json.message) : 'Falha desconhecida.');
          return;
        }

        // sucesso
        var agpId = json.id || ($id('agp_id').value || null);
        if (agpId) $id('agp_id').value = agpId;
        var lote = (json.cabecalho && json.cabecalho.lote) ? json.cabecalho.lote : '';

        // fecha modal
        bootstrap.Modal.getInstance(document.getElementById('modal_confirmar')).hide();

        // mostra SweetAlert de sucesso; ao fechar, atualiza histórico e reseta form
        sOk('Agrupamento confirmado!', lote ? ('Lote: ' + lote) : '')
          .then(function () {
            return loadHistorico();
          })
          .then(function () {
            $('#card_historico').removeClass('d-none');
            resetForNewAgp();
          });

      }).catch(function(e){
        $('#btn_do_confirmar').prop('disabled', false);
        sErr('Falha ao confirmar', (e && e.message) ? e.message : 'Erro inesperado.');
      });
    });
  }

  // ========== init ==========
  var mountedOnce=false;
  function init(){
    if (mountedOnce) return;
    if (!requireRoutes()) return;

    initSelect2ProdutoMae();
    loadDepositosDestino();
    bindCascatasDestino();

    $tbody = $('#tbl_itens tbody');
    bindAddRow();

    bindConfirmar();

    $('#qtd_mae').on('input', function () {
      $('#tbl_itens tbody tr').each(function(){ updateRowTotal($(this)); });
      recalcFooters();
    });

    refreshAllRowSelect2();
    updateConfirmState();

    mountedOnce=true;
  }

  global.AgrupamentoPage = { init };
})(window);
