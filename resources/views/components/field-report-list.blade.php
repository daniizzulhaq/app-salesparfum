@props(['reports', 'admin' => false])
<div class="surface overflow-hidden">
    <ul class="divide-y divide-ink/[0.07]">
        @foreach ($reports as $report)
            <li><a href="{{ route($admin ? 'admin.field-reports.show' : 'sales.field-reports.show', $report) }}" class="flex flex-wrap items-center gap-3 px-4 py-5 transition-colors hover:bg-porcelain md:px-6">
                <span class="metric-icon shrink-0"><x-icon name="file-text" size="size-5" /></span>
                <span class="min-w-0 flex-1"><span class="block text-sm font-semibold">{{ $report->report_date->translatedFormat('l, d M Y') }}</span><span class="mt-1.5 block text-[11px] text-ink-soft">{{ $admin ? $report->user->name.' · ' : '' }}{{ $report->summary['stores'] }} toko · {{ $report->summary['bottles'] }} botol laku</span></span>
                <span class="ml-auto flex flex-wrap items-center justify-end gap-3 sm:gap-5"><span class="text-right"><span class="block text-[10px] text-ink-soft">Setoran</span><span class="money mt-1 block text-sm font-semibold">@rupiah($report->summary['settlement'])</span></span><x-badge :tone="$report->statusTone()">{{ $report->statusLabel() }}</x-badge></span>
                <x-icon name="chevron-right" size="size-4" class="hidden text-ink-soft sm:block" />
            </a></li>
        @endforeach
    </ul>
</div>
