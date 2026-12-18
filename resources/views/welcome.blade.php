<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PT Sinar Tani — Sistem Presensi dan Penggajian</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon-sinartani.svg') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8F9FA] text-[#101828] antialiased dark:bg-[#0D1117] dark:text-[#E6EDF3]">
    <div class="mx-auto flex min-h-screen max-w-5xl flex-col px-4 sm:px-6 lg:px-8">
        <header class="flex items-center justify-between border-b border-zinc-200 py-4 dark:border-zinc-800">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#1B5E3A]">
                    <svg class="h-5 w-5" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                        <path d="M32 12C24.5 12 19 23.5 19 34.5C19 43.5 24.8 50 32 50C39.2 50 45 43.5 45 34.5C45 23.5 39.5 12 32 12Z" fill="#FFFFFF"/>
                        <circle cx="32" cy="35.5" r="7.5" fill="#D97706"/>
                    </svg>
                </span>
                <span class="flex flex-col leading-tight">
                    <span class="text-sm font-semibold tracking-tight">PT Sinar Tani</span>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">Peternakan Ayam Petelur</span>
                </span>
            </a>

            <a
                href="{{ url('/admin') }}"
                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#1B5E3A] px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-[#154A2D]"
            >
                {{ auth()->check() ? 'Buka Panel HRD' : 'Masuk HRD' }}
            </a>
        </header>

        <main class="flex flex-1 items-center py-10 sm:py-16">
            <div class="grid w-full grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start lg:gap-12">
                <section class="space-y-5 lg:col-span-7">
                    <h1 class="max-w-xl text-3xl font-semibold tracking-tight text-zinc-950 sm:text-4xl dark:text-white">
                        Sistem presensi fingerprint dan penggajian bulanan PT Sinar Tani
                    </h1>

                    <p class="max-w-lg text-base leading-relaxed text-zinc-600 dark:text-zinc-400">
                        Portal internal Divisi HRD untuk mencatat kehadiran masuk dan pulang pekerja kandang maupun kantor, menghitung gaji bulanan secara konsisten, mencetak slip gaji PDF, serta mengekspor rekap transfer bank.
                    </p>

                    <div class="flex flex-col gap-3 pt-1 sm:flex-row">
                        <a
                            href="{{ url('/admin') }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#1B5E3A] px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-[#154A2D]"
                        >
                            Masuk ke Panel Admin
                        </a>
                    </div>
                </section>

                <aside class="rounded-xl border border-zinc-200 bg-white p-5 sm:p-6 lg:col-span-5 dark:border-zinc-800 dark:bg-[#161B22]">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                        Ketentuan operasional
                    </h2>

                    <dl class="mt-4 divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                        <div class="flex items-baseline justify-between gap-4 py-3 first:pt-0">
                            <dt class="text-zinc-500 dark:text-zinc-400">Jam masuk tepat waktu</dt>
                            <dd class="font-medium tabular-nums text-zinc-900 dark:text-zinc-100">08:00 - 08:15 WIB</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 py-3">
                            <dt class="text-zinc-500 dark:text-zinc-400">Jam pulang minimal</dt>
                            <dd class="font-medium tabular-nums text-zinc-900 dark:text-zinc-100">16:30 WIB</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 py-3">
                            <dt class="text-zinc-500 dark:text-zinc-400">Standar hari kerja</dt>
                            <dd class="font-medium tabular-nums text-zinc-900 dark:text-zinc-100">28 hari / bulan</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 py-3">
                            <dt class="text-zinc-500 dark:text-zinc-400">Hitungan lembur</dt>
                            <dd class="font-medium tabular-nums text-zinc-900 dark:text-zinc-100">Hari ke-29 dst.</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 py-3 last:pb-0">
                            <dt class="text-zinc-500 dark:text-zinc-400">Cuti resmi</dt>
                            <dd class="font-medium text-zinc-900 dark:text-zinc-100">Tanpa potongan</dd>
                        </div>
                    </dl>
                </aside>
            </div>
        </main>

        <footer class="border-t border-zinc-200 py-4 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
            PT Sinar Tani &copy; {{ now()->year }} Divisi HRD dan Penggajian
        </footer>
    </div>
</body>
</html>
