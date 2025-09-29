/* global window, document, fetch */
(function () {
  "use strict";

  const R = (window.SC_ROUTES && window.SC_ROUTES.mov && window.SC_ROUTES.mov.selects) || {};
  const $dep = () => document.getElementById('sel-deposito');
  const $gal = () => document.getElementById('sel-galpao');
  const $loc = () => document.getElementById('sel-local');

  let DEPOSITOS = [];
  let GALPOES   = []; // {id, nome, deposito_id}
  let LOCAIS    = []; // {id, nome, galpao_id, deposito_id}

  function fillSelect($el, items, {value='id', label='nome', keepValue=true} = {}) {
    if (!$el) return;
    const prev = keepValue ? $el.value : '';
    $el.innerHTML = '<option value="">Todos</option>';
    for (const it of items) {
      const opt = document.createElement('option');
      opt.value = it[value];
      opt.textContent = it[label];
      $el.appendChild(opt);
    }
    if (keepValue && prev && [...$el.options].some(o => o.value === prev)) {
      $el.value = prev;
    }
  }

  async function jget(url) {
    const resp = await fetch(url, {headers: {'X-Requested-With':'XMLHttpRequest'}});
    if (!resp.ok) throw new Error('Falha no fetch: ' + url);
    return await resp.json();
  }

  async function preloadAll() {
    const [deps, gals, locs] = await Promise.all([
      jget(R.depositos),
      jget(R.galpoesAll),
      jget(R.locaisAll)
    ]);
    DEPOSITOS = deps || [];
    GALPOES   = gals  || [];
    LOCAIS    = locs  || [];
  }

  function onDepositoChange() {
    const depId = $dep().value;
    // filtra galpões e locais pelo depósito (se vazio -> todos)
    const gals = depId ? GALPOES.filter(g => String(g.deposito_id) === depId) : GALPOES;
    fillSelect($gal(), gals, {keepValue:false});

    const galId = $gal().value;
    let locs;
    if (galId) {
      locs = LOCAIS.filter(l => String(l.galpao_id) === galId);
    } else if (depId) {
      locs = LOCAIS.filter(l => String(l.deposito_id) === depId);
    } else {
      locs = LOCAIS;
    }
    fillSelect($loc(), locs, {keepValue:false});
  }

  function onGalpaoChange() {
    const galId = $gal().value;

    if (galId) {
      // garante depósito coerente
      const g = GALPOES.find(x => String(x.id) === galId);
      if (g) {
        $dep().value = String(g.deposito_id);
        // com depósito coerente, filtra galpões desse depósito (mantendo o selecionado)
        const gals = GALPOES.filter(x => x.deposito_id === g.deposito_id);
        fillSelect($gal(), gals, {keepValue:true});
      }
      // locais do galpão
      const locs = LOCAIS.filter(l => String(l.galpao_id) === galId);
      fillSelect($loc(), locs, {keepValue:false});
    } else {
      // sem galpão: filtra locais por depósito (se houver)
      const depId = $dep().value;
      const locs = depId ? LOCAIS.filter(l => String(l.deposito_id) === depId) : LOCAIS;
      fillSelect($loc(), locs, {keepValue:false});
    }
  }

  function onLocalChange() {
    const locId = $loc().value;
    if (!locId) return;

    const l = LOCAIS.find(x => String(x.id) === locId);
    if (!l) return;

    // set galpão e depósito coerentes
    $gal().value = String(l.galpao_id);
    const g = GALPOES.find(x => x.id === l.galpao_id);
    if (g) $dep().value = String(g.deposito_id);

    // re-preencher listas coerentes
    const gals = GALPOES.filter(x => x.deposito_id === g.deposito_id);
    fillSelect($gal(), gals, {keepValue:true});
    const locs = LOCAIS.filter(x => x.galpao_id === l.galpao_id);
    fillSelect($loc(), locs, {keepValue:true});
  }

  function attachEvents() {
    $dep() && $dep().addEventListener('change', onDepositoChange);
    $gal() && $gal().addEventListener('change', onGalpaoChange);
    $loc() && $loc().addEventListener('change', onLocalChange);
  }

  async function init() {
    // se a blade ainda não foi injetada, ignore
    if (!$dep() || !$gal() || !$loc()) return;

    await preloadAll();

    fillSelect($dep(), DEPOSITOS, {keepValue:false});
    fillSelect($gal(), GALPOES,   {keepValue:false});
    fillSelect($loc(), LOCAIS,    {keepValue:false});

    attachEvents();
  }

  // expõe e tenta rodar quando a partial é injetada
  window.MOV_SELECTS = { init };
})();
