<x-filament-widgets::widget>
    <div class="rounded-[18px] bg-white dark:bg-zinc-900 border border-zinc-950/8 dark:border-white/8 overflow-hidden shadow-xs h-full flex flex-col">
        <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-zinc-950/8 dark:border-white/8">
            <div>
                <h3 class="text-sm font-bold text-zinc-950 dark:text-white">Kuota per Kategori</h3>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Sebaran tim terdaftar vs kapasitas kuota</p>
            </div>
            <a href="{{ $categoryUrl }}" wire:navigate class="text-xs font-semibold text-primary-600 dark:text-primary-400 hover:underline shrink-0">
                Kelola &rarr;
            </a>
        </div>

        <div class="p-5 flex-1">
            @if ($categories->isEmpty())
                <div class="rounded-xl border border-dashed border-zinc-200 dark:border-zinc-800 p-6 text-center text-xs text-zinc-500 dark:text-zinc-400">
                    Belum ada kategori pertandingan yang dikonfigurasi.
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($categories as $category)
                        @php
                            $registered = (int) ($category->teams_count ?? 0);
                            $verified = (int) ($category->verified_teams_count ?? 0);
                            $quota = max(1, (int) $category->quota);
                            $pct = min(100, (int) round(($registered / $quota) * 100));
                        @endphp
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $category->display_name }}</span>
                                <span class="text-zinc-500 dark:text-zinc-400 tabular-nums">
                                    <strong class="text-zinc-900 dark:text-white">{{ $registered }}</strong>/{{ $category->quota }} tim
                                    @if ($verified > 0)
                                        <span class="text-emerald-600 dark:text-emerald-400">&middot; {{ $verified }} sah</span>
                                    @endif
                                </span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-zinc-100 dark:bg-zinc-800 overflow-hidden">
                                <div class="h-full rounded-full bg-primary-500 transition-[width] duration-300" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-widgets::widget>
