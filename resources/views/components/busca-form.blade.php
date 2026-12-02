@props([
    'valor' => '',
    'grande' => false,
    'autofocus' => false,
])

<form action="{{ route('resultados') }}" method="GET" role="search" {{ $attributes }}>
    <label for="busca-q" class="sr-only">O que você quer pesquisar?</label>

    <div @class([
        'flex items-center gap-2 border border-ps-line bg-ps-surface transition focus-within:border-brand-500 focus-within:ring-4 focus-within:ring-brand-500/15',
        'rounded-2xl p-2 shadow-[0_10px_40px_-14px_rgb(0_0_0/0.28)]' => $grande,
        'rounded-xl p-1.5 shadow-sm' => ! $grande,
    ])>
        <flux:icon.magnifying-glass @class(['shrink-0 text-ps-faint', 'ms-3 size-5' => $grande, 'ms-2.5 size-4.5' => ! $grande]) />

        <input
            id="busca-q"
            name="q"
            type="search"
            value="{{ $valor }}"
            required
            minlength="2"
            maxlength="200"
            autocomplete="off"
            enterkeyhint="search"
            placeholder="Ex.: redes neurais convolucionais"
            @if ($autofocus) autofocus @endif
            @class([
                'min-w-0 flex-1 bg-transparent px-1 outline-none placeholder:text-ps-faint',
                'py-3 text-base' => $grande,
                'py-2 text-[0.95rem]' => ! $grande,
            ])
        >

        <button type="submit" @class(['ps-btn ps-btn-primary', 'px-6 py-3' => $grande])>Pesquisar</button>
    </div>
</form>
