<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Rekomendasi KP {{ $internship->applicationCode() }} | SIMPUL UNILA</title>
    <style>
        @page {
            size: A4;
            margin: 18mm 20mm;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            color: #0f172a;
            background: #f1f5f9;
            margin: 0;
            padding: 24px 16px;
            line-height: 1.55;
        }

        .toolbar {
            max-width: 794px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
        }

        .btn-primary {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        .sheet {
            max-width: 794px;
            min-height: 1050px;
            margin: 0 auto;
            background: #ffffff;
            padding: 44px 52px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            box-sizing: border-box;
        }

        .kop {
            display: flex;
            align-items: center;
            gap: 16px;
            border-bottom: 3px double #0f172a;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }

        .kop img {
            width: 66px;
            height: 66px;
            object-fit: contain;
        }

        .kop-text {
            flex: 1;
            text-align: center;
        }

        .kop-text .inst {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .kop-text .uni {
            font-size: 15px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .kop-text .addr {
            font-size: 11px;
            color: #334155;
        }

        .letter-title {
            text-align: center;
            margin: 18px 0 20px;
        }

        .letter-title h1 {
            margin: 0;
            font-size: 15px;
            text-decoration: underline;
            text-transform: uppercase;
        }

        .letter-title p {
            margin: 4px 0 0;
            font-size: 12.5px;
        }

        table.student-table {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0 18px;
            font-size: 13px;
        }

        table.student-table th,
        table.student-table td {
            border: 1px solid #334155;
            padding: 7px 10px;
            text-align: left;
        }

        table.student-table th {
            background: #f8fafc;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 16px;
            font-size: 13.5px;
        }

        .meta-table td {
            padding: 3px 4px;
            vertical-align: top;
        }

        .signature {
            margin-top: 42px;
            display: flex;
            justify-content: flex-end;
        }

        .signature-box {
            width: 280px;
            font-size: 13.5px;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .toolbar {
                display: none;
            }

            .sheet {
                box-shadow: none;
                padding: 0;
                min-height: auto;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('mahasiswa.dashboard') }}" class="btn">&larr; Kembali ke Dashboard</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <div class="kop">
            <img src="{{ asset('images/simpul-logo.png') }}" alt="Logo Universitas Lampung">
            <div class="kop-text">
                <div class="inst">Kementerian Pendidikan Tinggi, Sains, dan Teknologi</div>
                <div class="uni">Universitas Lampung · Fakultas Matematika dan Ilmu Pengetahuan Alam</div>
                <div class="inst">Jurusan Ilmu Komputer</div>
                <div class="addr">Jl. Prof. Dr. Sumantri Brojonegoro No. 1, Gedung Meneng, Bandar Lampung 35145</div>
            </div>
        </div>

        <div class="letter-title">
            <h1>Surat Rekomendasi / Pengantar Kuliah Praktik</h1>
            <p>Nomor: {{ $internship->letter_number ?: $internship->applicationCode().'/UN26.17.07/KP/'.now()->year }}</p>
        </div>

        <p style="font-size: 13.5px; text-align: justify;">
            Yang bertanda tangan di bawah ini, Admin / Pengelola Kuliah Praktik Jurusan Ilmu Komputer FMIPA Universitas Lampung,
            dengan ini menerangkan dan merekomendasikan mahasiswa berikut untuk melaksanakan kegiatan <strong>Kuliah Praktik (KP)</strong>:
        </p>

        @php
            $members = $internship->group_id && $internship->group && $internship->group->members->isNotEmpty()
                ? $internship->group->members->map(fn ($member) => $member->student)->filter()
                : collect([$internship->student])->filter();
        @endphp

        <table class="student-table">
            <thead>
                <tr>
                    <th style="width: 40px;">No</th>
                    <th>Nama Lengkap</th>
                    <th style="width: 140px;">NPM</th>
                    <th>Program Studi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($members as $index => $memberStudent)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $memberStudent->user?->name ?? '-' }}</td>
                        <td>{{ $memberStudent->npm }}</td>
                        <td>{{ $memberStudent->major }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p style="font-size: 13.5px; margin-bottom: 6px;">Untuk melaksanakan Kuliah Praktik pada instansi tujuan berikut:</p>

        <table class="meta-table">
            <tr>
                <td style="width: 170px;">ID Pengajuan</td>
                <td style="width: 14px;">:</td>
                <td><strong>{{ $internship->applicationCode() }}</strong></td>
            </tr>
            <tr>
                <td>Nama Instansi</td>
                <td>:</td>
                <td><strong>{{ $internship->company->name }}</strong></td>
            </tr>
            <tr>
                <td>Alamat &amp; Kota</td>
                <td>:</td>
                <td>{{ $internship->company->address }}, {{ $internship->company->city }}</td>
            </tr>
            <tr>
                <td>Periode Pelaksanaan</td>
                <td>:</td>
                <td>
                    {{ $internship->periodLabel() }}
                    ({{ $internship->start_date?->locale('id')->translatedFormat('d F Y') }}
                    s.d.
                    {{ $internship->end_date?->locale('id')->translatedFormat('d F Y') }})
                </td>
            </tr>
            @if ($internship->title)
                <tr>
                    <td>Rencana Topik / Judul</td>
                    <td>:</td>
                    <td>{{ $internship->title }}</td>
                </tr>
            @endif
        </table>

        <p style="font-size: 13.5px; text-align: justify;">
            Demikian surat rekomendasi ini diterbitkan sebagai pengantar resmi permohonan Kuliah Praktik kepada pimpinan instansi tujuan.
            Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.
        </p>

        <div class="signature">
            <div class="signature-box">
                <div>Bandar Lampung, {{ ($internship->letter_issued_at ?? now())->locale('id')->translatedFormat('d F Y') }}</div>
                <div>Jurusan Ilmu Komputer FMIPA Unila,</div>
                <div style="height: 64px;"></div>
                <div style="font-weight: 700; text-decoration: underline;">Koordinator / Admin Kuliah Praktik</div>
                <div>Jurusan Ilmu Komputer</div>
            </div>
        </div>
    </div>
</body>
</html>
