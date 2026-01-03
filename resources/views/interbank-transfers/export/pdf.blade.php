<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Interbank Transfers List</title>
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
        .status-completed {
            color: #059669;
        }
        .status-pending {
            color: #d97706;
        }
        .status-failed {
            color: #dc2626;
        }
        .status-cancelled {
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
        <p>Interbank Transfers List</p>
        <p>Generated on: {{ now()->format('Y-m-d H:i:s') }}</p>
    </div>

    <div class="summary">
        <strong>Total Transfers: {{ $transfers->count() }}</strong> | 
        Completed: {{ $transfers->where('status', 'completed')->count() }} | 
        Pending: {{ $transfers->where('status', 'pending')->count() }} | 
        Failed: {{ $transfers->where('status', 'failed')->count() }} | 
        Cancelled: {{ $transfers->where('status', 'cancelled')->count() }}
        @if($transfers->where('status', 'completed')->count() > 0)
        | Total Amount: LKR {{ number_format($transfers->where('status', 'completed')->sum('amount'), 2) }}
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Transfer #</th>
                <th>Date</th>
                <th>From Account</th>
                <th>To Account</th>
                <th>Amount</th>
                <th>Description</th>
                <th>Reference #</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transfers as $transfer)
            <tr>
                <td>{{ $transfer->transfer_number }}</td>
                <td>{{ $transfer->transfer_date->format('Y-m-d') }}</td>
                <td>{{ $transfer->fromAccount->bank_name }} - {{ $transfer->fromAccount->account_number }}</td>
                <td>{{ $transfer->toAccount->bank_name }} - {{ $transfer->toAccount->account_number }}</td>
                <td>{{ $transfer->fromAccount->currency }} {{ number_format($transfer->amount, 2) }}</td>
                <td>{{ $transfer->description }}</td>
                <td>{{ $transfer->reference_number ?? 'N/A' }}</td>
                <td class="status-{{ $transfer->status }}">
                    {{ ucfirst($transfer->status) }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align: center;">No transfers found</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        © {{ date('Y') }} Young Silver Sports Club - All Rights Reserved
    </div>
</body>
</html>

