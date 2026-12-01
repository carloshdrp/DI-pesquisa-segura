@props([
    'title',
    'description',
])

<div class="flex w-full flex-col gap-1.5 text-center lg:text-start">
    <h1 class="font-display text-3xl font-semibold tracking-tight">{{ $title }}</h1>
    <p class="text-[0.95rem] text-ps-muted">{{ $description }}</p>
</div>
