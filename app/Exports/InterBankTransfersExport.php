<?php

namespace App\Exports;

use App\Models\InterBankTransfer;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InterBankTransfersExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $filters;

    public function __construct($filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = InterBankTransfer::with(['fromAccount', 'toAccount']);

        // Apply account filter
        if (!empty($this->filters['account_id'])) {
            $accountId = $this->filters['account_id'];
            $query->where(function($q) use ($accountId) {
                $q->where('from_account_id', $accountId)
                  ->orWhere('to_account_id', $accountId);
            });
        }

        // Apply date range filter
        if (!empty($this->filters['date_from'])) {
            $query->where('transfer_date', '>=', $this->filters['date_from']);
        }

        if (!empty($this->filters['date_to'])) {
            $query->where('transfer_date', '<=', $this->filters['date_to']);
        }

        // Apply status filter
        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        return $query->orderBy('transfer_date', 'desc')->get();
    }

    public function headings(): array
    {
        return [
            'Transfer Number',
            'Transfer Date',
            'From Account',
            'To Account',
            'Amount',
            'Currency',
            'Description',
            'Reference Number',
            'Status',
            'Created At'
        ];
    }

    public function map($transfer): array
    {
        return [
            $transfer->transfer_number,
            $transfer->transfer_date->format('Y-m-d'),
            $transfer->fromAccount->bank_name . ' - ' . $transfer->fromAccount->account_number,
            $transfer->toAccount->bank_name . ' - ' . $transfer->toAccount->account_number,
            number_format($transfer->amount, 2),
            $transfer->fromAccount->currency,
            $transfer->description,
            $transfer->reference_number ?? 'N/A',
            ucfirst($transfer->status),
            $transfer->created_at->format('Y-m-d H:i:s')
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}

