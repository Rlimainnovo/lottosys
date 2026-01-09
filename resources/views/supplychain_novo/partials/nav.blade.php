{{-- resources/views/supplychain_novo/partials/nav.blade.php --}}
{{-- Menu VERTICAL do módulo (estilo “pill” com Font Awesome) --}}

@php
  $menu        = $scMenu   ?? [];
  $activeKey   = $scActive ?? null;

  // Se não vier $scActive, tenta deduzir pelo nome da rota
  if (!$activeKey && request()->route()) {
      $r = request()->route()->getName() ?? '';
      if (str_starts_with($r, 'sc.manut.chamados')) $activeKey = 'manut-chamados';
      if (str_starts_with($r, 'sc.manut.os'))       $activeKey = 'manut-os';
  }

  // Resolver href real por key
  $resolveHref = function(array $it) {
      $key  = $it['key'] ?? '';
      $href = $it['href'] ?? '#';

      switch ($key) {
          case 'manut-chamados':
              return route('sc.manut.chamados.index');
          case 'manut-os':
              return route('sc.manut.os.index');
          default:
              return $href ?: '#';
      }
  };

  // Determinar ativo
  $isActive = function(string $key) use ($activeKey) {
      if ($activeKey && $activeKey === $key) return true;
      if ($key === 'manut-chamados' && request()->routeIs('sc.manut.chamados.*')) return true;
      if ($key === 'manut-os'       && request()->routeIs('sc.manut.os.*'))       return true;
      return false;
  };
@endphp

<nav class="scn-menu" aria-label="Menu do módulo Supply Chain">
  <div class="menu-header">SUPPLY CHAIN</div>

  <div class="scn-scroll">
    <ul class="menu-groups list-unstyled m-0">
      @foreach($menu as $group)
        @php
          $groupTitle = $group['title'] ?? 'Seção';
          $items      = $group['items'] ?? [];
        @endphp

        <li class="menu-group">
          <div class="menu-title">{{ strtoupper($groupTitle) }}</div>

          <ul class="menu-items">
            @foreach($items as $it)
              @php
                $key    = $it['key']   ?? '';
                $label  = $it['label'] ?? 'Item';
                $icon   = $it['fa']    ?? null;
                $badge  = $it['badge'] ?? null;
                $href   = $resolveHref($it);

                $active = $isActive($key);

                // Classes dinâmicas
                $classes = 'menu-link';
                if ($active) $classes .= ' active';
                if (!empty($it['ajax'])) $classes .= ' js-load'; // só ajax quando marcado no array

                $ariaCur = $active ? 'page' : 'false';
              @endphp

              <li>
                <a href="{{ $href }}"
                   class="{{ $classes }}"
                   data-key="{{ $key }}"
                   data-title="{{ $label }}"
                   data-target="#sc-content"
                   aria-current="{{ $ariaCur }}">
                  @if($icon)
                    <i class="fa-solid {{ $icon }}"></i>
                  @endif
                  <span class="flex-fill">{{ $label }}</span>

                  @if(!is_null($badge))
                    <span class="ms-auto badge bg-secondary rounded-pill">{{ $badge }}</span>
                  @endif
                </a>
              </li>
            @endforeach
          </ul>
        </li>
      @endforeach
    </ul>
  </div>
</nav>
