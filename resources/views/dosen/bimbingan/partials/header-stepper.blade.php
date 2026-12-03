<div class="workflow-page-header workflow-page-header-inline">
    <a
        href="{{ route('dosen.students.index') }}"
        class="workflow-back-button"
        aria-label="Kembali ke Daftar Mahasiswa Bimbingan"
    >
        <iconify-icon icon="lucide:chevron-left" width="24" height="24" aria-hidden="true"></iconify-icon>
    </a>
    <div class="page-top">
        <div>
            <h1>Bimbingan KP: {{ $internship->student_name }}</h1>
            <p>{{ $internship->title ?: 'Judul KP belum diisi' }}</p>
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
        <strong>Terjadi kesalahan validasi:</strong>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $stepperItems = [
        [
            'key' => 'info',
            'label' => '1. Informasi Pelaksanaan',
            'icon' => 'lucide:clipboard-list',
            'route' => route('dosen.students.show', $internship->id),
        ],
        [
            'key' => 'logbook',
            'label' => '2. Logbook Harian (' . $logCounts['all'] . ')',
            'icon' => 'lucide:book-open',
            'route' => route('dosen.students.logbook', $internship->id),
        ],
        [
            'key' => 'reports',
            'label' => '3. Laporan Akhir (' . $reportCounts['all'] . ')',
            'icon' => 'lucide:file-text',
            'route' => route('dosen.students.reports', $internship->id),
        ],
        [
            'key' => 'sidang',
            'label' => '4. Sidang & Nilai',
            'icon' => 'lucide:graduation-cap',
            'route' => route('dosen.students.sidang', $internship->id),
        ],
    ];
@endphp

<nav class="bimbingan-stepper" aria-label="Tahapan Bimbingan KP">
    @foreach ($stepperItems as $item)
        @php
            $stage = $stages[$item['key']];
            $isActive = $activeStage === $item['key'];
            $isUnlocked = $stage['unlocked'];
            $isCompleted = $stage['completed'];
        @endphp

        @if ($isUnlocked)
            <a
                href="{{ $item['route'] }}"
                class="stage-pill {{ $isActive ? 'is-active' : ($isCompleted ? 'is-completed' : '') }}"
                @if ($isActive) aria-current="step" @endif
            >
                <iconify-icon
                    icon="{{ $isCompleted && ! $isActive ? 'lucide:check-circle-2' : $item['icon'] }}"
                    width="15"
                    height="15"
                    aria-hidden="true"
                ></iconify-icon>
                <span>{{ $item['label'] }}</span>
            </a>
        @else
            <span
                class="stage-pill is-locked"
                aria-disabled="true"
                title="{{ $stage['lock_reason'] }}"
            >
                <iconify-icon icon="lucide:lock" width="14" height="14" aria-hidden="true"></iconify-icon>
                <span>{{ $item['label'] }}</span>
            </span>
        @endif
    @endforeach
</nav>
