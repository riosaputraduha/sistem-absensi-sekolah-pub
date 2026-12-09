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
        .class-info {
            background: #f0f8ff;
            border-left: 4px solid #4CAF50;
            padding: 12px;
            margin: 20px 0;
            border-radius: 3px;
        }
        .class-info strong {
            color: #4CAF50;
        }
        .stats-container {
            display: flex;
            gap: 10px;
            margin: 25px 0;
            flex-wrap: wrap;
        }
        .stat-card {
            flex: 1;
            min-width: 120px;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 12px;
            text-align: center;
            background: #f9f9f9;
            font-size: 13px;
        }
        .stat-card .label {
            color: #666;
            margin-bottom: 6px;
            font-size: 12px;
        }
        .stat-card .value {
            font-size: 22px;
            font-weight: bold;
            color: #4CAF50;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 25px 0;
            font-size: 12px;
        }
        th {
            background: #4CAF50;
            color: white;
            padding: 10px;
            text-align: left;
            font-weight: bold;
        }
        td {
            border-bottom: 1px solid #ddd;
            padding: 8px 10px;
        }
        tr:nth-child(even) {
            background: #f9f9f9;
        }
        .percentage {
            font-weight: bold;
            text-align: center;
        }
        .percentage.high { color: #4CAF50; }
        .percentage.medium { color: #FF9800; }
        .percentage.low { color: #F44336; }
        .footer {
            margin-top: 40px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
            font-size: 11px;
            color: #999;
        }
        .summary {
            background: #f5f5f5;
            padding: 12px;
            margin-top: 20px;
            border-radius: 3px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $schoolName }}</h2>
        <h3>Laporan Absensi Siswa</h3>
        <div class="period">
            Bulan: {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}
        </div>
    </div>

    @if($kelas)
        <div class="class-info">
            <strong>Kelas:</strong> {{ $kelas->nama_kelas }}
        </div>
    @endif

    <div class="stats-container">
        <div class="stat-card">
            <div class="label">Total Hadir</div>
            <div class="value">{{ $classStats['hadir'] }}</div>
        </div>
        <div class="stat-card">
            <div class="label">Total Sakit</div>
            <div class="value">{{ $classStats['sakit'] }}</div>
        </div>
        <div class="stat-card">
            <div class="label">Total Izin</div>
            <div class="value">{{ $classStats['izin'] }}</div>
        </div>
        <div class="stat-card">
            <div class="label">Total Alfa</div>
            <div class="value">{{ $classStats['alfa'] }}</div>
        </div>
    </div>

    @if($studentStats && count($studentStats) > 0)
        <table>
            <thead>
                <tr>
                    <th style="width: 8%">No.</th>
                    <th style="width: 12%">NIS</th>
                    <th style="width: 25%">Nama Siswa</th>
                    <th style="width: 10%">Hadir</th>
                    <th style="width: 10%">Sakit</th>
                    <th style="width: 10%">Izin</th>
                    <th style="width: 10%">Alfa</th>
                    <th style="width: 15%">Kehadiran %</th>
                </tr>
            </thead>
            <tbody>
                @foreach($studentStats as $key => $item)
                    <tr>
                        <td>{{ $key + 1 }}</td>
                        <td>{{ $item['siswa']->nis }}</td>
                        <td>{{ $item['siswa']->nama }}</td>
                        <td style="text-align: center;">{{ $item['hadir'] }}</td>
                        <td style="text-align: center;">{{ $item['sakit'] }}</td>
                        <td style="text-align: center;">{{ $item['izin'] }}</td>
                        <td style="text-align: center;">{{ $item['alfa'] }}</td>
                        <td class="percentage
                            @if($item['percentage'] >= 90) high
                            @elseif($item['percentage'] >= 75) medium
                            @else low
                            @endif
                        ">
                            {{ $item['percentage'] }}%
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="summary">
            <strong>Ringkasan Kelas:</strong><br>
            Total Siswa: {{ count($studentStats) }} | Total Kehadiran: {{ $classStats['total'] }} |
            Rata-rata Kehadiran:
            <strong>
                @php
                    $avgPercentage = count($studentStats) > 0
                        ? round(collect($studentStats)->average('percentage'), 2)
                        : 0;
                @endphp
                {{ $avgPercentage }}%
            </strong>
        </div>
    @else
        <p style="text-align: center; color: #999; padding: 20px;">Tidak ada data siswa atau absensi untuk periode ini</p>
    @endif

    <div class="footer">
        <strong>Keterangan:</strong> Kehadiran % = (Hadir / (Hadir + Sakit + Izin + Alfa)) × 100<br>
        Generated: {{ now()->format('d/m/Y H:i:s') }}
    </div>
</body>
</html>
