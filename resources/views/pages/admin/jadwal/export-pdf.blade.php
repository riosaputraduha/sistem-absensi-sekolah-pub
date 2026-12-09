<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Jadwal Pelajaran</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            font-size: 16px;
        }
        .header p {
            margin: 5px 0;
            font-size: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        table thead {
            background-color: #4CAF50;
            color: white;
        }
        table th, table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            font-size: 11px;
        }
        table tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        table tbody tr:hover {
            background-color: #f5f5f5;
        }
        .footer {
            margin-top: 20px;
            font-size: 10px;
            text-align: right;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Jadwal Pelajaran</h1>
        @if ($tahunAjaran)
            <p><strong>Tahun Ajaran:</strong> {{ $tahunAjaran->tahun_ajaran }}</p>
        @endif
        @if ($kelas)
            <p><strong>Kelas:</strong> {{ $kelas->nama_kelas }}</p>
        @endif
        <p><strong>Tanggal Cetak:</strong> {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}</p>
    </div>

    @if ($jadwal->count())
        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">No.</th>
                    <th style="width: 12%;">Tahun Ajaran</th>
                    <th style="width: 10%;">Kelas</th>
                    <th style="width: 15%;">Guru</th>
                    <th style="width: 15%;">Mata Pelajaran</th>
                    <th style="width: 10%;">Hari</th>
                    <th style="width: 13%;">Jam</th>
                    <th style="width: 10%;">Ruangan</th>
                    <th style="width: 10%;">Kapasitas</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($jadwal as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item->tahunAjaran->tahun_ajaran }}</td>
                        <td>{{ $item->kelas->nama_kelas }}</td>
                        <td>{{ $item->guru->name }}</td>
                        <td>{{ $item->mata_pelajaran }}</td>
                        <td>{{ $item->hari }}</td>
                        <td>{{ $item->jam_mulai }} - {{ $item->jam_selesai }}</td>
                        <td>{{ $item->ruangan }}</td>
                        <td>{{ $item->kapasitas ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="footer">
            <p>Total Jadwal: {{ $jadwal->count() }} | Halaman yang dihasilkan otomatis oleh Sistem Absensi Sekolah</p>
        </div>
    @else
        <p style="text-align: center; color: #999; margin-top: 20px;">Tidak ada data jadwal untuk ditampilkan.</p>
    @endif
</body>
</html>
