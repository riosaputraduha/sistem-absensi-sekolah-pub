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
            font-size: 13px;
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
            min-width: 140px;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 15px;
            text-align: center;
            background: #f9f9f9;
        }
        .stat-card .label {
            font-size: 12px;
            color: #666;
            margin-bottom: 8px;
        }
        .stat-card .value {
            font-size: 24px;
            font-weight: bold;
        }
        .stat-card.approved .value { color: #4CAF50; }
        .stat-card.rejected .value { color: #F44336; }
        .stat-card.pending .value { color: #FF9800; }
        .stat-card.total .value { color: #2196F3; }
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
        .status-approved {
            background: #C8E6C9;
            color: #2E7D32;
            padding: 4px 8px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 11px;
        }
        .status-rejected {
            background: #FFCDD2;
            color: #C62828;
            padding: 4px 8px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 11px;
        }
        .status-pending {
            background: #FFF9C4;
            color: #F57F17;
            padding: 4px 8px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 11px;
        }
        .footer {
            margin-top: 40px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
            font-size: 11px;
            color: #999;
            text-align: right;
        }
        .jenis-label {
            background: #f0f0f0;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 11px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $schoolName }}</h2>
        <h3>Laporan Permintaan Izin</h3>
        <div class="period">
            Periode: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}
        </div>
    </div>

    <div class="stats-container">
        <div class="stat-card approved">
            <div class="label">Disetujui</div>
            <div class="value">{{ $stats['approved'] }}</div>
        </div>
        <div class="stat-card rejected">
            <div class="label">Ditolak</div>
            <div class="value">{{ $stats['rejected'] }}</div>
        </div>
        <div class="stat-card pending">
            <div class="label">Menunggu</div>
            <div class="value">{{ $stats['pending'] }}</div>
        </div>
        <div class="stat-card total">
            <div class="label">Total</div>
            <div class="value">{{ $stats['total'] }}</div>
        </div>
    </div>

    @if($stats['total'] > 0)
        <table>
            <thead>
                <tr>
                    <th style="width: 8%">No.</th>
                    <th style="width: 15%">Pemohon</th>
                    <th style="width: 12%">Jenis</th>
                    <th style="width: 12%">Tanggal Mulai</th>
                    <th style="width: 12%">Tanggal Selesai</th>
                    <th style="width: 15%">Status</th>
                    <th style="width: 26%">Disetujui/Ditolak Oleh</th>
                </tr>
            </thead>
            <tbody>
                @foreach($leaveRequests as $key => $request)
                    <tr>
                        <td>{{ $key + 1 }}</td>
                        <td>{{ $request->user->name ?? '-' }}</td>
                        <td>
                            <span class="jenis-label">
                                @switch($request->jenis_izin)
                                    @case('izin') Izin @break
                                    @case('sakit') Sakit @break
                                    @case('cuti') Cuti @break
                                    @default {{ $request->jenis_izin }}
                                @endswitch
                            </span>
                        </td>
                        <td>{{ \Carbon\Carbon::parse($request->tanggal_mulai)->format('d/m/Y') }}</td>
                        <td>{{ \Carbon\Carbon::parse($request->tanggal_selesai)->format('d/m/Y') }}</td>
                        <td>
                            @if($request->status === 'approved')
                                <span class="status-approved">✓ Disetujui</span>
                            @elseif($request->status === 'rejected')
                                <span class="status-rejected">✗ Ditolak</span>
                            @else
                                <span class="status-pending">⏳ Menunggu</span>
                            @endif
                        </td>
                        <td>{{ $request->approver?->name ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p style="text-align: center; color: #999; padding: 20px;">Tidak ada data permintaan izin untuk periode ini</p>
    @endif

    <div class="footer">
        Generated: {{ now()->format('d/m/Y H:i:s') }} | Total Records: {{ $stats['total'] }}
    </div>
</body>
</html>
