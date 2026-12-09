@php
    $logoUrl = \App\Support\BrandingTheme::primaryLogoUrl() ?? asset('images/brand/favicon-192.png');
@endphp
<div class="inline-flex items-center gap-2.5">
    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white ring-1 ring-black/5 shrink-0 overflow-hidden">
        <img src="{{ $logoUrl }}" alt="Logo Kaina Indonesia" class="h-full w-full object-contain p-[2px]" />
    </span>
    <span class="text-sm font-bold tracking-tight text-gray-950 dark:text-white leading-none">
        Kaina Jamboree 2027
    </span>
</div>
