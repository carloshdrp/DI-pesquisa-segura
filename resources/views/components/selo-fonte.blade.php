@props([
    'nome',
    'nota',
])

@php
    $nota = max(0, min(10, (int) $nota));
    $cor = $nota >= 8 ? 'bg-brand-600 dark:bg-brand-400' : ($nota >= 5 ? 'bg-amber-500' : 'bg-rose-500');
    $rotulo = $nota >= 8 ? 'alta' : ($nota >= 5 ? 'média' : 'baixa');
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 text-xs text-ps-muted']) }} title="Credibilidade {{ $rotulo }} ({{ $nota }}/10)">
    <span class="font-medium text-ps-ink">{{ $nome }}</span>
    <span class="ps-meter" role="img" aria-label="Credibilidade {{ $nota }} de 10"><span class="{{ $cor }}" style="width: {{ $nota * 10 }}%"></span></span>
    <span>{{ $nota }}/10</span>
</span>
