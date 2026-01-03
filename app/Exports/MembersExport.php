<?php

namespace App\Exports;

use App\Models\Member;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MembersExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $filters;

    public function __construct($filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = Member::query();

        // Apply search filter
        if (!empty($this->filters['search'])) {
            $search = $this->filters['search'];
            $query->where(function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('membership_number', 'like', "%{$search}%")
                  ->orWhere('nic', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Apply status filter
        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        return $query->orderBy('membership_number', 'asc')->get();
    }

    public function headings(): array
    {
        return [
            'Membership Number',
            'First Name',
            'Last Name',
            'Full Name',
            'NIC',
            'Phone',
            'WhatsApp Number',
            'Address',
            'Date of Birth',
            'Joined Date',
            'Membership Type',
            'Designation',
            'Membership Fee',
            'Status',
            'Created At'
        ];
    }

    public function map($member): array
    {
        return [
            $member->membership_number,
            $member->first_name,
            $member->last_name,
            $member->first_name . ' ' . $member->last_name,
            $member->nic ?? 'N/A',
            $member->phone ?? 'N/A',
            $member->whatsapp_number ?? 'N/A',
            $member->address ?? 'N/A',
            $member->date_of_birth ? $member->date_of_birth->format('Y-m-d') : 'N/A',
            $member->joined_date ? $member->joined_date->format('Y-m-d') : 'N/A',
            ucfirst($member->membership_type ?? 'N/A'),
            $member->designation ?? 'N/A',
            number_format($member->membership_fee ?? 0, 2),
            ucfirst($member->status ?? 'N/A'),
            $member->created_at->format('Y-m-d H:i:s')
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}

