@php
    $totalLogs = (int) ($logCounts['all'] ?? 0);
    $approvedLogs = (int) ($logCounts['approved'] ?? 0);
    $submittedLogs = (int) ($logCounts['submitted'] ?? 0);
    $revisionLogs = (int) ($logCounts['revision'] ?? 0);
    $approvedPct = $totalLogs > 0 ? (int) round(($approvedLogs / $totalLogs) * 100) : 0;
    $extraParams = $extraQueryParams ?? [];
    $statusLabels = [
        'submitted' => 'Menunggu review',
        'approved' => 'Disetujui',
        'revision' => 'Perlu revisi',
    ];
@endphp

@if ($totalLogs > 0)
    <div class="logbook-progress-summary">
        <div class="logbook-progress-head">
            <span>Progress Pemeriksaan Logbook</span>
            <strong>{{ $approvedLogs }}/{{ $totalLogs }} disetujui ({{ $approvedPct }}%)</strong>
        </div>
        <div class="logbook-chart-track" role="img" aria-label="Progress logbook: {{ $approvedLogs }} disetujui dari {{ $totalLogs }}">
            @if ($approvedLogs > 0)
                <div class="logbook-chart-seg approved" style="width: {{ round(($approvedLogs / $totalLogs) * 100, 2) }}%;"></div>
            @endif
            @if ($submittedLogs > 0)
                <div class="logbook-chart-seg submitted" style="width: {{ round(($submittedLogs / $totalLogs) * 100, 2) }}%;"></div>
            @endif
            @if ($revisionLogs > 0)
                <div class="logbook-chart-seg revision" style="width: {{ round(($revisionLogs / $totalLogs) * 100, 2) }}%;"></div>
            @endif
        </div>
    </div>
@endif

<div class="logbook-toolbar">
    <div class="filter-group">
        @foreach ([
            'all' => ['label' => 'Semua', 'count' => $totalLogs],
            'submitted' => ['label' => 'Menunggu Review', 'count' => $submittedLogs],
            'approved' => ['label' => 'Disetujui', 'count' => $approvedLogs],
            'revision' => ['label' => 'Perlu Revisi', 'count' => $revisionLogs],
        ] as $key => $pill)
            <a
                href="{{ $filterAction . '?' . http_build_query(array_filter([...$extraParams, 'status' => $key], fn ($v) => $v !== null && $v !== '')) }}"
                class="filter-pill {{ $statusFilter === $key ? 'active' : '' }}"
            >
                {{ $pill['label'] }} <span class="filter-count">{{ $pill['count'] }}</span>
            </a>
        @endforeach
    </div>
</div>

<div class="logbook-accordion-list">
    @forelse ($logs as $log)
        @php
            $parsedDate = \Carbon\Carbon::parse($log->date)->locale('id');
            $timeLabel = ($log->start_time && $log->end_time)
                ? \Carbon\Carbon::parse($log->start_time)->format('H.i').'–'.\Carbon\Carbon::parse($log->end_time)->format('H.i').' WIB'
                : 'Jam kerja belum dicatat';
        @endphp
        <details class="logbook-entry-card searchable-card">
            <summary class="logbook-entry-summary">
                <div class="logbook-entry-left">
                    <div class="logbook-date-chip">
                        <span class="logbook-date-day">{{ $parsedDate->format('d') }}</span>
                        <span class="logbook-date-month">{{ $parsedDate->translatedFormat('M Y') }}</span>
                    </div>
                    <div class="logbook-entry-headline">
                        <strong>{{ $log->activity }}</strong>
                        <small>
                            {{ $parsedDate->translatedFormat('l') }} · {{ $timeLabel }}
                            @if ($log->output)
                                · Output: {{ \Illuminate\Support\Str::limit($log->output, 65) }}
                            @endif
                        </small>
                    </div>
                </div>

                <div class="logbook-entry-right">
                    <span class="status-pill {{ $log->status }}">
                        {{ $statusLabels[$log->status] ?? $log->status }}
                    </span>
                    <span class="company-detail-toggle">
                        Detail
                        <iconify-icon icon="lucide:chevron-down" width="14" height="14" aria-hidden="true"></iconify-icon>
                    </span>
                </div>
            </summary>

            <div class="logbook-entry-body">
                <div class="logbook-detail-grid">
                    <div class="logbook-detail-box">
                        <span class="label">Jam Kerja</span>
                        <span class="val">{{ $timeLabel }}</span>
                    </div>
                    <div class="logbook-detail-box">
                        <span class="label">Output / Hasil</span>
                        <span class="val">{{ $log->output ?: 'Belum dicatat' }}</span>
                    </div>
                    @if ($log->obstacle)
                        <div class="logbook-detail-box">
                            <span class="label">Kendala</span>
                            <span class="val">{{ $log->obstacle }}</span>
                        </div>
                    @endif
                    @if ($log->solution)
                        <div class="logbook-detail-box">
                            <span class="label">Solusi</span>
                            <span class="val">{{ $log->solution }}</span>
                        </div>
                    @endif
                </div>

                <div class="logbook-description-box">
                    <span class="label">Deskripsi Aktivitas</span>
                    <p style="white-space: pre-line;">{{ $log->description }}</p>

                    @if ($log->documentation_path || $log->documentation_url)
                        <div class="logbook-doc-links">
                            @if ($log->documentation_path)
                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($log->documentation_path) }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">
                                    <iconify-icon icon="lucide:file-image" width="14" height="14" aria-hidden="true"></iconify-icon>
                                    <span>Lihat file dokumentasi</span>
                                </a>
                            @endif
                            @if ($log->documentation_url)
                                <a href="{{ $log->documentation_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">
                                    <iconify-icon icon="lucide:external-link" width="14" height="14" aria-hidden="true"></iconify-icon>
                                    <span>Buka tautan dokumentasi</span>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>

                @if ($log->supervisor_note)
                    <div class="review-note">
                        <strong>Catatan Dosen Pembimbing:</strong> {{ $log->supervisor_note }}
                    </div>
                @endif

                <form action="{{ route('dosen.logs.review', $log->id) }}" method="POST" class="workflow-form form-grid logbook-review-form">
                    @csrf
                    <label class="form-field">
                        <span>Status Keputusan <span class="required-star" aria-hidden="true">*</span></span>
                        <select name="status" class="form-control" required>
                            <option value="approved" {{ $log->status === 'approved' ? 'selected' : '' }}>Setujui Kegiatan</option>
                            <option value="revision" {{ $log->status === 'revision' ? 'selected' : '' }}>Minta Revisi Kegiatan</option>
                        </select>
                    </label>

                    <label class="form-field form-field-wide">
                        <span>Catatan &amp; Umpan Balik Pembimbing</span>
                        <textarea name="supervisor_note" rows="2" class="form-control" placeholder="Tuliskan catatan, saran, atau instruksi perbaikan untuk mahasiswa...">{{ old('supervisor_note', $log->supervisor_note) }}</textarea>
                    </label>

                    <div class="form-field-wide form-actions">
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Tinjauan Logbook</button>
                    </div>
                </form>
            </div>
        </details>
    @empty
        <div class="empty-state">
            <div style="margin-bottom: 8px; color: #94a3b8;">
                <iconify-icon icon="lucide:book-open" width="28" height="28" aria-hidden="true"></iconify-icon>
            </div>
            <strong>Tidak ada catatan logbook</strong>
            {{ $statusFilter !== 'all'
                ? 'Tidak ditemukan logbook untuk filter status ini.'
                : 'Mahasiswa belum mengisi catatan logbook harian untuk Kuliah Praktik ini.' }}
        </div>
    @endforelse
</div>

@if ($logs->hasPages())
    <div class="simpul-pagination">
        <span class="simpul-pagination-info">
            Menampilkan {{ $logs->firstItem() }}–{{ $logs->lastItem() }} dari {{ $logs->total() }} logbook
        </span>
        <div class="simpul-pagination-controls">
            @if ($logs->onFirstPage())
                <span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Sebelumnya</span>
            @else
                <a href="{{ $logs->previousPageUrl() }}" class="btn btn-outline btn-sm">Sebelumnya</a>
            @endif

            <span class="simpul-pagination-page">
                Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }}
            </span>

            @if ($logs->hasMorePages())
                <a href="{{ $logs->nextPageUrl() }}" class="btn btn-outline btn-sm">Berikutnya</a>
            @else
                <span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Berikutnya</span>
            @endif
        </div>
    </div>
@endif
