<div class="filter-bar">
    <div class="filter-group">
        @foreach ([
            'all' => ['label' => 'Semua', 'count' => $statusCounts['all']],
            'submitted' => ['label' => 'Menunggu ACC', 'count' => $statusCounts['submitted']],
            'scheduled' => ['label' => 'Terjadwal', 'count' => $statusCounts['scheduled']],
            'completed' => ['label' => 'Selesai', 'count' => $statusCounts['completed']],
            'rejected' => ['label' => 'Ditolak', 'count' => $statusCounts['rejected']],
        ] as $key => $pill)
            <a
                href="{{ route('admin.sidang.index', array_filter(['status' => $key !== 'all' ? $key : null, 'search' => ($search ?? '') !== '' ? $search : null])) }}"
                class="filter-pill {{ $statusFilter === $key ? 'active' : '' }}"
            >
                {{ $pill['label'] }} <span class="filter-count">{{ $pill['count'] }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.sidang.index') }}" class="dosen-filter-form" style="justify-content: flex-start; gap: 10px;">
        <input type="hidden" name="status" value="{{ $statusFilter }}">
        <input
            type="search"
            name="search"
            value="{{ $search ?? '' }}"
            class="form-control"
            style="width: auto; min-width: 220px;"
            placeholder="Cari nama, NPM, judul, atau ruang..."
            aria-label="Cari Pengajuan Sidang"
        >
        <button type="submit" class="btn btn-primary btn-sm">Cari</button>
        @if (($search ?? '') !== '')
            <a href="{{ route('admin.sidang.index', $statusFilter !== 'all' ? ['status' => $statusFilter] : []) }}" class="btn btn-outline btn-sm">Reset</a>
        @endif
    </form>
</div>

<!-- KETERSEDIAAN RUANG SEMINAR -->
<section class="panel workflow-panel" style="margin-bottom: 18px;">
    <div class="panel-title">
        <div>
            <h2>Ketersediaan &amp; Booking Ruang Seminar</h2>
            <p style="margin-top: 3px; color: var(--muted); font-size: 12.5px; font-weight: 400;">
                Jadwal yang sudah di-ACC otomatis mengunci ruang seminar agar tidak dibooking ulang di waktu yang sama.
            </p>
        </div>
        <span class="small-badge">{{ $upcomingBookings->count() }} slot terbooking</span>
    </div>

    <div class="sidang-room-grid">
        @foreach ($rooms as $roomName)
            @php
                $roomBookings = $upcomingBookings->where('room', $roomName);
            @endphp
            <div class="sidang-room-card">
                <div class="sidang-room-header">
                    <strong>{{ $roomName }}</strong>
                    @if ($roomBookings->isEmpty())
                        <span class="status-pill approved">Kosong</span>
                    @else
                        <span class="status-pill pending">{{ $roomBookings->count() }} Terbooking</span>
                    @endif
                </div>
                @if ($roomBookings->isEmpty())
                    <p class="sidang-room-empty">Belum ada jadwal sidang yang dibooking di ruangan ini.</p>
                @else
                    <ul class="sidang-room-list">
                        @foreach ($roomBookings->take(4) as $booking)
                            <li>
                                <strong>{{ \Carbon\Carbon::parse($booking->sidang_date)->locale('id')->translatedFormat('d M Y, H:i') }} WIB</strong>
                                <span>{{ $booking->student_name }} ({{ $booking->npm }})</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach
    </div>
</section>

<!-- DAFTAR PENGAJUAN & JADWAL SIDANG -->
<section class="workflow-list">
    @forelse ($sidang as $item)
        @php
            $appCode = \App\Support\ApplicationCode::format((int) $item->internship_id, $item->application_code);
            $defaultDateTime = old('sidang_date')
                ?: ($item->proposed_date ? \Carbon\Carbon::parse($item->proposed_date)->format('Y-m-d\TH:i') : '');
            $defaultRoom = old('room') ?: ($item->proposed_room ?: '');
        @endphp
        <article class="panel workflow-panel">
            <div class="workflow-card-heading">
                <div>
                    <h2>{{ $item->student_name }} · {{ $item->npm }}</h2>
                    <p>{{ $appCode }} · {{ $item->company_name }} · {{ $item->title }}</p>
                </div>
                <span class="status-pill {{ $item->status }}">
                    {{ ['submitted' => 'Menunggu ACC', 'scheduled' => 'Terjadwal', 'completed' => 'Selesai', 'rejected' => 'Ditolak'][$item->status] ?? $item->status }}
                </span>
            </div>

            @if ($item->status === 'submitted')
                <div class="review-note" style="margin-top: 12px;">
                    <strong>Usulan Jadwal Mahasiswa:</strong>
                    @if ($item->proposed_date)
                        {{ \Carbon\Carbon::parse($item->proposed_date)->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                    @else
                        Belum ada usulan tanggal
                    @endif
                    · <strong>Ruang:</strong> {{ $item->proposed_room ?? 'Belum dipilih' }}
                    @if ($item->student_notes)
                        <div style="margin-top: 4px;">Catatan mahasiswa: {{ $item->student_notes }}</div>
                    @endif
                    @if ($item->presentation_file)
                        <div style="margin-top: 4px;">
                            <a href="{{ \App\Support\UploadStorage::url($item->presentation_file) }}" target="_blank" rel="noopener noreferrer" class="text-link">
                                Lihat slide presentasi &gt;
                            </a>
                        </div>
                    @endif
                </div>
            @endif

            @if ($item->sidang_date)
                <div class="workflow-meta">
                    <span>Jadwal Terbooking: {{ \Carbon\Carbon::parse($item->sidang_date)->locale('id')->translatedFormat('d M Y, H:i') }} WIB</span>
                    <span>Ruang: {{ $item->room ?? 'Ruang belum ditentukan' }}</span>
                    @if ($item->grade)
                        <span>Nilai: {{ $item->grade }}</span>
                    @endif
                </div>
            @endif

            @if ($item->notes)
                <div class="review-note"><strong>Catatan:</strong> {{ $item->notes }}</div>
            @endif

            @if ($item->status === 'submitted')
                <form action="{{ route('admin.sidang.schedule', $item->id) }}" method="POST" class="workflow-form form-grid">
                    @csrf
                    @method('PUT')
                    <label class="form-field">
                        <span>Tanggal dan waktu sidang <span class="required-star" aria-hidden="true">*</span></span>
                        <input class="form-control" type="datetime-local" name="sidang_date" value="{{ $defaultDateTime }}" required>
                    </label>
                    <label class="form-field">
                        <span>Ruang seminar <span class="required-star" aria-hidden="true">*</span></span>
                        <select class="form-control" name="room" required>
                            <option value="">Pilih ruang seminar</option>
                            @foreach ($rooms as $roomName)
                                <option value="{{ $roomName }}" @selected($defaultRoom === $roomName)>{{ $roomName }}</option>
                            @endforeach
                            @if ($defaultRoom !== '' && ! in_array($defaultRoom, $rooms, true))
                                <option value="{{ $defaultRoom }}" selected>{{ $defaultRoom }}</option>
                            @endif
                        </select>
                    </label>
                    <label class="form-field form-field-wide">
                        <span>Catatan Admin (Opsional)</span>
                        <input class="form-control" type="text" name="notes" value="{{ old('notes') }}" maxlength="1000" placeholder="Contoh: Harap hadir 15 menit sebelum sidang dimulai.">
                    </label>
                    <div class="form-field-wide form-actions">
                        <button type="submit" class="btn btn-primary btn-sm">ACC &amp; Booking Jadwal</button>
                    </div>
                </form>

                <form action="{{ route('admin.sidang.reject', $item->id) }}" method="POST" class="workflow-form form-grid" style="margin-top: 12px;">
                    @csrf
                    @method('PATCH')
                    <label class="form-field form-field-wide">
                        <span>Catatan penolakan <span class="required-star" aria-hidden="true">*</span></span>
                        <textarea class="form-control" name="notes" rows="3" maxlength="1000" required placeholder="Jelaskan perbaikan yang perlu dilakukan mahasiswa.">{{ old('notes') }}</textarea>
                    </label>
                    <div class="form-field-wide form-actions">
                        <button type="submit" class="btn btn-danger btn-sm">Tolak &amp; Kirim Catatan</button>
                    </div>
                </form>
            @endif
        </article>
    @empty
        <div class="panel empty-state">
            <strong>Belum ada pengajuan sidang</strong>
            Pengajuan sidang KP pada filter ini akan muncul di sini untuk diverifikasi dan dibooking.
        </div>
    @endforelse
</section>

@if ($sidang->hasPages())
    <div class="company-pagination">{{ $sidang->links() }}</div>
@endif
