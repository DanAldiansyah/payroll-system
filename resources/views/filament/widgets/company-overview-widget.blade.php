<x-filament-widgets::widget>
    <div class="rounded-xl border border-zinc-200 bg-white p-4 sm:p-5 dark:border-zinc-800 dark:bg-[#161B22]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1">
                <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">
                    {{ $todayLabel }}
                </p>
                <h2 class="text-base font-semibold tracking-tight text-zinc-900 sm:text-lg dark:text-zinc-100">
                    Ringkasan Operasional HRD
                </h2>
                <p class="text-sm text-zinc-600 dark:text-zinc-400">
                    Batas masuk 08:15 WIB, pulang minimal 16:30 WIB, standar 28 hari kerja per bulan.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-2 sm:flex sm:shrink-0 sm:items-center">
                <a
                    href="{{ $attendanceUrl }}"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#1B5E3A] px-3.5 py-2 text-sm font-medium text-white transition-colors hover:bg-[#154A2D]"
                >
                    Presensi Harian
                </a>
                <a
                    href="{{ $payrollUrl }}"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-zinc-300 bg-white px-3.5 py-2 text-sm font-medium text-zinc-800 transition-colors hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                >
                    Penggajian
                </a>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
