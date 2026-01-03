<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\InterBankTransfer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PDF;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InterBankTransferController extends Controller
{
    public function index(Request $request): View
    {
        $query = InterBankTransfer::with(['fromAccount', 'toAccount']);

        $accountId = $request->input('account_id');

        if ($accountId) {
            $query->where(function($q) use ($accountId) {
                $q->where('from_account_id', $accountId)
                  ->orWhere('to_account_id', $accountId);
            });
        }

        // Apply date range filter
        if ($dateFrom = $request->input('date_from')) {
            $query->where('transfer_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->where('transfer_date', '<=', $dateTo);
        }

        // Apply status filter
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Apply search filter
        if ($search = $request->input('search')) {
            $query->where(function($q) use ($search) {
                $q->where('transfer_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhereHas('fromAccount', function($q) use ($search) {
                      $q->where('bank_name', 'like', "%{$search}%")
                        ->orWhere('account_number', 'like', "%{$search}%");
                  })
                  ->orWhereHas('toAccount', function($q) use ($search) {
                      $q->where('bank_name', 'like', "%{$search}%")
                        ->orWhere('account_number', 'like', "%{$search}%");
                  });
            });
        }

        $transfers = $query->latest('transfer_date')->paginate(10)->withQueryString();

        $totalTransferred = InterBankTransfer::where('status', 'completed')
            ->when($accountId, function($q) use ($accountId) {
                $q->where(function($q) use ($accountId) {
                    $q->where('from_account_id', $accountId)
                      ->orWhere('to_account_id', $accountId);
                });
            })
            ->when($dateFrom, function($q) use ($dateFrom) {
                $q->where('transfer_date', '>=', $dateFrom);
            })
            ->when($dateTo, function($q) use ($dateTo) {
                $q->where('transfer_date', '<=', $dateTo);
            })
            ->sum('amount');

        $pendingTransfers = InterBankTransfer::where('status', 'pending')
            ->when($accountId, function($q) use ($accountId) {
                $q->where(function($q) use ($accountId) {
                    $q->where('from_account_id', $accountId)
                      ->orWhere('to_account_id', $accountId);
                });
            })
            ->when($dateFrom, function($q) use ($dateFrom) {
                $q->where('transfer_date', '>=', $dateFrom);
            })
            ->when($dateTo, function($q) use ($dateTo) {
                $q->where('transfer_date', '<=', $dateTo);
            })
            ->count();

        return view('interbank-transfers.index', compact(
            'transfers',
            'totalTransferred',
            'pendingTransfers',
            'accountId'
        ));
    }

    public function create(): View
    {
        $bankAccounts = BankAccount::where('status', 'active')->get();
        $fromAccountId = request('from_account_id');
        return view('interbank-transfers.create', compact('bankAccounts', 'fromAccountId'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'from_account_id' => ['required', 'exists:bank_accounts,id'],
            'to_account_id' => ['required', 'exists:bank_accounts,id', 'different:from_account_id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'description' => ['required', 'string'],
            'transfer_date' => ['required', 'date'],
            'reference_number' => ['nullable', 'string'],
            'status' => ['required', 'in:pending,completed,failed,cancelled'],
            'attachments.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,doc,docx', 'max:2048'],
        ]);

        try {
            DB::beginTransaction();

            // Check if source account has sufficient balance
            $fromAccount = BankAccount::findOrFail($request->from_account_id);
            if ($fromAccount->current_balance < $request->amount) {
                return back()->with('error', 'Insufficient balance in source account.');
            }

            $transfer = InterBankTransfer::create([
                'transfer_number' => 'TRF' . now()->format('Y') . str_pad(InterBankTransfer::count() + 1, 6, '0', STR_PAD_LEFT),
                'from_account_id' => $request->from_account_id,
                'to_account_id' => $request->to_account_id,
                'amount' => $request->amount,
                'description' => $request->description,
                'transfer_date' => $request->transfer_date,
                'reference_number' => $request->reference_number,
                'status' => $request->status,
            ]);

            if ($request->hasFile('attachments')) {
                $transfer->storeAttachments($request->file('attachments'));
            }

            // Update account balances if transfer is completed
            if ($request->status === 'completed') {
                $fromAccount->decrement('current_balance', $request->amount);
                $toAccount = BankAccount::findOrFail($request->to_account_id);
                $toAccount->increment('current_balance', $request->amount);
            }

            DB::commit();

            return redirect()->route('interbank-transfers.show', $transfer)
                ->with('success', 'Transfer created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to create transfer. ' . $e->getMessage());
        }
    }

    public function show(InterBankTransfer $interbankTransfer): View
    {
        $interbankTransfer->load(['fromAccount', 'toAccount']);
        return view('interbank-transfers.show', compact('interbankTransfer'));
    }

    public function edit(InterBankTransfer $interbankTransfer): View
    {
        $bankAccounts = BankAccount::where('status', 'active')->get();
        return view('interbank-transfers.edit', compact('interbankTransfer', 'bankAccounts'));
    }

    public function update(Request $request, InterBankTransfer $interbankTransfer)
    {
        $request->validate([
            'from_account_id' => ['required', 'exists:bank_accounts,id'],
            'to_account_id' => ['required', 'exists:bank_accounts,id', 'different:from_account_id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'description' => ['required', 'string'],
            'transfer_date' => ['required', 'date'],
            'reference_number' => ['nullable', 'string'],
            'status' => ['required', 'in:pending,completed,failed,cancelled'],
            'attachments.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,doc,docx', 'max:2048'],
        ]);

        try {
            DB::beginTransaction();

            // Revert previous balances if transfer was completed
            if ($interbankTransfer->status === 'completed') {
                $interbankTransfer->fromAccount->increment('current_balance', $interbankTransfer->amount);
                $interbankTransfer->toAccount->decrement('current_balance', $interbankTransfer->amount);
            }

            // Check if source account has sufficient balance for new amount
            if ($request->status === 'completed') {
                $fromAccount = BankAccount::findOrFail($request->from_account_id);
                if ($fromAccount->current_balance < $request->amount) {
                    return back()->with('error', 'Insufficient balance in source account.');
                }

                // Update account balances with new amount
                $fromAccount->decrement('current_balance', $request->amount);
                $toAccount = BankAccount::findOrFail($request->to_account_id);
                $toAccount->increment('current_balance', $request->amount);
            }

            $interbankTransfer->update([
                'from_account_id' => $request->from_account_id,
                'to_account_id' => $request->to_account_id,
                'amount' => $request->amount,
                'description' => $request->description,
                'transfer_date' => $request->transfer_date,
                'reference_number' => $request->reference_number,
                'status' => $request->status,
            ]);

            if ($request->hasFile('attachments')) {
                $interbankTransfer->storeAttachments($request->file('attachments'));
            }

            DB::commit();

            return redirect()->route('interbank-transfers.show', $interbankTransfer)
                ->with('success', 'Transfer updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to update transfer. ' . $e->getMessage());
        }
    }

    public function destroy(InterBankTransfer $interbankTransfer)
    {
        try {
            DB::beginTransaction();

            // Revert balances if transfer was completed
            if ($interbankTransfer->status === 'completed') {
                $interbankTransfer->fromAccount->increment('current_balance', $interbankTransfer->amount);
                $interbankTransfer->toAccount->decrement('current_balance', $interbankTransfer->amount);
            }

            $interbankTransfer->delete();

            DB::commit();

            return redirect()->route('interbank-transfers.index')
                ->with('success', 'Transfer deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to delete transfer. ' . $e->getMessage());
        }
    }

    public function exportExcel(Request $request)
    {
        $query = InterBankTransfer::with(['fromAccount', 'toAccount']);

        $accountId = $request->input('account_id');

        if ($accountId) {
            $query->where(function($q) use ($accountId) {
                $q->where('from_account_id', $accountId)
                  ->orWhere('to_account_id', $accountId);
            });
        }

        // Apply date range filter
        if ($dateFrom = $request->input('date_from')) {
            $query->where('transfer_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->where('transfer_date', '<=', $dateTo);
        }

        // Apply status filter
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Apply search filter
        if ($search = $request->input('search')) {
            $query->where(function($q) use ($search) {
                $q->where('transfer_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhereHas('fromAccount', function($q) use ($search) {
                      $q->where('bank_name', 'like', "%{$search}%")
                        ->orWhere('account_number', 'like', "%{$search}%");
                  })
                  ->orWhereHas('toAccount', function($q) use ($search) {
                      $q->where('bank_name', 'like', "%{$search}%")
                        ->orWhere('account_number', 'like', "%{$search}%");
                  });
            });
        }

        $transfers = $query->orderBy('transfer_date', 'desc')->get();

        $filename = 'interbank_transfers_' . now()->format('Y-m-d') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        return new StreamedResponse(function() use ($transfers) {
            $file = fopen('php://output', 'w');
            
            // Add BOM for UTF-8
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Headers
            fputcsv($file, [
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
            ]);
            
            // Data
            foreach ($transfers as $transfer) {
                fputcsv($file, [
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
                ]);
            }
            
            fclose($file);
        }, 200, $headers);
    }

    public function exportPdf(Request $request)
    {
        $query = InterBankTransfer::with(['fromAccount', 'toAccount']);

        $accountId = $request->input('account_id');

        if ($accountId) {
            $query->where(function($q) use ($accountId) {
                $q->where('from_account_id', $accountId)
                  ->orWhere('to_account_id', $accountId);
            });
        }

        // Apply date range filter
        if ($dateFrom = $request->input('date_from')) {
            $query->where('transfer_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->where('transfer_date', '<=', $dateTo);
        }

        // Apply status filter
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Apply search filter
        if ($search = $request->input('search')) {
            $query->where(function($q) use ($search) {
                $q->where('transfer_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhereHas('fromAccount', function($q) use ($search) {
                      $q->where('bank_name', 'like', "%{$search}%")
                        ->orWhere('account_number', 'like', "%{$search}%");
                  })
                  ->orWhereHas('toAccount', function($q) use ($search) {
                      $q->where('bank_name', 'like', "%{$search}%")
                        ->orWhere('account_number', 'like', "%{$search}%");
                  });
            });
        }

        $transfers = $query->orderBy('transfer_date', 'desc')->get();

        $pdf = PDF::loadView('interbank-transfers.export.pdf', compact('transfers', 'accountId'));
        return $pdf->download('interbank_transfers_' . now()->format('Y-m-d') . '.pdf');
    }
} 