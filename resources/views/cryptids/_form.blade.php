@php
    $editing = isset($cryptid);
    $name = old('name', $editing ? $cryptid->name : '');
    $location = old('location', $editing ? $cryptid->location : '');
    $dangerLevel = (int) old('danger_level', $editing ? $cryptid->danger_level : 5);
@endphp

@if ($errors->any())
    <div class="mt-4 rounded-lg border border-red-800 bg-red-950/60 px-4 py-3 text-sm text-red-300">
        <ul class="list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST"
      action="{{ $editing ? route('cryptids.update', $cryptid) : route('cryptids.store') }}"
      enctype="multipart/form-data"
      class="mt-5 grid gap-5 sm:grid-cols-2">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div>
        <label for="name" class="block text-sm font-medium text-stone-300">{{ __('ui.cryptids.name') }}</label>
        <input id="name" name="name" type="text" required maxlength="255" value="{{ $name }}"
               class="mt-1 w-full rounded-lg border border-stone-700 bg-stone-950 px-3 py-2 text-stone-100 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-900">
    </div>

    <div>
        <label for="location" class="block text-sm font-medium text-stone-300">{{ __('ui.cryptids.location') }}</label>
        <input id="location" name="location" type="text" required maxlength="255" value="{{ $location }}"
               class="mt-1 w-full rounded-lg border border-stone-700 bg-stone-950 px-3 py-2 text-stone-100 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-900">
    </div>

    <div>
        <label for="danger_level" class="block text-sm font-medium text-stone-300">{{ __('ui.cryptids.danger_level') }}</label>
        <select id="danger_level" name="danger_level" required
                class="mt-1 w-full rounded-lg border border-stone-700 bg-stone-950 px-3 py-2 text-stone-100 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-900">
            @for ($level = 1; $level <= 10; $level++)
                <option value="{{ $level }}" @selected($dangerLevel === $level)>{{ $level }}</option>
            @endfor
        </select>
        <p class="mt-1 text-xs text-stone-500">{{ __('ui.cryptids.danger_hint') }}</p>
    </div>

    <div class="sm:col-span-2">
        <label for="image" class="block text-sm font-medium text-stone-300">{{ __('ui.cryptids.image') }}</label>
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
               class="mt-1 block w-full cursor-pointer rounded-lg border border-stone-700 bg-stone-950 text-sm text-stone-400 outline-none file:mr-4 file:rounded-l-lg file:border-0 file:bg-emerald-600 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-stone-950 hover:file:bg-emerald-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-900">
        <p class="mt-1 text-xs text-stone-500">{{ __('ui.cryptids.image_hint') }}</p>
    </div>

    <div class="flex items-end gap-2">
        <button type="submit" class="flex-1 rounded-lg bg-emerald-600 px-4 py-2 font-semibold text-stone-950 transition hover:bg-emerald-500">
            {{ $editing ? __('ui.cryptids.save') : __('ui.cryptids.submit') }}
        </button>
        @if ($editing)
            <a href="{{ route('cryptids.index') }}"
               class="rounded-lg border border-stone-700 px-4 py-2 text-sm text-stone-300 transition hover:border-emerald-500 hover:text-emerald-400">
                {{ __('ui.cryptids.cancel') }}
            </a>
        @endif
    </div>
</form>
