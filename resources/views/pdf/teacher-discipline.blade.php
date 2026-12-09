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
        .summary-container {
            display: flex;
            gap: 15px;
            margin: 25px 0;
        }
        .summary-box {
            flex: 1;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 15px;
            background: #f9f9f9;
        }
        .summary-box h4 {
            margin: 0 0 10px 0;
            color: #4CAF50;
            font-size: 13px;
        }
        .summary-box .value {
            font-size: 28px;
            font-weight: bold;
            color: #1a1a1a;
        }
        .summary-box .note {
            margin-top: 8px;
            font-size: 12px;
            color: #666;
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
        .alert-box {
            background: #FFF3E0;
            border-left: 4px solid #FF9800;
            padding: 12px;
            margin: 20px 0;
            border-radius: 3px;
        }
        .alert-box h5 {
            margin: 0 0 8px 0;
            color: #E65100;
        }
        .recommendations {
            background: #E8F5E9;
            border-left: 4px solid #4CAF50;
            padding: 15px;
            margin: 25px 0;
            border-radius: 3px;
            font-size: 13px;
        }
        .recommendations h5 {
            margin: 0 0 10px 0;
            color: #2E7D32;
        }
        .recommendations li {
            margin-bottom: 8px;
        }
        .footer {
            margin-top: 40px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
            font-size: 11px;
            color: #999;
            text-align: right;
        }
        .no-data {
            text-align: center;
            color: #999;
            padding: 20px;
        }
        .rank-badge {
            display: inline-block;
            background: #F44336;
            color: white;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            text-align: center;
            line-height: 24px;
            font-weight: bold;
            font-size: 12px;
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $schoolName }}</h2>
        <h3>Laporan Disiplin Guru</h3>
        <div class="period">
            Bulan: {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}
        </div>
    </div>

    <div class="summary-container">
        <div class="summary-box">
            <h4>Total Guru</h4>
            <div class="value">{{ $totalTeachers }}</div>
        </div>
        <div class="summary-box">
            <h4>Guru Bermasalah</h4>
            <div class="value">{{ $totalProblematic }}</div>
            <div class="note">
                @if($totalProblematic > 0)
                    ({{ round(($totalProblematic/$totalTeachers)*100, 1) }}%)
                @else
                    (0%)
                @endif
            </div>
        </div>
    </div>

    @if($totalProblematic > 0)
        <div class="alert-box">
            <h5>⚠️ Perhatian</h5>
            <p>Terdapat {{ $totalProblematic }} guru dengan catatan kehadiran yang perlu ditindaklanjuti dalam bulan {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}.</p>
        </div>

        <h4 style="color: #4CAF50; margin: 25px 0 15px 0;">Guru dengan Masalah Kehadiran (Top {{ count($problemTeachers) }})</h4>

        <table>
            <thead>
                <tr>
                    <th style="width: 5%">Rank</th>
                    <th style="width: 15%">NIP</th>
                    <th style="width: 25%">Nama Guru</th>
                    <th style="width: 12%">Tidak Hadir</th>
                    <th style="width: 12%">Terlambat</th>
                    <th style="width: 15%">Total Masalah</th>
                    <th style="width: 16%">Status Urgensi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($problemTeachers as $key => $item)
                    <tr>
                        <td>
                            <span class="rank-badge">{{ $key + 1 }}</span>
                        </td>
                        <td>{{ $item['teacher']->nip }}</td>
                        <td><strong>{{ $item['teacher']->nama }}</strong></td>
                        <td style="text-align: center;">{{ $item['alpha_count'] }}</td>
                        <td style="text-align: center;">{{ $item['late_count'] }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $item['issue_count'] }}</td>
                        <td style="text-align: center;">
                            @if($item['issue_count'] >= 8)
                                <span style="background: #F44336; color: white; padding: 3px 6px; border-radius: 3px; font-size: 11px; font-weight: bold;">🔴 Kritis</span>
                            @elseif($item['issue_count'] >= 5)
                                <span style="background: #FF9800; color: white; padding: 3px 6px; border-radius: 3px; font-size: 11px; font-weight: bold;">🟠 Tinggi</span>
                            @else
                                <span style="background: #FFC107; color: #333; padding: 3px 6px; border-radius: 3px; font-size: 11px; font-weight: bold;">🟡 Sedang</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="no-data">
            <p>✓ Semua guru memiliki catatan kehadiran yang baik</p>
            <p style="font-size: 12px;">Tidak ada guru dengan masalah kehadiran dalam bulan {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}</p>
        </div>
    @endif

    <div class="recommendations">
        <h5>📋 Rekomendasi & Tindakan Lanjut</h5>
        <ul>
            @if($totalProblematic == 0)
                <li>✓ Pertahankan standar kehadiran yang sudah baik</li>
                <li>Lanjutkan pemantauan kehadiran secara berkala</li>
            @else
                @if(collect($problemTeachers)->where('issue_count', '>=', 8)->count() > 0)
                    <li><strong>Prioritas Kritis:</strong> Lakukan pemanggilan dan pembinaan kepada guru dengan status "Kritis"</li>
                @endif
                @if(collect($problemTeachers)->where('issue_count', '>=', 5)->count() > 0)
                    <li><strong>Prioritas Tinggi:</strong> Tindak lanjuti guru dengan status "Tinggi" melalui kordinasi langsung</li>
                @endif
                <li>Dokumentasikan semua pertemuan dan kesepakatan dengan guru</li>
                <li>Monitor perkembangan kehadiran guru setiap minggu</li>
                <li>Pertimbangkan tindakan disipliner sesuai kebijakan sekolah untuk kasus berulang</li>
            @endif
        </ul>
    </div>

    <div class="footer">
        <strong>Catatan Teknis:</strong> Tidak Hadir = Alpha | Terlambat = Check-in setelah pukul 08:00<br>
        Generated: {{ now()->format('d/m/Y H:i:s') }}
    </div>
</body>
</html>
