@extends('layouts.dosen')

@section('title', 'Pemeriksaan Logbook')

@section('content')
    <div class="workflow-page-header workflow-page-header-inline">
        <a
            href="{{ $selectedStudent ? route('dosen.logs.index') : route('dosen.dashboard') }}"
            class="workflow-back-button"
            aria-label="{{ $selectedStudent ? 'Kembali ke Daftar Mahasiswa' : 'Kembali ke Dashboard' }}"
        >
            <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
        </a>
        <div class="page-top">
            <div>
                <h1>Pemeriksaan Logbook Kegiatan</h1>
                @if (! $selectedStudent)
                    <p>Pilih mahasiswa terlebih dahulu untuk melihat dan memeriksa rincian logbook hariannya.</p>
                @endif
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="notice notice-success" role="status">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="notice notice-error" role="alert">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <strong>Terjadi kesalahan:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($selectedStudent)
        <!-- IDENTITAS MAHASISWA TERPILIH (DI ATAS GRAFIK) -->
        <section class="panel workflow-panel" style="margin-bottom: 18px; background: #fbfdff;">
            <div class="panel-title" style="margin-bottom: 0;">
                <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                    <div class="mini-avatar">
                        {{ strtoupper(mb_substr($selectedStudent->name, 0, 1)) }}
                    </div>
                    <div style="min-width: 0;">
                        <h2>{{ $selectedStudent->name }} · <span style="color: var(--muted); font-size: 13px; font-weight: 400;">{{ $selectedStudent->npm }}</span></h2>
                        <p style="color: var(--muted); font-size: 12.5px; margin-top: 2px;">
                            {{ $selectedStudent->company_name }} · "{{ $selectedStudent->internship_title ?: 'Judul KP belum diisi' }}"
                        </p>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <!-- RINGKASAN METRIK LOGBOOK -->
    <div class="stat-grid" style="margin-bottom: 20px;">
        <div class="stat-card blue">
            <div class="stat-number">{{ number_format($counts['all']) }}</div>
            <div class="stat-label">Total Logbook</div>
            <div class="stat-hint">{{ $selectedStudent ? 'Catatan mahasiswa terpilih' : 'Seluruh catatan kegiatan' }}</div>
        </div>
        <div class="stat-card yellow">
            <div class="stat-number">{{ number_format($counts['submitted']) }}</div>
            <div class="stat-label">Menunggu Review</div>
            <div class="stat-hint">Perlu tindakan dosen</div>
        </div>
        <div class="stat-card green">
            <div class="stat-number">{{ number_format($counts['approved']) }}</div>
            <div class="stat-label">Disetujui</div>
            <div class="stat-hint">Kegiatan valid &amp; diverifikasi</div>
        </div>
        <div class="stat-card red">
            <div class="stat-number">{{ number_format($counts['revision']) }}</div>
            <div class="stat-label">Perlu Revisi</div>
            <div class="stat-hint">Menunggu perbaikan mahasiswa</div>
        </div>
    </div>

    @include('partials.monthly-logbook-chart', [
        'monthlyLogTrend' => $monthlyLogTrend,
        'logSummary' => $logSummary,
        'chartId' => 'dosenLogbookTrend',
        'chartWide' => true,
        'chartTitle' => 'Grafik Aktivitas Logbook Mahasiswa Bimbingan (6 Bulan)',
        'chartSubtitle' => $selectedStudent
            ? 'Tren bulanan logbook untuk '.$selectedStudent->name.' ('.$selectedStudent->npm.').'
            : 'Rekapitulasi bulanan logbook masuk dan disetujui dari seluruh mahasiswa bimbingan Anda.',
        'extraSummaryPill' => [
            'label' => 'Mahasiswa Bimbingan',
            'value' => $myStudents->count().' orang',
        ],
    ])

    @if (! $selectedStudent)
        <!-- FILTER & DROPDOWN CARI MAHASISWA -->
        <div class="filter-bar">
            <div class="filter-group">
                <a href="{{ route('dosen.logs.index', ['status' => 'all']) }}" class="filter-pill {{ $statusFilter === 'all' ? 'active' : '' }}">
                    Semua Mahasiswa <span class="filter-count">{{ $myStudents->count() }}</span>
                </a>
                <a href="{{ route('dosen.logs.index', ['status' => 'submitted']) }}" class="filter-pill {{ $statusFilter === 'submitted' ? 'active' : '' }}">
                    Ada Logbook Menunggu <span class="filter-count">{{ $myStudents->where('submitted_logs', '>', 0)->count() }}</span>
                </a>
            </div>

            <form method="GET" action="{{ route('dosen.logs.index') }}" class="dosen-filter-form" id="dosenStudentLogbookForm">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <input type="hidden" name="student_id" id="selectedStudentIdInput" value="{{ $studentFilter }}">

                <div class="student-combobox" id="studentCombobox">
                    <button
                        type="button"
                        class="student-combobox-trigger"
                        id="studentComboboxTrigger"
                        aria-haspopup="listbox"
                        aria-expanded="false"
                        aria-controls="studentComboboxMenu"
                    >
                        <span class="student-combobox-trigger-text">-- Pilih / Cari Mahasiswa --</span>
                        <iconify-icon icon="lucide:chevron-down" width="16" height="16" aria-hidden="true"></iconify-icon>
                    </button>

                    <div class="student-combobox-menu" id="studentComboboxMenu" hidden>
                        <input
                            type="search"
                            class="student-combobox-search"
                            id="studentComboboxSearch"
                            placeholder="Ketik nama atau NPM mahasiswa..."
                            aria-label="Cari nama mahasiswa"
                            autocomplete="off"
                        >
                        <div class="student-combobox-options" role="listbox" id="studentComboboxOptions">
                            <button
                                type="button"
                                class="student-combobox-option is-selected"
                                data-student-id=""
                                data-search-text="semua mahasiswa"
                            >
                                -- Semua Mahasiswa --
                            </button>
                            @foreach ($myStudents as $st)
                                <button
                                    type="button"
                                    class="student-combobox-option"
                                    data-student-id="{{ $st->internship_id }}"
                                    data-search-text="{{ mb_strtolower($st->name.' '.$st->npm) }}"
                                >
                                    {{ $st->name }} ({{ $st->npm }})
                                </button>
                            @endforeach
                        </div>
                        <div class="student-combobox-empty" id="studentComboboxEmpty" hidden>
                            Mahasiswa tidak ditemukan.
                        </div>
                    </div>
                </div>

                @if ($statusFilter !== 'all')
                    <a href="{{ route('dosen.logs.index') }}" class="btn btn-outline btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <!-- PILIHAN NAMA MAHASISWA -->
        @php
            $displayedStudents = $statusFilter === 'submitted'
                ? $myStudents->where('submitted_logs', '>', 0)->values()
                : $myStudents;
        @endphp
        <section class="panel workflow-panel">
            <div class="panel-title">
                <div>
                    <h2>Pilih Mahasiswa untuk Memeriksa Logbook</h2>
                    <p style="margin-top: 3px; color: var(--muted); font-size: 12.5px;">
                        Klik nama mahasiswa untuk membuka rincian catatan logbook dan memberikan persetujuan atau revisi.
                    </p>
                </div>
                <span class="small-badge">{{ $displayedStudents->count() }} mahasiswa</span>
            </div>

            @forelse ($displayedStudents as $student)
                <div class="list-row" style="flex-wrap: wrap; gap: 14px;">
                    <div class="mini-avatar">
                        {{ strtoupper(mb_substr($student->name, 0, 1)) }}
                    </div>

                    <div class="row-body" style="min-width: 220px;">
                        <div class="row-title">
                            {{ $student->name }}
                            <span style="color: var(--muted); font-size: 12px; font-weight: 400;">· {{ $student->npm }}</span>
                        </div>
                        <div class="row-meta">
                            {{ $student->company_name }} · "{{ $student->internship_title ?: 'Judul KP belum diisi' }}"
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span class="small-badge">{{ $student->total_logs }} logbook</span>
                        @if ($student->submitted_logs > 0)
                            <span class="status-pill submitted">{{ $student->submitted_logs }} menunggu</span>
                        @endif
                        @if ($student->approved_logs > 0)
                            <span class="status-pill approved">{{ $student->approved_logs }} disetujui</span>
                        @endif
                        @if ($student->revision_logs > 0)
                            <span class="status-pill revision">{{ $student->revision_logs }} revisi</span>
                        @endif
                        <a
                            href="{{ route('dosen.logs.index', array_filter(['student_id' => $student->internship_id, 'status' => $statusFilter !== 'all' ? $statusFilter : null])) }}"
                            class="btn btn-primary btn-sm"
                        >
                            Periksa Logbook
                        </a>
                    </div>
                </div>
            @empty
                <div class="empty-state">
                    <strong>Tidak ada mahasiswa yang sesuai</strong>
                    Belum ada mahasiswa bimbingan atau tidak ada logbook yang sedang menunggu pemeriksaan.
                </div>
            @endforelse
        </section>
    @else
        <!-- DETAIL LOGBOOK MAHASISWA TERPILIH -->
        <section class="panel workflow-panel">
            <div class="panel-title">
                <div>
                    <h2>Daftar Logbook Harian</h2>
                    <p style="margin-top: 3px; color: var(--muted); font-size: 12.5px; font-weight: 400;">
                        Klik salah satu baris untuk membuka rincian aktivitas dan memberikan keputusan review.
                    </p>
                </div>
                <span class="small-badge">{{ $counts['all'] }} Catatan</span>
            </div>

            @include('partials.dosen-logbook-list', [
                'logs' => $logs,
                'logCounts' => $counts,
                'statusFilter' => $statusFilter,
                'search' => $search,
                'filterAction' => route('dosen.logs.index'),
                'extraQueryParams' => ['student_id' => $studentFilter],
            ])
        </section>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const combobox = document.getElementById('studentCombobox');
        const trigger = document.getElementById('studentComboboxTrigger');
        const menu = document.getElementById('studentComboboxMenu');
        const searchInput = document.getElementById('studentComboboxSearch');
        const optionsContainer = document.getElementById('studentComboboxOptions');
        const emptyMessage = document.getElementById('studentComboboxEmpty');
        const hiddenInput = document.getElementById('selectedStudentIdInput');
        const filterForm = document.getElementById('dosenStudentLogbookForm');

        if (!combobox || !trigger || !menu || !searchInput || !optionsContainer || !hiddenInput || !filterForm) {
            return;
        }

        const optionButtons = Array.from(optionsContainer.querySelectorAll('.student-combobox-option'));

        function openMenu() {
            menu.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            searchInput.value = '';
            filterOptions('');
            searchInput.focus();
        }

        function closeMenu() {
            menu.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        }

        function filterOptions(keyword) {
            const normalized = keyword.trim().toLowerCase();
            let visibleCount = 0;

            optionButtons.forEach(function (button) {
                const text = button.dataset.searchText || '';
                const matches = normalized === '' || text.includes(normalized);
                button.hidden = !matches;

                if (matches) {
                    visibleCount++;
                }
            });

            if (emptyMessage) {
                emptyMessage.hidden = visibleCount > 0;
            }
        }

        trigger.addEventListener('click', function () {
            if (menu.hidden) {
                openMenu();
            } else {
                closeMenu();
            }
        });

        searchInput.addEventListener('input', function () {
            filterOptions(this.value);
        });

        optionButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                hiddenInput.value = this.dataset.studentId || '';
                closeMenu();
                filterForm.submit();
            });
        });

        document.addEventListener('click', function (event) {
            if (!combobox.contains(event.target)) {
                closeMenu();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !menu.hidden) {
                closeMenu();
                trigger.focus();
            }
        });
    });
</script>
@endpush
