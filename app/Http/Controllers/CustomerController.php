<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DigitalTransaction;
use App\Models\Outlet;
use App\Models\Transaction;
use App\Services\DebtLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function __construct(private DebtLedger $debts)
    {
    }

    public function index()
    {
        $outlet = Outlet::find(Auth::user()->outlet_id);

        $customers = Customer::with(['attributes' => function ($q) {
            $q->select('id', 'customer_id', 'attribute_value', 'attribute_notes');
        }])
            ->where('outlet_id', $outlet->id)
            ->get();

        $transactionsDebt = Transaction::whereNull('paid_at')
            ->whereNotNull('customer_id')
            ->where('outlet_id', $outlet->id)
            ->with(['details.product:id,name'])
            ->get(['id', 'customer_id', 'nomor_nota', 'subtotal', 'paid_amount', 'paid_at', 'created_at'])
            ->map(function ($t) {
                $t->type = 'physical';
                $t->remaining = $this->debts->remaining($t);
                return $t;
            })
            ->filter(fn ($t) => $t->remaining > 0)
            ->values();

        $digitalDebt = DigitalTransaction::whereNull('paid_at')
            ->whereNotNull('customer_id')
            ->where('outlet_id', $outlet->id)
            ->with(['product:id,name', 'brand:id,name'])
            ->get(['id', 'customer_id', 'nomor_nota', 'subtotal', 'paid_amount', 'paid_at', 'created_at', 'digital_product_id', 'digital_brand_id'])
            ->map(function ($d) {
                $d->type = 'digital';
                $d->remaining = $this->debts->remaining($d);
                return $d;
            })
            ->filter(fn ($d) => $d->remaining > 0)
            ->values();

        $customers->map(function ($customer) use ($transactionsDebt, $digitalDebt, $outlet) {
            $customer->debts = collect()
                ->merge($transactionsDebt->where('customer_id', $customer->id))
                ->merge($digitalDebt->where('customer_id', $customer->id))
                ->sortByDesc('created_at')
                ->values();
            $customer->payments = $this->debts->customerPayments($customer->id, $outlet->id);
            $customer->remaining_total = $customer->debts->sum('remaining');
            return $customer;
        });

        if (request()->wantsJson()) {
            return response()->json([
                'outlet' => $outlet,
                'customers' => $customers,
            ]);
        }

        return view('customers.index', compact('outlet', 'customers'));
    }

    public function payDebt(Request $request, $id)
    {
        try {
            $result = $this->debts->settle(
                (string) $request->type,
                (int) $id,
                (int) Auth::user()->outlet_id,
                Auth::id()
            );
        } catch (ValidationException $e) {
            return response()->json([
                'error' => collect($e->errors())->flatten()->first() ?: 'Gagal melunasi utang.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'customer' => $this->customerPayload((int) $result['customer_id']),
        ]);
    }

    public function receivePayment(Request $request, Customer $customer)
    {
        $outletId = (int) Auth::user()->outlet_id;
        if ((int) $customer->outlet_id !== $outletId) {
            return response()->json(['error' => 'Pelanggan tidak ditemukan.'], 404);
        }

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $result = $this->debts->receive($customer, $outletId, (int) $data['amount'], Auth::id());
        } catch (ValidationException $e) {
            return response()->json([
                'error' => collect($e->errors())->flatten()->first() ?: 'Gagal mencatat pembayaran.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'result' => $result,
            'customer' => $this->customerPayload($customer->id),
        ]);
    }

    private function customerPayload(int $customerId): array
    {
        $outletId = (int) Auth::user()->outlet_id;
        $customer = Customer::with(['attributes' => function ($q) {
            $q->select('id', 'customer_id', 'attribute_value', 'attribute_notes');
        }])->where('outlet_id', $outletId)->findOrFail($customerId);

        $transactionsDebt = Transaction::whereNull('paid_at')
            ->where('customer_id', $customerId)
            ->where('outlet_id', $outletId)
            ->with(['details.product:id,name'])
            ->get(['id', 'customer_id', 'nomor_nota', 'subtotal', 'paid_amount', 'paid_at', 'created_at'])
            ->map(function ($t) {
                $t->type = 'physical';
                $t->remaining = $this->debts->remaining($t);
                return $t;
            })
            ->filter(fn ($t) => $t->remaining > 0);

        $digitalDebt = DigitalTransaction::whereNull('paid_at')
            ->where('customer_id', $customerId)
            ->where('outlet_id', $outletId)
            ->with(['product:id,name', 'brand:id,name'])
            ->get(['id', 'customer_id', 'nomor_nota', 'subtotal', 'paid_amount', 'paid_at', 'created_at', 'digital_product_id', 'digital_brand_id'])
            ->map(function ($d) {
                $d->type = 'digital';
                $d->remaining = $this->debts->remaining($d);
                return $d;
            })
            ->filter(fn ($d) => $d->remaining > 0);

        $debts = collect()
            ->merge($transactionsDebt)
            ->merge($digitalDebt)
            ->sortByDesc('created_at')
            ->values();

        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'attributes' => $customer->attributes,
            'debts' => $debts,
            'payments' => $this->debts->customerPayments($customerId, $outletId),
            'remaining_total' => $debts->sum('remaining'),
        ];
    }
}
