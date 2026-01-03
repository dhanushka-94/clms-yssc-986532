<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Members List</title>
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
        .status-inactive {
            color: #dc2626;
        }
        .status-suspended {
            color: #d97706;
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
        <p>Members List</p>
        <p>Generated on: {{ now()->format('Y-m-d H:i:s') }}</p>
    </div>

    <div class="summary">
        <strong>Total Members: {{ $members->count() }}</strong> | 
        Active: {{ $members->where('status', 'active')->count() }} | 
        Inactive: {{ $members->where('status', 'inactive')->count() }} | 
        Suspended: {{ $members->where('status', 'suspended')->count() }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Membership #</th>
                <th>Full Name</th>
                <th>NIC</th>
                <th>Phone</th>
                <th>Membership Type</th>
                <th>Designation</th>
                <th>Joined Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($members as $member)
            <tr>
                <td>{{ $member->membership_number }}</td>
                <td>{{ $member->first_name }} {{ $member->last_name }}</td>
                <td>{{ $member->nic ?? 'N/A' }}</td>
                <td>{{ $member->phone ?? 'N/A' }}</td>
                <td>{{ ucfirst($member->membership_type ?? 'N/A') }}</td>
                <td>{{ $member->designation ?? 'N/A' }}</td>
                <td>{{ $member->joined_date ? $member->joined_date->format('Y-m-d') : 'N/A' }}</td>
                <td class="status-{{ $member->status ?? 'inactive' }}">
                    {{ ucfirst($member->status ?? 'N/A') }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align: center;">No members found</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        © {{ date('Y') }} Young Silver Sports Club - All Rights Reserved
    </div>
</body>
</html>

