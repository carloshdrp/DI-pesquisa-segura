<x-layouts::app :title="$titulo">
    <x-slot:head>
        <meta name="robots" content="noindex, nofollow">
    </x-slot:head>

    <div class="mx-auto w-full max-w-3xl">
        <header>
            <p class="ps-eyebrow flex items-center gap-1.5"><flux:icon.link class="size-3.5" /> Compartilhado com você</p>
            <h1 class="mt-2 font-display text-4xl font-medium tracking-tight text-balance">{{ $titulo }}</h1>
            <p class="mt-2 text-ps-muted">Uma seleção de {{ $paginas->count() === 1 ? 'resultado' : 'resultados' }} do {{ config('app.name') }}. Os links levam aos sites de origem.</p>
        </header>

        <ul class="mt-8 flex flex-col gap-4">
            @forelse ($paginas as $pagina)
                <li>
                    <article class="ps-card p-5 sm:p-6">
                        <p class="flex items-center gap-1.5 text-xs text-ps-faint">
                            <flux:icon.globe-alt class="size-3.5" />
                            {{ parse_url($pagina->ds_url, PHP_URL_HOST) }}
                        </p>

                        <h2 class="mt-1.5 font-display text-xl leading-snug font-semibold text-pretty">
                            <a href="{{ $pagina->ds_url }}" target="_blank" rel="noopener noreferrer nofollow" class="text-brand-800 decoration-brand-700/30 underline-offset-4 hover:underline dark:text-brand-200">
                                {{ $pagina->ds_titulo }}
                            </a>
                        </h2>

                        @if ($pagina->ds_resumo)
                            <p class="mt-2 text-[0.95rem] leading-relaxed text-ps-muted">{{ $pagina->ds_resumo }}</p>
                        @endif

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-ps-line pt-3">
                            <x-selo-fonte :nome="$pagina->fonte->nm_fonte" :nota="$pagina->fonte->nr_credibilidade" />
                            <a href="{{ $pagina->ds_url }}" target="_blank" rel="noopener noreferrer nofollow" class="ps-btn ps-btn-ghost ps-btn-sm">
                                Abrir fonte <flux:icon.arrow-top-right-on-square class="size-3.5" />
                            </a>
                        </div>
                    </article>
                </li>
            @empty
                <li class="ps-card flex flex-col items-center px-6 py-14 text-center">
                    <span class="flex size-14 items-center justify-center rounded-2xl bg-ps-sunken text-ps-muted"><flux:icon.inbox class="size-7" /></span>
                    <p class="mt-4 text-ps-muted">Este grupo ainda não tem favoritos.</p>
                </li>
            @endforelse
        </ul>

        @guest
            <aside class="mt-10 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-brand-800 p-6 text-brand-50 dark:bg-brand-900">
                <p class="max-w-md font-display text-xl leading-snug">Quer montar a sua própria biblioteca de pesquisas?</p>
                <a href="{{ route('register') }}" class="ps-btn bg-white text-brand-900 hover:bg-brand-50">Criar conta grátis</a>
            </aside>
        @endguest
    </div>
</x-layouts::app>
