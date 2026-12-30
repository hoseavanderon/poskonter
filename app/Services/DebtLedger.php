<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\DebtPayment;
use App\Models\DigitalTransaction;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DebtLedger
{
    public function remaining(object $debt): int
    {
        if (! empty($debt->paid_at)) {
            return 0;
        }

        return max(0, (int) $debt->subtotal - (int) ($debt->paid_amount ?? 0));
    }

    public function customerDebts(int $customerId, int $outletId): Collection
    {
        return $this->openDebts($outletId, $customerId)
            ->sortByDesc('created_at')
            ->values();
    }

    public function customerPayments(int $customerId, int $outletId, int $limit = 12): Collection
    {
        return DebtPayment::query()
            ->where('customer_id', $customerId)
            ->where('outlet_id', $outletId)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'amount', 'paid_at', 'debt_type', 'debt_id']);
    }

    public function receive(Customer $customer, int $outletId, int $amount, ?int $userId = null): array
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Isi nominal pembayaran lebih dari 0.',
            ]);
        }

        return DB::transaction(function () use ($customer, $outletId, $amount, $userId) {
            $debts = $this->lockedOpenDebts($customer->id, $outletId);
            $totalRemaining = $debts->sum(fn ($debt) => $this->remaining($debt));

            if ($totalRemaining <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Pelanggan ini tidak punya sisa utang.',
                ]);
            }

            if ($amount > $totalRemaining) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal melebihi sisa utang Rp ' . number_format($totalRemaining, 0, ',', '.') . '.',
                ]);
            }

            $left = $amount;
            $allocations = [];

            foreach ($debts as $debt) {
                if ($left <= 0) {
                    break;
                }

                $pay = min($left, $this->remaining($debt));
                if ($pay <= 0) {
                    continue;
                }

                $this->applyPayment($debt, $pay, $outletId, $customer->id, $userId);
                $allocations[] = [
                    'type' => $debt->type,
                    'id' => $debt->id,
                    'nomor_nota' => $debt->nomor_nota,
                    'amount' => $pay,
                    'remaining' => $this->remaining($debt),
                ];
                $left -= $pay;
            }

            return [
                'paid' => $amount,
                'remaining' => $totalRemaining - $amount,
                'allocations' => $allocations,
            ];
        });
    }

    public function settle(string $type, int $id, int $outletId, ?int $userId = null): array
    {
        return DB::transaction(function () use ($type, $id, $outletId, $userId) {
            $debt = $this->findOpenDebt($type, $id, $outletId, true);
            if (! $debt) {
                throw ValidationException::withMessages([
                    'debt' => 'Utang tidak ditemukan atau sudah lunas.',
                ]);
            }

            $remaining = $this->remaining($debt);
            $this->applyPayment($debt, $remaining, $outletId, (int) $debt->customer_id, $userId);

            return [
                'paid' => $remaining,
                'customer_id' => (int) $debt->customer_id,
            ];
        });
    }

    public function utangList(int $outletId, Carbon $from, Carbon $to): Collection
    {
        $rows = $this->debtRows($outletId)
            ->filter(function ($row) use ($from, $to) {
                $created = Carbon::parse($row->created_at);
                return $created->betweenIncluded($from, $to) && $this->remaining($row) > 0;
            })
            ->map(fn ($row) => [
                'name' => $row->customer_name,
                'subtotal' => $this->remaining($row),
            ]);

        return $rows
            ->groupBy('name')
            ->map(fn ($items, $name) => [
                'name' => $name,
                'subtotal' => $items->sum('subtotal'),
            ])
            ->values();
    }

    public function pembayaranList(int $outletId, Carbon $from, Carbon $to, bool $groupByName = false): Collection
    {
        $payments = DebtPayment::query()
            ->join('customers', 'customers.id', '=', 'debt_payments.customer_id')
            ->where('debt_payments.outlet_id', $outletId)
            ->whereBetween('debt_payments.paid_at', [$from, $to])
            ->get([
                'customers.name',
                'debt_payments.amount',
                'debt_payments.paid_at',
                'debt_payments.debt_type',
                'debt_payments.debt_id',
            ]);

        $createdAt = $this->debtCreatedAtMap($payments);

        $modern = $payments
            ->filter(function ($payment) use ($createdAt) {
                $key = $payment->debt_type . '-' . $payment->debt_id;
                $created = $createdAt[$key] ?? null;
                if (! $created) {
                    return true;
                }

                return Carbon::parse($created)->toDateString() !== Carbon::parse($payment->paid_at)->toDateString();
            })
            ->map(fn ($payment) => [
                'name' => $payment->name,
                'subtotal' => (int) $payment->amount,
                'paid_at' => $payment->paid_at,
            ]);

        $legacy = $this->legacySettlements($outletId, $from, $to);

        $rows = $modern->merge($legacy)->values();

        if (! $groupByName) {
            return $rows;
        }

        return $rows
            ->groupBy('name')
            ->map(fn ($items, $name) => [
                'name' => $name,
                'subtotal' => $items->sum('subtotal'),
            ])
            ->values();
    }

    public function outstandingTotal(array $outletIds): float
    {
        if ($outletIds === []) {
            return 0;
        }

        return (float) $this->debtRowsForOutlets($outletIds)
            ->sum(fn ($row) => $this->remaining($row));
    }

    private function applyPayment(object $debt, int $amount, int $outletId, int $customerId, ?int $userId): void
    {
        $paidAmount = (int) ($debt->paid_amount ?? 0) + $amount;
        $remaining = max(0, (int) $debt->subtotal - $paidAmount);
        $payload = [
            'paid_amount' => $paidAmount,
        ];

        if ($remaining === 0) {
            $payload['paid_at'] = now();
            if ($debt->type === 'physical') {
                $payload['is_lunas'] = 1;
            }
        }

        if ($debt->type === 'physical') {
            Transaction::query()->whereKey($debt->id)->update($payload);
        } else {
            DigitalTransaction::query()->whereKey($debt->id)->update($payload);
        }

        DebtPayment::query()->create([
            'outlet_id' => $outletId,
            'customer_id' => $customerId,
            'user_id' => $userId,
            'debt_type' => $debt->type,
            'debt_id' => $debt->id,
            'amount' => $amount,
            'paid_at' => now(),
        ]);

        $debt->paid_amount = $paidAmount;
        if ($remaining === 0) {
            $debt->paid_at = now();
        }
    }

    private function openDebts(int $outletId, ?int $customerId = null): Collection
    {
        return $this->debtRows($outletId, $customerId)
            ->filter(fn ($row) => $this->remaining($row) > 0)
            ->values();
    }

    private function lockedOpenDebts(int $customerId, int $outletId): Collection
    {
        $physical = Transaction::query()
            ->where('outlet_id', $outletId)
            ->where('customer_id', $customerId)
            ->whereNull('paid_at')
            ->orderBy('created_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $digital = DigitalTransaction::query()
            ->where('outlet_id', $outletId)
            ->where('customer_id', $customerId)
            ->whereNull('paid_at')
            ->orderBy('created_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        return $physical
            ->map(function (Transaction $row) {
                $row->type = 'physical';
                return $row;
            })
            ->merge($digital->map(function (DigitalTransaction $row) {
                $row->type = 'digital';
                return $row;
            }))
            ->filter(fn ($row) => $this->remaining($row) > 0)
            ->sortBy([
                ['created_at', 'asc'],
                ['id', 'asc'],
            ])
            ->values();
    }

    private function findOpenDebt(string $type, int $id, int $outletId, bool $lock = false): ?object
    {
        $query = $type === 'physical'
            ? Transaction::query()
            : ($type === 'digital' ? DigitalTransaction::query() : null);

        if (! $query) {
            throw ValidationException::withMessages([
                'type' => 'Tipe transaksi tidak valid.',
            ]);
        }

        $query->whereKey($id)->where('outlet_id', $outletId)->whereNull('paid_at');
        if ($lock) {
            $query->lockForUpdate();
        }

        $debt = $query->first();
        if (! $debt) {
            return null;
        }

        $debt->type = $type;

        return $this->remaining($debt) > 0 ? $debt : null;
    }

    private function debtRows(int $outletId, ?int $customerId = null): Collection
    {
        return $this->debtRowsForOutlets([$outletId], $customerId);
    }

    private function debtRowsForOutlets(array $outletIds, ?int $customerId = null): Collection
    {
        $physical = DB::table('transactions')
            ->join('customers', 'customers.id', '=', 'transactions.customer_id')
            ->whereIn('transactions.outlet_id', $outletIds)
            ->whereNotNull('transactions.customer_id')
            ->whereNull('transactions.deleted_at')
            ->when($customerId, fn ($query) => $query->where('transactions.customer_id', $customerId))
            ->get([
                'transactions.id',
                'transactions.customer_id',
                'transactions.nomor_nota',
                'transactions.subtotal',
                'transactions.paid_amount',
                'transactions.paid_at',
                'transactions.created_at',
                'customers.name as customer_name',
            ])
            ->map(function ($row) {
                $row->type = 'physical';
                return $row;
            });

        $digital = DB::table('digital_transactions')
            ->leftJoin('customers', 'customers.id', '=', 'digital_transactions.customer_id')
            ->whereIn('digital_transactions.outlet_id', $outletIds)
            ->whereNotNull('digital_transactions.customer_id')
            ->whereNull('digital_transactions.deleted_at')
            ->when($customerId, fn ($query) => $query->where('digital_transactions.customer_id', $customerId))
            ->get([
                'digital_transactions.id',
                'digital_transactions.customer_id',
                'digital_transactions.nomor_nota',
                'digital_transactions.subtotal',
                'digital_transactions.paid_amount',
                'digital_transactions.paid_at',
                'digital_transactions.created_at',
                'customers.name as customer_name',
            ])
            ->map(function ($row) {
                $row->type = 'digital';
                return $row;
            });

        return $physical->merge($digital)->values();
    }

    private function debtCreatedAtMap(Collection $payments): array
    {
        $physicalIds = $payments->where('debt_type', 'physical')->pluck('debt_id')->unique()->all();
        $digitalIds = $payments->where('debt_type', 'digital')->pluck('debt_id')->unique()->all();
        $map = [];

        if ($physicalIds !== []) {
            foreach (DB::table('transactions')->whereIn('id', $physicalIds)->get(['id', 'created_at']) as $row) {
                $map['physical-' . $row->id] = $row->created_at;
            }
        }

        if ($digitalIds !== []) {
            foreach (DB::table('digital_transactions')->whereIn('id', $digitalIds)->get(['id', 'created_at']) as $row) {
                $map['digital-' . $row->id] = $row->created_at;
            }
        }

        return $map;
    }

    private function legacySettlements(int $outletId, Carbon $from, Carbon $to): Collection
    {
        $paidKeys = DebtPayment::query()
            ->where('outlet_id', $outletId)
            ->get(['debt_type', 'debt_id'])
            ->map(fn ($row) => $row->debt_type . '-' . $row->debt_id)
            ->unique()
            ->all();

        $physical = DB::table('transactions')
            ->join('customers', 'customers.id', '=', 'transactions.customer_id')
            ->where('transactions.outlet_id', $outletId)
            ->whereNotNull('transactions.paid_at')
            ->whereBetween('transactions.paid_at', [$from, $to])
            ->whereNull('transactions.deleted_at')
            ->whereRaw('DATE(transactions.created_at) <> DATE(transactions.paid_at)')
            ->get(['transactions.id', 'customers.name', 'transactions.subtotal', 'transactions.paid_at'])
            ->reject(fn ($row) => in_array('physical-' . $row->id, $paidKeys, true))
            ->map(fn ($row) => [
                'name' => $row->name,
                'subtotal' => (int) $row->subtotal,
                'paid_at' => $row->paid_at,
            ]);

        $digital = DB::table('digital_transactions')
            ->join('customers', 'customers.id', '=', 'digital_transactions.customer_id')
            ->where('digital_transactions.outlet_id', $outletId)
            ->whereNotNull('digital_transactions.paid_at')
            ->whereBetween('digital_transactions.paid_at', [$from, $to])
            ->whereNull('digital_transactions.deleted_at')
            ->whereRaw('DATE(digital_transactions.created_at) <> DATE(digital_transactions.paid_at)')
            ->get(['digital_transactions.id', 'customers.name', 'digital_transactions.subtotal', 'digital_transactions.paid_at'])
            ->reject(fn ($row) => in_array('digital-' . $row->id, $paidKeys, true))
            ->map(fn ($row) => [
                'name' => $row->name,
                'subtotal' => (int) $row->subtotal,
                'paid_at' => $row->paid_at,
            ]);

        return $physical->merge($digital)->values();
    }
}
