<?php

namespace App\Exports;

use App\Models\Staff;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StaffExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $filters;

    public function __construct($filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = Staff::query();

        // Apply search filter
        if (!empty($this->filters['search'])) {
            $search = $this->filters['search'];
            $query->where(function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%")
                  ->orWhere('nic', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Apply status filter
        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        return $query->orderBy('employee_id', 'asc')->get();
    }

    public function headings(): array
    {
        return [
            'Employee ID',
            'First Name',
            'Last Name',
            'Full Name',
            'NIC',
            'Phone',
            'WhatsApp Number',
            'Address',
            'Role',
            'Date of Birth',
            'Joined Date',
            'Salary',
            'Contract Start Date',
            'Contract End Date',
            'Status',
            'Created At'
        ];
    }

    public function map($staff): array
    {
        return [
            $staff->employee_id,
            $staff->first_name,
            $staff->last_name,
            $staff->first_name . ' ' . $staff->last_name,
            $staff->nic ?? 'N/A',
            $staff->phone ?? 'N/A',
            $staff->whatsapp_number ?? 'N/A',
            $staff->address ?? 'N/A',
            $staff->role ?? 'N/A',
            $staff->date_of_birth ? $staff->date_of_birth->format('Y-m-d') : 'N/A',
            $staff->joined_date ? $staff->joined_date->format('Y-m-d') : 'N/A',
            number_format($staff->salary ?? 0, 2),
            $staff->contract_start_date ? $staff->contract_start_date->format('Y-m-d') : 'N/A',
            $staff->contract_end_date ? $staff->contract_end_date->format('Y-m-d') : 'N/A',
            ucfirst($staff->status ?? 'N/A'),
            $staff->created_at->format('Y-m-d H:i:s')
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}

