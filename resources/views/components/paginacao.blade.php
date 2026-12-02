{{-- Usa `pag` ({ atual, ultima, total }) e `ir(pagina)` do componente Alpine pai. --}}
<nav x-show="pag.ultima > 1" x-cloak class="flex items-center justify-between gap-3 pt-2" aria-label="Paginação">
    <button type="button" class="ps-btn ps-btn-outline ps-btn-sm" x-on:click="ir(pag.atual - 1)" x-bind:disabled="pag.atual <= 1">
        <flux:icon.chevron-left class="size-4" /> Anterior
    </button>

    <span class="text-sm text-ps-muted">
        Página <strong class="font-semibold text-ps-ink" x-text="pag.atual"></strong>
        de <span x-text="pag.ultima"></span>
    </span>

    <button type="button" class="ps-btn ps-btn-outline ps-btn-sm" x-on:click="ir(pag.atual + 1)" x-bind:disabled="pag.atual >= pag.ultima">
        Próxima <flux:icon.chevron-right class="size-4" />
    </button>
</nav>
