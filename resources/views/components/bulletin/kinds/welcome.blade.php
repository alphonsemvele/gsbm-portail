{{-- Page décorative « Bienvenue / Au revoir » --}}
<div class="flex flex-col items-center justify-center min-h-[600px] gap-6">
    @foreach ($page['lignes'] as $ligne)
        @if (\Illuminate\Support\Str::startsWith($ligne, ['Good bye', 'Au revoir']))
            <div class="text-2xl text-[#1e2a52] font-serif italic">{{ $ligne }}</div>
        @else
            <div class="w-full bg-[#1e2a52] text-white text-center rounded py-8 px-4 shadow-lg text-2xl sm:text-3xl font-extrabold">{{ $ligne }}</div>
        @endif
    @endforeach
</div>
