<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Players List</title>
    <style>
        @page {
            margin: 1cm;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            line-height: 1.4;
            color: #000;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 18px;
            font-weight: bold;
            margin: 0 0 5px 0;
        }
        .header p {
            font-size: 12px;
            margin: 2px 0;
        }
        .summary {
            margin-bottom: 15px;
            padding: 10px;
            background-color: #f3f4f6;
            border-radius: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            border: 0.5px solid #ddd;
            padding: 6px;
            text-align: left;
        }
        th {
            background-color: #f3f4f6;
            font-weight: bold;
        }
        .status-active {
            color: #059669;
        }
        .status-injured {
            color: #d97706;
        }
        .status-suspended {
            color: #dc2626;
        }
        .status-inactive {
            color: #6b7280;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 9px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>YOUNG SILVER SPORTS CLUB</h1>
        <p>Players List</p>
        <p>Generated on: {{ now()->format('Y-m-d H:i:s') }}</p>
    </div>

    <div class="summary">
        <strong>Total Players: {{ $players->count() }}</strong> | 
        Active: {{ $players->where('status', 'active')->count() }} | 
        Injured: {{ $players->where('status', 'injured')->count() }} | 
        Suspended: {{ $players->where('status', 'suspended')->count() }} | 
        Inactive: {{ $players->where('status', 'inactive')->count() }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Player ID</th>
                <th>Full Name</th>
                <th>NIC</th>
                <th>Phone</th>
                <th>Position</th>
                <th>Jersey #</th>
                <th>Contract Amount</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($players as $player)
            <tr>
                <td>{{ $player->player_id }}</td>
                <td>{{ $player->first_name }} {{ $player->last_name }}</td>
                <td>{{ $player->nic ?? 'N/A' }}</td>
                <td>{{ $player->phone ?? 'N/A' }}</td>
                <td>{{ $player->position ?? 'N/A' }}</td>
                <td>{{ $player->jersey_number ?? 'N/A' }}</td>
                <td>{{ number_format($player->contract_amount ?? 0, 2) }}</td>
                <td class="status-{{ $player->status ?? 'inactive' }}">
                    {{ ucfirst($player->status ?? 'N/A') }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align: center;">No players found</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        © {{ date('Y') }} Young Silver Sports Club - All Rights Reserved
    </div>
</body>
</html>

