@php
    $items = $monthlyLogTrend->values();
    $itemCount = max($items->count(), 1);
    $maxLogs = max((int) $items->max('total_logs'), 1);
    $yStep = $maxLogs <= 5 ? 1 : (int) ceil($maxLogs / 5);
    $yMax = max($yStep * 5, $maxLogs);
    $yTicks = range(0, $yMax, $yStep);

    $isWideChart = (bool) ($chartWide ?? false);
    $svgWidth = $isWideChart ? 960 : 600;
    $svgHeight = $isWideChart ? 235 : 220;
    $padLeft = 42;
    $padRight = $isWideChart ? 40 : 34;
    $padTop = 22;
    $padBottom = 42;
    $plotWidth = $svgWidth - $padLeft - $padRight;
    $plotHeight = $svgHeight - $padTop - $padBottom;
    $baseY = $padTop + $plotHeight;

    $points = $items->map(function ($monthItem, int $index) use ($itemCount, $padLeft, $padTop, $plotWidth, $plotHeight, $yMax): array {
        $x = $itemCount === 1
            ? $padLeft + ($plotWidth / 2)
            : $padLeft + (($index / max($itemCount - 1, 1)) * $plotWidth);

        $total = (int) $monthItem->total_logs;
        $approved = (int) $monthItem->approved_logs;
        $pending = (int) $monthItem->pending_logs;

        return [
            'x' => round($x, 2),
            'yTotal' => round($padTop + $plotHeight - (($total / $yMax) * $plotHeight), 2),
            'yApproved' => round($padTop + $plotHeight - (($approved / $yMax) * $plotHeight), 2),
            'total' => $total,
            'approved' => $approved,
            'pending' => $pending,
            'label' => $monthItem->label,
            'shortLabel' => $monthItem->short_label,
        ];
    });

    $totalPolyline = $points->map(fn (array $p): string => $p['x'].','.$p['yTotal'])->implode(' ');
    $approvedPolyline = $points->map(fn (array $p): string => $p['x'].','.$p['yApproved'])->implode(' ');
    $areaPolygon = $points->isNotEmpty()
        ? $points->first()['x'].','.$baseY.' '.$totalPolyline.' '.$points->last()['x'].','.$baseY
        : '';
    $resolvedTitle = $chartTitle ?? 'Tren Aktivitas Logbook (6 Bulan)';
    $resolvedSubtitle = $chartSubtitle ?? 'Ringkasan logbook masuk dan disetujui dari seluruh mahasiswa aktif & alumni KP.';
    $areaId = 'simpulMonthlyLogArea-'.($chartId ?? 'default');
@endphp

<section class="panel workflow-panel logbook-chart-panel" style="{{ $chartPanelStyle ?? 'margin-bottom: 20px;' }}" aria-label="{{ $resolvedTitle }}">
    <div class="panel-title">
        <div>
            <h2>{{ $resolvedTitle }}</h2>
            <p style="margin-top: 3px; color: var(--muted); font-size: 12.5px; font-weight: 400;">
                {{ $resolvedSubtitle }}
            </p>
        </div>
        <div class="logbook-chart-legend">
            <span class="logbook-legend-item"><span class="logbook-legend-dot total"></span>Total Masuk</span>
            <span class="logbook-legend-item"><span class="logbook-legend-dot approved"></span>Disetujui</span>
        </div>
    </div>

    <div style="width: 100%;">
        <svg
            viewBox="0 0 {{ $svgWidth }} {{ $svgHeight }}"
            class="monthly-log-chart-svg"
            style="display: block; width: 100%; height: auto;"
            role="img"
            aria-label="{{ $resolvedTitle }}"
        >
            <defs>
                <linearGradient id="{{ $areaId }}" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#2563eb" stop-opacity="0.16" />
                    <stop offset="100%" stop-color="#2563eb" stop-opacity="0.01" />
                </linearGradient>
            </defs>

            {{-- Horizontal grid lines & Y axis labels --}}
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

            {{-- Subtle vertical grid lines & X axis month labels --}}
            @foreach ($points as $point)
                <line
                    x1="{{ $point['x'] }}"
                    y1="{{ $padTop }}"
                    x2="{{ $point['x'] }}"
                    y2="{{ $baseY }}"
                    stroke="#f8fafc"
                    stroke-width="1"
                />
                <text
                    x="{{ $point['x'] }}"
                    y="{{ $baseY + 20 }}"
                    text-anchor="middle"
                    fill="#334155"
                    font-size="11.5"
                    font-weight="600"
                >{{ $point['label'] }}</text>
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

            {{-- Area fill & line series --}}
            @if ($areaPolygon !== '')
                <polygon fill="url(#{{ $areaId }})" points="{{ $areaPolygon }}" />
            @endif
            @if ($points->count() > 1)
                <polyline
                    fill="none"
                    stroke="#2563eb"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    points="{{ $totalPolyline }}"
                />
                <polyline
                    fill="none"
                    stroke="#18a875"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    points="{{ $approvedPolyline }}"
                />
            @endif

            {{-- Nodes & numeric markers --}}
            @foreach ($points as $point)
                <g>
                    <title>{{ $point['label'] }}: {{ $point['total'] }} masuk, {{ $point['approved'] }} disetujui</title>
                    <circle
                        cx="{{ $point['x'] }}"
                        cy="{{ $point['yTotal'] }}"
                        r="4.5"
                        fill="#ffffff"
                        stroke="#2563eb"
                        stroke-width="2.4"
                    />
                    <circle
                        cx="{{ $point['x'] }}"
                        cy="{{ $point['yApproved'] }}"
                        r="4"
                        fill="#ffffff"
                        stroke="#18a875"
                        stroke-width="2.4"
                    />
                    @if ($point['total'] > 0)
                        <text
                            x="{{ $point['x'] }}"
                            y="{{ $point['yTotal'] - 9 }}"
                            text-anchor="middle"
                            fill="#1d4ed8"
                            font-size="10.5"
                            font-weight="600"
                        >{{ $point['total'] }}</text>
                    @endif
                </g>
            @endforeach
        </svg>
    </div>

    <div class="logbook-chart-summary-list">
        <div class="logbook-chart-summary-pill">
            <span class="logbook-chart-student">Total Logbook</span>
            <span class="logbook-chart-stats"><strong>{{ $logSummary['total'] }}</strong> catatan</span>
        </div>
        <div class="logbook-chart-summary-pill">
            <span class="logbook-chart-student" style="color: #059669;">Disetujui</span>
            <span class="logbook-chart-stats"><strong>{{ $logSummary['approved'] }}</strong> catatan</span>
        </div>
        <div class="logbook-chart-summary-pill">
            <span class="logbook-chart-student" style="color: #d97706;">Menunggu / Revisi</span>
            <span class="logbook-chart-stats"><strong>{{ $logSummary['pending'] }}</strong> catatan</span>
        </div>
        @if (! empty($extraSummaryPill))
            <div class="logbook-chart-summary-pill">
                <span class="logbook-chart-student">{{ $extraSummaryPill['label'] }}</span>
                <span class="logbook-chart-stats"><strong>{{ $extraSummaryPill['value'] }}</strong></span>
            </div>
        @endif
    </div>
</section>
