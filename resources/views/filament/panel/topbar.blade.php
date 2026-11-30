@php
    $activeItem = collect(filament()->getNavigation())
        ->flatMap(fn ($group) => $group->getItems())
        ->first(fn ($item) => $item->isActive());
@endphp

<div class="panel-topbar">
    <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-2 text-[0.8125rem]">
        <span class="text-muted">Christy &amp; Gideon</span>

        @if ($activeItem)
            <span class="text-faint" aria-hidden="true">/</span>
            <a href="{{ $activeItem->getUrl() }}" aria-current="page"
                class="truncate font-medium text-ink">{{ $activeItem->getLabel() }}</a>
        @endif
    </nav>

    <span class="flex h-7 items-center rounded-lg border border-line bg-surface px-2.5 font-mono text-[11px] text-muted">
        {{ now('Asia/Jakarta')->locale('id')->translatedFormat('D, d M Y') }}
    </span>
</div>
