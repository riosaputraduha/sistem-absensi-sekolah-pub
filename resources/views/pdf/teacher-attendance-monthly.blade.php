<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #333;
        }
        .header {
            border-bottom: 3px solid #4CAF50;
            margin-bottom: 30px;
            padding-bottom: 15px;
            text-align: center;
        }
        .header h2 {
            margin: 0;
            color: #1a1a1a;
            font-size: 20px;
        }
        .header h3 {
            margin: 10px 0 0 0;
            color: #4CAF50;
            font-size: 18px;
        }
        .header .period {
            margin-top: 10px;
            font-size: 14px;
            color: #666;
        }
        .stats-container {
            display: flex;
            gap: 10px;
            margin: 25px 0;
            flex-wrap: wrap;
        }
        .stat-card {
            flex: 1;
            min-width: 150px;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 15px;
            text-align: center;
            background: #f9f9f9;
        }
        .stat-card .label {
            font-size: 13px;
            color: #666;
            margin-bottom: 8px;
        }
        .stat-card .value {
            font-size: 24px;
            font-weight: bold;
            color: #4CAF50;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 25px 0;
            font-size: 13px;
        }
        th {
            background: #4CAF50;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: bold;
        }
        td {
            border-bottom: 1px solid #ddd;
            padding: 10px 12px;
        }
        tr:nth-child(even) {
            background: #f9f9f9;
        }
        .footer {
            margin-top: 40px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
            font-size: 12px;
            color: #999;
            text-align: right;
        }
        .status-hadir { color: #4CAF50; font-weight: bold; }
        .status-terlambat { color: #FF9800; font-weight: bold; }
        .status-izin { color: #2196F3; font-weight: bold; }
        .status-sakit { color: #F44336; font-weight: bold; }
        .status-alpha { color: #9C27B0; font-weight: bold; }
        .late-indicator { background: #FFF3E0; padding: 3px 6px; border-radius: 3px; font-size: 11px; }
        .teacher-info {
            background: #f0f8ff;
            border-left: 4px solid #4CAF50;
            padding: 12px;
            margin: 20px 0;
            border-radius: 3px;
        }
        .teacher-info strong {
            color: #4CAF50;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $schoolName }}</h2>
        <h3>Laporan Absensi Guru</h3>
        <div class="period">
            Bulan: {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}
        </div>
    </div>

    @if($teacher)
        <div class="teacher-info">
            <strong>Guru:</strong> {{ $teacher->nama }} ({{ $teacher->nip }})
        </div>
    @endif

    <div class="stats-container">
        <div class="stat-card">
            <div class="label">Hadir</div>
            <div class="value">{{ $stats['hadir'] }}</div>
        </div>
        <div class="stat-card">
            <div class="label">Terlambat</div>
            <div class="value">{{ $stats['terlambat'] }}</div>
        </div>
        <div class="stat-card">
            <div class="label">Izin</div>
            <div class="value">{{ $stats['izin'] }}</div>
        </div>
        <div class="stat-card">
            <div class="label">Sakit</div>
            <div class="value">{{ $stats['sakit'] }}</div>
        </div>
        <div class="stat-card">
            <div class="label">Alfa</div>
            <div class="value">{{ $stats['alpha'] }}</div>
        </div>
    </div>

    @if($stats['total'] > 0)
        <table>
            <thead>
                <tr>
                    <th style="width: 10%">No.</th>
                    <th style="width: 20%">Tanggal</th>
                    <th style="width: 15%">Jam Masuk</th>
                    <th style="width: 15%">Jam Keluar</th>
                    <th style="width: 15%">Status</th>
                    <th style="width: 25%">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($attendances as $key => $attendance)
                    <tr>
                        <td>{{ $key + 1 }}</td>
                        <td>{{ \Carbon\Carbon::parse($attendance->tanggal)->format('d/m/Y') }}</td>
                        <td>{{ $attendance->check_in_time ? \Carbon\Carbon::parse($attendance->check_in_time)->format('H:i') : '-' }}</td>
                        <td>{{ $attendance->check_out_time ? \Carbon\Carbon::parse($attendance->check_out_time)->format('H:i') : '-' }}</td>
                        <td>
                            <span class="status-{{ $attendance->status }}">
                                {{ ucfirst($attendance->status) }}
                                @if($attendance->is_late)
                                    <div class="late-indicator">⏱ Terlambat</div>
                                @endif
                            </span>
                        </td>
                        <td>{{ $attendance->keterangan ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p style="text-align: center; color: #999; padding: 20px;">Tidak ada data absensi untuk periode ini</p>
    @endif

    <div class="footer">
        Generated: {{ now()->format('d/m/Y H:i:s') }} | Total Records: {{ $stats['total'] }}
    </div>
</body>
</html>
