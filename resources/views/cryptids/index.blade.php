<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('ui.cryptids.title') }} — {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-stone-950 text-stone-100 antialiased">
    <main class="mx-auto max-w-5xl space-y-8 px-4 py-10">
        <header class="space-y-3">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight text-emerald-400">{{ __('ui.cryptids.title') }}</h1>
                    <p class="mt-2 max-w-2xl text-sm text-stone-400">{{ __('ui.cryptids.intro') }}</p>
                </div>
                <a href="{{ route('home') }}" class="rounded border border-stone-700 px-4 py-2 text-sm text-stone-300 transition hover:border-emerald-500 hover:text-emerald-400">
                    {{ __('ui.cryptids.back_home') }}
                </a>
            </div>
        </header>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-700 bg-emerald-950/60 px-4 py-3 text-sm text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        @if ($created)
            <section class="rounded-xl border border-emerald-700 bg-emerald-950/40 p-6">
                <h2 class="text-lg font-semibold text-emerald-300">{{ __('ui.cryptids.created_title') }}</h2>
                <div class="mt-4 flex flex-col gap-5 sm:flex-row">
                    @if (! empty($created['image_path']))
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($created['image_path']) }}"
                             alt="{{ $created['name'] }}"
                             class="h-32 w-full rounded-lg object-cover ring-1 ring-emerald-700 sm:w-48">
                    @endif
                    <dl class="grid flex-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-stone-500">{{ __('ui.cryptids.name') }}</dt>
                            <dd class="mt-1 font-medium">{{ $created['name'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-stone-500">{{ __('ui.cryptids.location') }}</dt>
                            <dd class="mt-1 font-medium">{{ $created['location'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-stone-500">{{ __('ui.cryptids.danger_level') }}</dt>
                            <dd class="mt-1 font-medium">{{ $created['danger_level'] }} / 10</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-stone-500">{{ __('ui.cryptids.credibility_score') }}</dt>
                            <dd class="mt-1 font-medium">{{ $created['credibility_score'] }} / 100</dd>
                        </div>
                    </dl>
                </div>
            </section>
        @endif

        <section class="rounded-xl border border-stone-800 bg-stone-900 p-6">
            <h2 class="text-lg font-semibold text-stone-100">{{ __('ui.cryptids.form_title') }}</h2>

            @include('cryptids._form')
        </section>

        <section class="rounded-xl border border-stone-800 bg-stone-900 p-6">
            <h2 class="text-lg font-semibold text-stone-100">{{ __('ui.cryptids.recent_title') }}</h2>

            @if ($cryptids->isEmpty())
                <p class="mt-4 text-sm text-stone-500">{{ __('ui.cryptids.empty') }}</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-stone-800 text-xs uppercase tracking-wide text-stone-500">
                            <tr>
                                <th class="px-3 py-2">{{ __('ui.cryptids.image') }}</th>
                                <th class="px-3 py-2">{{ __('ui.cryptids.name') }}</th>
                                <th class="px-3 py-2">{{ __('ui.cryptids.location') }}</th>
                                <th class="px-3 py-2">{{ __('ui.cryptids.danger_level') }}</th>
                                <th class="px-3 py-2">{{ __('ui.cryptids.credibility_score') }}</th>
                                <th class="px-3 py-2">{{ __('ui.cryptids.fields.created_at') }}</th>
                                <th class="px-3 py-2">{{ __('ui.cryptids.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-800">
                            @foreach ($cryptids as $cryptid)
                                <tr class="hover:bg-stone-800/50">
                                    <td class="px-3 py-3">
                                        @if ($cryptid->imageUrl())
                                            <img src="{{ $cryptid->imageUrl() }}" alt="{{ $cryptid->name }}"
                                                 class="h-16 w-24 rounded-lg object-cover ring-1 ring-stone-700">
                                        @else
                                            <div class="flex h-16 w-24 items-center justify-center rounded-lg bg-stone-800 text-xs text-stone-500">—</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 font-medium text-stone-100">{{ $cryptid->name }}</td>
                                    <td class="px-3 py-3 text-stone-400">{{ $cryptid->location }}</td>
                                    <td class="px-3 py-3">
                                        <span @class([
                                            'rounded-full px-2 py-0.5 text-xs font-semibold',
                                            'bg-emerald-900 text-emerald-300' => $cryptid->danger_level <= 3,
                                            'bg-amber-900 text-amber-300' => $cryptid->danger_level > 3 && $cryptid->danger_level <= 7,
                                            'bg-red-900 text-red-300' => $cryptid->danger_level > 7,
                                        ])>{{ $cryptid->danger_level }} / 10</span>
                                    </td>
                                    <td class="px-3 py-3 text-stone-300">{{ $cryptid->credibility_score }} / 100</td>
                                    <td class="px-3 py-3 text-stone-500">{{ $cryptid->created_at->translatedFormat('d.m.Y H:i') }}</td>
                                    <td class="px-3 py-3">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('cryptids.edit', $cryptid) }}"
                                               class="rounded border border-stone-700 px-2 py-1 text-xs text-stone-300 transition hover:border-emerald-500 hover:text-emerald-400">
                                                {{ __('ui.cryptids.edit') }}
                                            </a>
                                            <form method="POST" action="{{ route('cryptids.destroy', $cryptid) }}"
                                                  onsubmit="return confirm(@js(__('ui.cryptids.delete_confirm')))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded border border-red-900 px-2 py-1 text-xs text-red-300 transition hover:border-red-500 hover:text-red-200">
                                                    {{ __('ui.cryptids.delete') }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>
</body>
</html>
