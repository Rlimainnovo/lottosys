{{-- resources/views/components/info.blade.php --}}
@props(['label' => '', 'value' => '—'])
<div {{ $attributes->merge(['class' => 'col-12 col-md-6 col-xl-4']) }}>
  <div class="info-pair">
    <span class="info-label">{{ $label }}</span>
    <span class="info-value">{{ $value }}</span>
  </div>
</div>