@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title])
    </head>
    <body class="min-h-screen bg-ps-bg font-sans text-ps-ink antialiased">
        <div class="grid min-h-svh lg:grid-cols-[1.05fr_1fr]">
            {{-- Painel de marca (só em telas largas) --}}
            <aside class="relative hidden overflow-hidden bg-brand-900 text-brand-50 lg:flex lg:flex-col lg:justify-between lg:p-12 dark:bg-brand-950">
                <div class="pointer-events-none absolute inset-0 opacity-[0.16]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 22px 22px;"></div>
                <div class="pointer-events-none absolute -bottom-40 -start-32 size-[34rem] rounded-full border border-white/10"></div>
                <div class="pointer-events-none absolute -bottom-24 -start-16 size-[26rem] rounded-full border border-white/10"></div>
                <div class="pointer-events-none absolute -top-24 -end-24 size-80 rounded-full bg-brand-500/20 blur-3xl"></div>

                <a href="{{ route('home') }}" class="relative flex items-center gap-2.5">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                        <x-app-logo-icon class="size-5 fill-current text-white" />
                    </span>
                    <span class="font-display text-xl font-semibold tracking-tight">{{ config('app.name') }}</span>
                </a>

                <div class="relative max-w-md">
                    <p class="font-display text-4xl leading-[1.15] font-medium tracking-tight text-balance">
                        Pesquise com a tranquilidade de quem sabe de onde vem a informação.
                    </p>
                    <ul class="mt-8 space-y-3 text-[0.95rem] text-brand-100">
                        <li class="flex items-start gap-3">
                            <flux:icon.shield-check class="mt-0.5 size-5 shrink-0 text-brand-300" />
                            Fontes acadêmicas abertas, com nota de credibilidade.
                        </li>
                        <li class="flex items-start gap-3">
                            <flux:icon.star class="mt-0.5 size-5 shrink-0 text-brand-300" />
                            Favoritos organizados em grupos e links para compartilhar.
                        </li>
                        <li class="flex items-start gap-3">
                            <flux:icon.clock class="mt-0.5 size-5 shrink-0 text-brand-300" />
                            Histórico das suas buscas, sempre sob o seu controle.
                        </li>
                    </ul>
                </div>

                <p class="relative text-sm text-brand-200/80">Os resultados apontam para o site de origem; nada é hospedado aqui.</p>
            </aside>

            {{-- Formulário --}}
            <div class="flex flex-col items-center justify-center gap-8 p-6 md:p-10">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 lg:hidden">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-brand-700 text-white dark:bg-brand-400 dark:text-brand-950">
                        <x-app-logo-icon class="size-5 fill-current" />
                    </span>
                    <span class="font-display text-xl font-semibold tracking-tight">{{ config('app.name') }}</span>
                </a>

                <div class="w-full max-w-sm">
                    {{ $slot }}
                </div>
            </div>
        </div>

        @fluxScripts
    </body>
</html>
