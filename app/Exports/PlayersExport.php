<?php

namespace App\Exports;

use App\Models\Player;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PlayersExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $filters;

    public function __construct($filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = Player::query();

        // Apply search filter
        if (!empty($this->filters['search'])) {
            $search = $this->filters['search'];
            $query->where(function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('player_id', 'like', "%{$search}%")
                  ->orWhere('nic', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Apply status filter
        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        return $query->orderBy('player_id', 'asc')->get();
    }

    public function headings(): array
    {
        return [
            'Player ID',
            'First Name',
            'Last Name',
            'Full Name',
            'NIC',
            'FFSL Number',
            'Phone',
            'WhatsApp Number',
            'Address',
            'Position',
            'Jersey Number',
            'Date of Birth',
            'Joined Date',
            'Contract Amount',
            'Contract Start Date',
            'Contract End Date',
            'Status',
            'Achievements',
            'Created At'
        ];
    }

    public function map($player): array
    {
        return [
            $player->player_id,
            $player->first_name,
            $player->last_name,
            $player->first_name . ' ' . $player->last_name,
            $player->nic ?? 'N/A',
            $player->ffsl_number ?? 'N/A',
            $player->phone ?? 'N/A',
            $player->whatsapp_number ?? 'N/A',
            $player->address ?? 'N/A',
            $player->position ?? 'N/A',
            $player->jersey_number ?? 'N/A',
            $player->date_of_birth ? $player->date_of_birth->format('Y-m-d') : 'N/A',
            $player->joined_date ? $player->joined_date->format('Y-m-d') : 'N/A',
            number_format($player->contract_amount ?? 0, 2),
            $player->contract_start_date ? $player->contract_start_date->format('Y-m-d') : 'N/A',
            $player->contract_end_date ? $player->contract_end_date->format('Y-m-d') : 'N/A',
            ucfirst($player->status ?? 'N/A'),
            $player->achievements ?? 'N/A',
            $player->created_at->format('Y-m-d H:i:s')
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}

