<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('ui.cryptids.edit_title') }} — {{ $cryptid->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-stone-950 text-stone-100 antialiased">
    <main class="mx-auto max-w-3xl space-y-8 px-4 py-10">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-emerald-400">{{ __('ui.cryptids.edit_title') }}</h1>
                <p class="mt-2 text-sm text-stone-400">{{ $cryptid->name }}</p>
            </div>
            <a href="{{ route('cryptids.index') }}"
               class="rounded border border-stone-700 px-4 py-2 text-sm text-stone-300 transition hover:border-emerald-500 hover:text-emerald-400">
                {{ __('ui.cryptids.back_to_registry') }}
            </a>
        </header>

        <section class="rounded-xl border border-stone-800 bg-stone-900 p-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                @if ($cryptid->imageUrl())
                    <img src="{{ $cryptid->imageUrl() }}" alt="{{ $cryptid->name }}"
                         class="h-32 w-full rounded-lg object-cover ring-1 ring-stone-700 sm:w-48">
                @endif
                <div class="space-y-2 text-sm text-stone-400">
                    <p>
                        <span class="text-stone-500">{{ __('ui.cryptids.location') }}:</span>
                        {{ $cryptid->location }}
                    </p>
                    <p>
                        <span class="text-stone-500">{{ __('ui.cryptids.danger_level') }}:</span>
                        {{ $cryptid->danger_level }} / 10
                    </p>
                    <p>
                        <span class="text-stone-500">{{ __('ui.cryptids.credibility_score') }}:</span>
                        {{ $cryptid->credibility_score }} / 100
                    </p>
                    <p class="text-xs text-stone-500">{{ __('ui.cryptids.credibility_hint') }}</p>
                </div>
            </div>

            @include('cryptids._form', ['cryptid' => $cryptid])
        </section>
    </main>
</body>
</html>
