@php
    $items = $progressItems->values();
    $itemCount = $items->count();
    $maxLogs = max((int) $items->max('total_logs'), 1);
    $yStep = $maxLogs <= 5 ? 1 : (int) ceil($maxLogs / 5);
    $yMax = max($yStep * 5, $maxLogs);
    $yTicks = range(0, $yMax, $yStep);

    $svgWidth = max(620, 110 + ($itemCount * 120));
    $svgHeight = 250;
    $padLeft = 48;
    $padRight = 28;
    $padTop = 26;
    $padBottom = 56;
    $plotWidth = $svgWidth - $padLeft - $padRight;
    $plotHeight = $svgHeight - $padTop - $padBottom;

    $points = $items->map(function ($studentProgress, int $index) use ($itemCount, $padLeft, $padTop, $plotWidth, $plotHeight, $yMax): array {
        $x = $itemCount === 1
            ? $padLeft + ($plotWidth / 2)
            : $padLeft + (($index / max($itemCount - 1, 1)) * $plotWidth);

        $total = (int) $studentProgress->total_logs;
        $approved = (int) $studentProgress->approved_logs;
        $submitted = (int) $studentProgress->submitted_logs;
        $revision = (int) $studentProgress->revision_logs;
        $pct = $total > 0 ? (int) round(($approved / $total) * 100) : 0;

        $yTotal = $padTop + $plotHeight - (($total / $yMax) * $plotHeight);
        $yApproved = $padTop + $plotHeight - (($approved / $yMax) * $plotHeight);

        $nameWords = preg_split('/\s+/', trim((string) $studentProgress->student_name)) ?: [];
        $shortName = implode(' ', array_slice($nameWords, 0, 2));
        if (mb_strlen($shortName) > 15) {
            $shortName = mb_substr($shortName, 0, 14).'…';
        }

        return [
            'x' => round($x, 2),
            'yTotal' => round($yTotal, 2),
            'yApproved' => round($yApproved, 2),
            'total' => $total,
            'approved' => $approved,
            'submitted' => $submitted,
            'revision' => $revision,
            'pct' => $pct,
            'name' => $studentProgress->student_name,
            'shortName' => $shortName,
            'npm' => $studentProgress->npm,
        ];
    });

    $totalPolyline = $points->map(fn (array $p): string => $p['x'].','.$p['yTotal'])->implode(' ');
    $approvedPolyline = $points->map(fn (array $p): string => $p['x'].','.$p['yApproved'])->implode(' ');
@endphp

<section class="panel workflow-panel logbook-chart-panel" aria-label="{{ $chartTitle ?? 'Grafik Progress Logbook Mahasiswa' }}">
    <div class="panel-title">
        <div>
            <h2>{{ $chartTitle ?? 'Grafik Progress Logbook Mahasiswa' }}</h2>
            @if (! empty($chartSubtitle))
                <p style="margin-top: 3px; color: var(--muted); font-size: 12.5px;">{{ $chartSubtitle }}</p>
            @endif
        </div>
        <div class="logbook-chart-legend">
            <span class="logbook-legend-item"><span class="logbook-legend-dot total"></span>Total Logbook</span>
            <span class="logbook-legend-item"><span class="logbook-legend-dot approved"></span>Disetujui</span>
        </div>
    </div>

    @if ($items->isEmpty())
        <div class="empty-state">
            {{ $emptyMessage ?? 'Belum ada mahasiswa terdaftar untuk ditampilkan pada grafik progress logbook.' }}
        </div>
    @else
        <div class="logbook-line-chart-wrap">
            <svg
                viewBox="0 0 {{ $svgWidth }} {{ $svgHeight }}"
                width="{{ $svgWidth }}"
                height="{{ $svgHeight }}"
                class="logbook-line-chart-svg"
                role="img"
                aria-label="{{ $chartTitle ?? 'Grafik Progress Logbook Mahasiswa' }}"
            >
                <defs>
                    <marker id="chartAxisArrow" viewBox="0 0 10 10" refX="7" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                        <path d="M 0 1 L 8 5 L 0 9 z" fill="#64748b" />
                    </marker>
                </defs>

                {{-- Horizontal grid & Y ticks --}}
                @foreach ($yTicks as $tick)
                    @php
                        $yTickPos = round($padTop + $plotHeight - (($tick / $yMax) * $plotHeight), 2);
                    @endphp
                    <line
                        x1="{{ $padLeft }}"
                        y1="{{ $yTickPos }}"
                        x2="{{ $svgWidth - $padRight }}"
                        y2="{{ $yTickPos }}"
                        stroke="#eef2f6"
                        stroke-width="1"
                    />
                    <text
                        x="{{ $padLeft - 10 }}"
                        y="{{ $yTickPos + 4 }}"
                        text-anchor="end"
                        fill="#64748b"
                        font-size="11"
                    >{{ $tick }}</text>
                @endforeach

                {{-- Vertical gridlines & X labels --}}
                @foreach ($points as $point)
                    <line
                        x1="{{ $point['x'] }}"
                        y1="{{ $padTop }}"
                        x2="{{ $point['x'] }}"
                        y2="{{ $padTop + $plotHeight }}"
                        stroke="#f1f5f9"
                        stroke-width="1"
                    />
                    <text
                        x="{{ $point['x'] }}"
                        y="{{ $padTop + $plotHeight + 18 }}"
                        text-anchor="middle"
                        fill="#334155"
                        font-size="11.5"
                        font-weight="500"
                    >{{ $point['shortName'] }}</text>
                    <text
                        x="{{ $point['x'] }}"
                        y="{{ $padTop + $plotHeight + 33 }}"
                        text-anchor="middle"
                        fill="#64748b"
                        font-size="10.5"
                    >
                        @if ($point['total'] > 0)
                            {{ $point['approved'] }}/{{ $point['total'] }} ({{ $point['pct'] }}%)
                        @else
                            0 logbook
                        @endif
                    </text>
                @endforeach

                {{-- X & Y Axes with arrows --}}
                <line
                    x1="{{ $padLeft }}"
                    y1="{{ $padTop + $plotHeight }}"
                    x2="{{ $padLeft }}"
                    y2="{{ $padTop - 10 }}"
                    stroke="#64748b"
                    stroke-width="1.4"
                    marker-end="url(#chartAxisArrow)"
                />
                <line
                    x1="{{ $padLeft }}"
                    y1="{{ $padTop + $plotHeight }}"
                    x2="{{ $svgWidth - $padRight + 10 }}"
                    y2="{{ $padTop + $plotHeight }}"
                    stroke="#64748b"
                    stroke-width="1.4"
                    marker-end="url(#chartAxisArrow)"
                />

                {{-- Lines connecting points --}}
                @if ($itemCount > 1)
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

                {{-- Nodes & tooltips --}}
                @foreach ($points as $point)
                    @php
                        $tooltipText = $point['total'] > 0
                            ? "{$point['name']} ({$point['npm']}): {$point['approved']}/{$point['total']} disetujui ({$point['pct']}%)"
                            : "{$point['name']} ({$point['npm']}): Belum ada logbook";
                    @endphp
                    <g>
                        <title>{{ $tooltipText }}</title>
                        <circle
                            cx="{{ $point['x'] }}"
                            cy="{{ $point['yTotal'] }}"
                            r="5"
                            fill="#ffffff"
                            stroke="#2563eb"
                            stroke-width="2.5"
                        />
                        <circle
                            cx="{{ $point['x'] }}"
                            cy="{{ $point['yApproved'] }}"
                            r="4.5"
                            fill="#ffffff"
                            stroke="#18a875"
                            stroke-width="2.5"
                        />
                        @if ($point['total'] > 0 && $point['yTotal'] !== $point['yApproved'])
                            <text
                                x="{{ $point['x'] }}"
                                y="{{ $point['yTotal'] - 10 }}"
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
            @foreach ($points as $point)
                <div class="logbook-chart-summary-pill">
                    <span class="logbook-chart-student">{{ $point['name'] }} <small>({{ $point['npm'] }})</small></span>
                    <span class="logbook-chart-stats">
                        @if ($point['total'] > 0)
                            {{ $point['approved'] }}/{{ $point['total'] }} disetujui ({{ $point['pct'] }}%)
                        @else
                            Belum ada logbook
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</section>
