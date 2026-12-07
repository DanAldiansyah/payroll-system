<x-filament-widgets::widget>
    <div class="relative overflow-hidden rounded-2xl bg-[#183526] px-6 py-6 text-[#FAF6EC] shadow-sm ring-1 ring-[#E5A230]/25 dark:bg-[#13291E]">
        <div
            class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full opacity-20"
            style="background: radial-gradient(circle, #E5A230 0%, transparent 70%);"
        ></div>

        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-col gap-2">
                <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-[#D8E5DC]">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#E5A230]/20 px-2.5 py-0.5 text-[#F7D78C] ring-1 ring-[#E5A230]/35">
                        PT Sinar Tani &middot; Peternakan Ayam Petelur
                    </span>
                    <span class="text-[#B7CBBD]">{{ $todayLabel }}</span>
                </div>

                <h2 class="text-xl font-bold tracking-tight text-white sm:text-2xl">
                    Selamat datang, {{ $userName }}
                </h2>

                <p class="max-w-2xl text-sm text-[#D1E0D6]">
                    Pantau kehadiran harian pekerja kandang &amp; kantor serta kelola penggajian bulanan secara akurat.
                </p>

                <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#C1D4C7]">
                    <span>Masuk tepat waktu: <strong class="text-[#F7D78C]">&le; 08:15 WIB</strong></span>
                    <span>Pulang minimal: <strong class="text-[#F7D78C]">&ge; 16:30 WIB</strong></span>
                    <span>Standar kerja: <strong class="text-[#F7D78C]">28 hari/bulan</strong></span>
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-3">
                <a
                    href="{{ $attendanceUrl }}"
                    class="inline-flex items-center justify-center rounded-xl bg-[#E5A230] px-4 py-2.5 text-sm font-semibold text-[#183526] shadow-xs transition hover:bg-[#EEB146]"
                >
                    Presensi Harian
                </a>
                <a
                    href="{{ $payrollUrl }}"
                    class="inline-flex items-center justify-center rounded-xl bg-white/10 px-4 py-2.5 text-sm font-semibold text-[#FAF6EC] ring-1 ring-white/20 transition hover:bg-white/15"
                >
                    Kelola Penggajian
                </a>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
