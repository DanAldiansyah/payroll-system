@php
    use App\Filament\Resources\AttendanceLogs\AttendanceLogResource;
    use App\Filament\Resources\Employees\EmployeeResource;
    use App\Filament\Resources\Payrolls\PayrollResource;
    use Filament\Pages\Dashboard;

    $isAdminAuthenticated = auth()->check() && ! request()->routeIs('filament.admin.auth.*');

    $navItems = $isAdminAuthenticated ? [
        [
            'label' => 'Beranda',
            'url' => Dashboard::getUrl(),
            'active' => request()->routeIs('filament.admin.pages.dashboard'),
            'icon' => 'home',
        ],
        [
            'label' => 'Karyawan',
            'url' => EmployeeResource::getUrl('index'),
            'active' => request()->routeIs('filament.admin.resources.employees.*'),
            'icon' => 'users',
        ],
        [
            'label' => 'Presensi',
            'url' => AttendanceLogResource::getUrl('index'),
            'active' => request()->routeIs('filament.admin.resources.attendance-logs.*'),
            'icon' => 'fingerprint',
        ],
        [
            'label' => 'Gaji',
            'url' => PayrollResource::getUrl('index'),
            'active' => request()->routeIs('filament.admin.resources.payrolls.*'),
            'icon' => 'banknotes',
        ],
    ] : [];
@endphp

@if ($isAdminAuthenticated)
    <nav
        aria-label="Navigasi utama mobile"
        class="st-mobile-nav fixed inset-x-0 bottom-0 z-40 border-t border-zinc-200 bg-white/95 backdrop-blur-sm dark:border-zinc-800 dark:bg-zinc-950/95 md:hidden"
    >
        <div class="mx-auto grid max-w-lg grid-cols-4 px-2 pt-1.5 pb-[calc(0.375rem+env(safe-area-inset-bottom))]">
            @foreach ($navItems as $item)
                <a
                    href="{{ $item['url'] }}"
                    @class([
                        'flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-2 py-1 text-[11px] font-medium transition-colors',
                        'text-[#1B5E3A] bg-[#1B5E3A]/8 dark:text-emerald-400 dark:bg-emerald-500/12' => $item['active'],
                        'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100' => ! $item['active'],
                    ])
                >
                    @if ($item['icon'] === 'home')
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 10.5 12 3l9 7.5"/>
                            <path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/>
                        </svg>
                    @elseif ($item['icon'] === 'users')
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    @elseif ($item['icon'] === 'fingerprint')
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 10a2 2 0 0 0-2 2c0 1.02-.1 2.51-.26 4"/>
                            <path d="M14 13.12c0 2.38 0 6.38-1 8.88"/>
                            <path d="M17.29 21.02c.12-.6.43-2.3.5-3.02"/>
                            <path d="M2 12a10 10 0 0 1 18-6"/>
                            <path d="M2 16h.01"/>
                            <path d="M21.8 16c.2-2 .131-5.354 0-6"/>
                            <path d="M5 19.5C5.5 18 6 15 6 12a6 6 0 0 1 .34-2"/>
                            <path d="M8.65 22c.21-.66.45-1.32.57-2"/>
                            <path d="M9 6.8a6 6 0 0 1 9 5.2v2"/>
                        </svg>
                    @else
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2" y="6" width="20" height="12" rx="2"/>
                            <circle cx="12" cy="12" r="2.5"/>
                            <path d="M6 12h.01M18 12h.01"/>
                        </svg>
                    @endif
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>
@endif
