@php
    $companies = $companyDistribution->values();
    $companyCount = $companies->count();
    $maxValue = max((int) $companies->max('total_internships'), 1);
    $yStep = $maxValue <= 5 ? 1 : (int) ceil($maxValue / 5);
    $yMax = max($yStep * 5, $maxValue);
    $yTicks = range(0, $yMax, $yStep);

    $svgWidth = 600;
    $svgHeight = 230;
    $padLeft = 38;
    $padRight = 22;
    $padTop = 24;
    $padBottom = 50;
    $plotWidth = $svgWidth - $padLeft - $padRight;
    $plotHeight = $svgHeight - $padTop - $padBottom;
    $baseY = $padTop + $plotHeight;
    $slotWidth = $companyCount > 0 ? $plotWidth / $companyCount : $plotWidth;
    $barWidth = min(18, max(10, ($slotWidth * 0.28)));
    $barGap = 4;

    $bars = $companies->map(function (object $item, int $index) use ($padLeft, $slotWidth, $barWidth, $barGap, $padTop, $plotHeight, $baseY, $yMax): array {
        $total = (int) $item->total_internships;
        $active = (int) $item->active_internships;
        $centerX = $padLeft + ($slotWidth * ($index + 0.5));

        $totalHeight = $total > 0 ? max(($total / $yMax) * $plotHeight, 4) : 0;
        $activeHeight = $active > 0 ? max(($active / $yMax) * $plotHeight, 4) : 0;

        $cleanName = preg_replace('/\s*\([^)]*\)/', '', (string) $item->name) ?? (string) $item->name;
        $cleanName = trim(preg_replace('/\s*-\s*.*$/', '', $cleanName) ?? $cleanName);
        $shortLabel = \Illuminate\Support\Str::limit($cleanName !== '' ? $cleanName : (string) $item->name, 14, '…');

        return [
            'name' => (string) $item->name,
            'city' => (string) $item->city,
            'shortLabel' => $shortLabel,
            'total' => $total,
            'active' => $active,
            'centerX' => round($centerX, 2),
            'totalX' => round($centerX - $barWidth - ($barGap / 2), 2),
            'activeX' => round($centerX + ($barGap / 2), 2),
            'barWidth' => round($barWidth, 2),
            'totalY' => round($baseY - $totalHeight, 2),
            'totalH' => round($totalHeight, 2),
            'activeY' => round($baseY - $activeHeight, 2),
            'activeH' => round($activeHeight, 2),
        ];
    });

    $totalPlacements = (int) $companies->sum('total_internships');
    $activePlacements = (int) $companies->sum('active_internships');
    $filledCompanies = $companies->where('total_internships', '>', 0)->count();
@endphp

<section class="panel" aria-label="Sebaran KP per Instansi">
    <div class="panel-title">
        <div>
            <h2>Sebaran KP per Instansi</h2>
            <p style="margin-top: 3px; color: var(--muted); font-size: 12.5px; font-weight: 400;">
                Perbandingan total pengajuan dan mahasiswa aktif pada instansi mitra.
            </p>
        </div>
        <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
            <div class="logbook-chart-legend">
                <span class="logbook-legend-item"><span class="logbook-legend-dot total"></span>Total KP</span>
                <span class="logbook-legend-item"><span class="logbook-legend-dot approved"></span>Aktif / Disetujui</span>
            </div>
            <a href="{{ route('admin.companies.index') }}" class="text-link">Lihat Instansi &gt;</a>
        </div>
    </div>

    @if ($companies->isEmpty())
        <div class="empty-state">
            <strong>Belum ada instansi terdaftar</strong>
            Tambahkan data perusahaan atau instansi untuk melihat sebaran KP mahasiswa.
        </div>
    @else
        <div style="width: 100%;">
            <svg
                viewBox="0 0 {{ $svgWidth }} {{ $svgHeight }}"
                class="company-column-chart-svg"
                style="display: block; width: 100%; height: auto;"
                role="img"
                aria-label="Grafik Sebaran KP per Instansi"
            >
                <defs>
                    <linearGradient id="companyTotalBarGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#3b82f6" />
                        <stop offset="100%" stop-color="#2563eb" />
                    </linearGradient>
                    <linearGradient id="companyActiveBarGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#34d399" />
                        <stop offset="100%" stop-color="#18a875" />
                    </linearGradient>
                </defs>

                {{-- Horizontal gridlines & Y ticks --}}
                @foreach ($yTicks as $tick)
                    @php
                        $yTick = round($padTop + $plotHeight - (($tick / $yMax) * $plotHeight), 2);
                    @endphp
                    <line
                        x1="{{ $padLeft }}"
                        y1="{{ $yTick }}"
                        x2="{{ $svgWidth - $padRight }}"
                        y2="{{ $yTick }}"
                        stroke="#f1f5f9"
                        stroke-width="1"
                    />
                    <text
                        x="{{ $padLeft - 10 }}"
                        y="{{ $yTick + 4 }}"
                        text-anchor="end"
                        fill="#94a3b8"
                        font-size="11"
                        font-weight="500"
                    >{{ $tick }}</text>
                @endforeach

                {{-- Baseline --}}
                <line
                    x1="{{ $padLeft }}"
                    y1="{{ $baseY }}"
                    x2="{{ $svgWidth - $padRight }}"
                    y2="{{ $baseY }}"
                    stroke="#cbd5e1"
                    stroke-width="1.2"
                />

                {{-- Grouped Vertical Bars --}}
                @foreach ($bars as $bar)
                    <g>
                        <title>{{ $bar['name'] }} ({{ $bar['city'] }}): {{ $bar['total'] }} KP, {{ $bar['active'] }} aktif</title>

                        @if ($bar['totalH'] > 0)
                            <rect
                                x="{{ $bar['totalX'] }}"
                                y="{{ $bar['totalY'] }}"
                                width="{{ $bar['barWidth'] }}"
                                height="{{ $bar['totalH'] }}"
                                rx="4"
                                fill="url(#companyTotalBarGrad)"
                            />
                            <text
                                x="{{ $bar['totalX'] + ($bar['barWidth'] / 2) }}"
                                y="{{ $bar['totalY'] - 6 }}"
                                text-anchor="middle"
                                fill="#1d4ed8"
                                font-size="10.5"
                                font-weight="600"
                            >{{ $bar['total'] }}</text>
                        @else
                            <rect
                                x="{{ $bar['totalX'] }}"
                                y="{{ $baseY - 3 }}"
                                width="{{ $bar['barWidth'] }}"
                                height="3"
                                rx="1.5"
                                fill="#e2e8f0"
                            />
                        @endif

                        @if ($bar['activeH'] > 0)
                            <rect
                                x="{{ $bar['activeX'] }}"
                                y="{{ $bar['activeY'] }}"
                                width="{{ $bar['barWidth'] }}"
                                height="{{ $bar['activeH'] }}"
                                rx="4"
                                fill="url(#companyActiveBarGrad)"
                            />
                            <text
                                x="{{ $bar['activeX'] + ($bar['barWidth'] / 2) }}"
                                y="{{ $bar['activeY'] - 6 }}"
                                text-anchor="middle"
                                fill="#047857"
                                font-size="10.5"
                                font-weight="600"
                            >{{ $bar['active'] }}</text>
                        @else
                            <rect
                                x="{{ $bar['activeX'] }}"
                                y="{{ $baseY - 3 }}"
                                width="{{ $bar['barWidth'] }}"
                                height="3"
                                rx="1.5"
                                fill="#e2e8f0"
                            />
                        @endif

                        <text
                            x="{{ $bar['centerX'] }}"
                            y="{{ $baseY + 18 }}"
                            text-anchor="middle"
                            fill="#334155"
                            font-size="10.5"
                            font-weight="600"
                        >{{ $bar['shortLabel'] }}</text>
                        <text
                            x="{{ $bar['centerX'] }}"
                            y="{{ $baseY + 32 }}"
                            text-anchor="middle"
                            fill="#94a3b8"
                            font-size="9.5"
                            font-weight="500"
                        >{{ $bar['total'] }} KP</text>
                    </g>
                @endforeach
            </svg>
        </div>

        <div class="logbook-chart-summary-list">
            <div class="logbook-chart-summary-pill">
                <span class="logbook-chart-student">Total Pengajuan</span>
                <span class="logbook-chart-stats"><strong>{{ $totalPlacements }}</strong> mahasiswa</span>
            </div>
            <div class="logbook-chart-summary-pill">
                <span class="logbook-chart-student" style="color: #059669;">Aktif / Disetujui</span>
                <span class="logbook-chart-stats"><strong>{{ $activePlacements }}</strong> mahasiswa</span>
            </div>
            <div class="logbook-chart-summary-pill">
                <span class="logbook-chart-student">Instansi Terisi</span>
                <span class="logbook-chart-stats"><strong>{{ $filledCompanies }}/{{ $companyCount }}</strong> mitra</span>
            </div>
        </div>
    @endif
</section>
