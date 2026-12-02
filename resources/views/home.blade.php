@php
    $usuario = auth()->user();
    $limiteVisitante = (int) config('busca.limite_anonimo');
    $limiteConta = (int) config('busca.limite_autenticado');
    $diasTopicos = (int) config('busca.topicos.dias');
@endphp

<x-layouts::app :flush="true">
    {{-- Herói --}}
    <section class="relative isolate overflow-hidden">
        <div class="ps-hero-bg absolute inset-0 -z-10" aria-hidden="true"></div>

        <div class="mx-auto w-full max-w-4xl px-4 pt-14 pb-16 text-center sm:px-6 sm:pt-24 sm:pb-20">
            <p class="ps-eyebrow ps-rise" style="--i: 0">Busca acadêmica com fontes verificadas</p>

            <h1 class="ps-rise mt-5 font-display text-[2.6rem] leading-[1.05] font-medium tracking-tight text-balance sm:text-6xl" style="--i: 1">
                Encontre o que é <em class="font-semibold text-brand-700 italic dark:text-brand-300">confiável</em>,<br class="hidden sm:block"> sem o ruído da internet.
            </h1>

            <p class="ps-rise mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-ps-muted text-pretty" style="--i: 2">
                Pesquise em fontes acadêmicas abertas, como OpenAlex, arXiv e Crossref. Cada resultado mostra de onde veio e qual a credibilidade da fonte.
            </p>

            <x-busca-form :grande="true" :autofocus="true" class="ps-rise mx-auto mt-9 max-w-2xl text-start" style="--i: 3" />

            <p class="ps-rise mt-4 text-sm text-ps-muted" style="--i: 4">
                @auth
                    Você pode fazer até <strong class="font-semibold text-ps-ink">{{ $usuario->nr_limite_busca_dia }} buscas por dia</strong>.
                @else
                    Sem cadastro, até <strong class="font-semibold text-ps-ink">{{ $limiteVisitante }} buscas por dia</strong>.
                    <a href="{{ route('register') }}" class="ps-link">Crie uma conta</a> e tenha {{ $limiteConta }}.
                @endauth
            </p>

            {{-- Tópicos em alta --}}
            <div
                x-data="topicos({ urls: { topicos: @js(route('topicos.index', absolute: false)) } })"
                x-show="carregando || itens.length > 0"
                class="ps-rise mt-10"
                style="--i: 5"
            >
                <p class="text-xs font-semibold tracking-[0.14em] text-ps-faint uppercase">Em alta nos últimos {{ $diasTopicos }} dias</p>

                <div class="mt-3 flex flex-wrap justify-center gap-2" x-show="carregando" aria-hidden="true">
                    <span class="ps-skeleton h-9 w-28 rounded-full"></span>
                    <span class="ps-skeleton h-9 w-36 rounded-full"></span>
                    <span class="ps-skeleton h-9 w-24 rounded-full"></span>
                    <span class="ps-skeleton h-9 w-32 rounded-full"></span>
                </div>

                <ul class="mt-3 flex flex-wrap justify-center gap-2" x-show="! carregando" x-cloak>
                    <template x-for="topico in itens" :key="topico.termo">
                        <li>
                            <a class="ps-chip" :href="urlBusca(@js(route('resultados', absolute: false)), topico.termo)">
                                <flux:icon.fire class="size-4 text-amber-500" />
                                <span x-text="topico.termo"></span>
                                <span class="text-xs text-ps-faint" x-text="topico.total"></span>
                            </a>
                        </li>
                    </template>
                </ul>
            </div>
        </div>
    </section>

    {{-- Como funciona --}}
    <section class="border-y border-ps-line bg-ps-sunken/60">
        <div class="mx-auto grid w-full max-w-6xl gap-12 px-4 py-16 sm:px-6 lg:grid-cols-[1.1fr_1fr] lg:items-center lg:py-20">
            <div>
                <p class="ps-eyebrow">Como funciona</p>
                <h2 class="mt-3 font-display text-3xl font-medium tracking-tight text-balance sm:text-4xl">Pensado para você confiar no que encontra.</h2>

                <ol class="mt-10 space-y-8">
                    @foreach ([
                        ['Fontes com nota de credibilidade', 'Cada fonte recebe uma nota de 0 a 10. Ela pesa na ordem dos resultados, junto com a relevância do texto para a sua busca.'],
                        ['Busca protegida', 'Termos ligados a conteúdo impróprio ou perigoso são bloqueados antes mesmo de a busca acontecer.'],
                        ['Sempre na origem', 'Você vê o título, um resumo e o link do site original. Nada é copiado nem hospedado por aqui.'],
                    ] as $i => [$titulo, $texto])
                        <li class="flex gap-5">
                            <span class="font-display text-3xl leading-none font-medium text-brand-600/70 tabular-nums dark:text-brand-300/70">{{ sprintf('%02d', $i + 1) }}</span>
                            <div>
                                <h3 class="text-lg font-semibold">{{ $titulo }}</h3>
                                <p class="mt-1 leading-relaxed text-ps-muted">{{ $texto }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>

            {{-- Exemplo ilustrativo de resultado --}}
            <div class="relative mx-auto w-full max-w-md" aria-hidden="true">
                <div class="absolute -inset-4 -z-10 rounded-[2rem] bg-brand-500/10 blur-2xl"></div>
                <p class="mb-3 text-center text-xs font-semibold tracking-[0.14em] text-ps-faint uppercase">Exemplo ilustrativo</p>

                <article class="ps-card rotate-[1.2deg] p-5 shadow-xl">
                    <p class="text-xs text-ps-faint">openalex.org</p>
                    <h3 class="mt-1 font-display text-xl leading-snug font-semibold text-brand-800 dark:text-brand-200">Redes neurais convolucionais: uma revisão</h3>
                    <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-ps-muted">Revisamos as principais arquiteturas e discutimos aplicações em visão computacional, saúde e ciências do clima.</p>
                    <div class="mt-4 flex items-center justify-between border-t border-ps-line pt-3">
                        <x-selo-fonte nome="OpenAlex" :nota="9" />
                        <span class="ps-badge"><flux:icon.star class="size-3.5" /> Salvar</span>
                    </div>
                </article>

                <article class="ps-card -mt-2 ms-6 -rotate-[1.4deg] p-5 opacity-80 shadow-md">
                    <p class="text-xs text-ps-faint">arxiv.org</p>
                    <h3 class="mt-1 font-display text-lg leading-snug font-semibold">Aprendizado profundo para classificação de imagens</h3>
                    <div class="mt-3 flex items-center justify-between border-t border-ps-line pt-3">
                        <x-selo-fonte nome="arXiv" :nota="8" />
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- Chamada final --}}
    <section class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
        <div class="relative overflow-hidden rounded-3xl bg-brand-800 px-6 py-12 text-brand-50 sm:px-12 dark:bg-brand-900">
            <div class="pointer-events-none absolute inset-0 opacity-[0.14]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 22px 22px;"></div>
            <div class="pointer-events-none absolute -end-20 -top-20 size-72 rounded-full border border-white/10"></div>
            <div class="pointer-events-none absolute -end-8 -top-8 size-48 rounded-full border border-white/10"></div>

            <div class="relative grid gap-8 lg:grid-cols-[1.2fr_1fr] lg:items-center">
                <div>
                    @auth
                        <h2 class="font-display text-3xl font-medium tracking-tight text-balance sm:text-4xl">Suas pesquisas, organizadas.</h2>
                        <p class="mt-3 max-w-xl text-brand-100">Volte ao painel para ver seu histórico, seus favoritos e os grupos que você criou.</p>
                        <a href="{{ route('dashboard') }}" class="ps-btn mt-7 bg-white text-brand-900 hover:bg-brand-50">Ir para o painel <flux:icon.arrow-right class="size-4" /></a>
                    @else
                        <h2 class="font-display text-3xl font-medium tracking-tight text-balance sm:text-4xl">Crie sua conta e guarde o que importa.</h2>
                        <p class="mt-3 max-w-xl text-brand-100">É gratuito. Você ganha mais buscas por dia e ferramentas para organizar o que encontrar.</p>
                        <div class="mt-7 flex flex-wrap gap-3">
                            <a href="{{ route('register') }}" class="ps-btn bg-white text-brand-900 hover:bg-brand-50">Criar conta grátis</a>
                            <a href="{{ route('login') }}" class="ps-btn text-white ring-1 ring-white/30 hover:bg-white/10">Já tenho conta</a>
                        </div>
                    @endauth
                </div>

                <ul class="space-y-3 text-[0.95rem]">
                    @foreach ([
                        [$limiteConta.' buscas por dia (visitantes têm '.$limiteVisitante.')', 'magnifying-glass'],
                        ['Favoritos em grupos que você nomeia', 'star'],
                        ['Links para compartilhar, que você pode revogar', 'link'],
                        ['Histórico que você apaga quando quiser', 'clock'],
                    ] as [$texto, $icone])
                        <li class="flex items-center gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/15">
                                <x-dynamic-component :component="'flux::icon.'.$icone" class="size-4 text-brand-200" />
                            </span>
                            {{ $texto }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
</x-layouts::app>
