<?php

namespace App\Http\Controllers\Api\Customer;

use App\Models\BottleTracking;
use App\Models\CustomerBottleOpening;
use App\Models\CustomerLedger;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;

class CustomerBillingApiController extends BaseCustomerApiController
{
    /**
     * GET /api/v1/customer/invoices
     */
    public function invoices(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $invoices = Invoice::withoutGlobalScope('dairy_scope')
            ->where('customer_id', $customer->id)
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $invoices->map(fn ($inv) => [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'period_start' => $inv->period_start?->format('Y-m-d'),
                'period_end' => $inv->period_end?->format('Y-m-d'),
                'invoice_date' => $inv->invoice_date?->format('Y-m-d'),
                'due_date' => $inv->due_date?->format('Y-m-d'),
                'subtotal' => (float) $inv->subtotal,
                'tax_amount' => (float) $inv->tax_amount,
                'discount_amount' => (float) $inv->discount_amount,
                'previous_due' => (float) $inv->previous_due,
                'total_amount' => (float) $inv->total_amount,
                'paid_amount' => (float) $inv->paid_amount,
                'balance_due' => (float) $inv->balance_due,
                'status' => $inv->status,
                'billing_type' => $inv->billing_type,
            ])->values()->all(),
        ]);
    }

    /**
     * GET /api/v1/customer/invoices/{id}
     */
    public function invoiceShow(Request $request, int $id)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $inv = Invoice::withoutGlobalScope('dairy_scope')
            ->with('items.product')
            ->where('customer_id', $customer->id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'period_start' => $inv->period_start?->format('Y-m-d'),
                'period_end' => $inv->period_end?->format('Y-m-d'),
                'invoice_date' => $inv->invoice_date?->format('Y-m-d'),
                'due_date' => $inv->due_date?->format('Y-m-d'),
                'subtotal' => (float) $inv->subtotal,
                'tax_amount' => (float) $inv->tax_amount,
                'discount_amount' => (float) $inv->discount_amount,
                'previous_due' => (float) $inv->previous_due,
                'total_amount' => (float) $inv->total_amount,
                'paid_amount' => (float) $inv->paid_amount,
                'balance_due' => (float) $inv->balance_due,
                'status' => $inv->status,
                'notes' => $inv->notes,
                'items' => $inv->items->map(fn ($item) => [
                    'id' => $item->id,
                    'description' => $item->description,
                    'product_name' => $item->product?->name,
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'total_price' => (float) $item->total_price,
                ])->values()->all(),
            ],
        ]);
    }

    /**
     * GET /api/v1/customer/payments
     */
    public function payments(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $payments = Payment::withoutGlobalScope('dairy_scope')
            ->with('invoice')
            ->where('customer_id', $customer->id)
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $payments->map(fn ($p) => [
                'id' => $p->id,
                'payment_number' => $p->payment_number,
                'invoice_number' => $p->invoice?->invoice_number,
                'amount' => (float) $p->amount,
                'payment_mode' => $p->payment_mode,
                'transaction_reference' => $p->transaction_reference,
                'payment_date' => $p->payment_date?->format('Y-m-d'),
                'notes' => $p->notes,
            ])->values()->all(),
        ]);
    }

    /**
     * GET /api/v1/customer/passbook
     */
    public function passbook(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');

        $query = CustomerLedger::where('customer_id', $customer->id);
        if ($fromDate) {
            $query->whereDate('transaction_date', '>=', $fromDate);
        }
        if ($toDate) {
            $query->whereDate('transaction_date', '<=', $toDate);
        }

        $entries = $query->orderByDesc('transaction_date')->orderByDesc('id')->get();

        return response()->json([
            'success' => true,
            'current_balance' => (float) ($customer->current_balance ?? 0),
            'data' => $entries->map(fn ($e) => [
                'id' => $e->id,
                'transaction_date' => $e->transaction_date?->format('Y-m-d') ?? (string) $e->transaction_date,
                'type' => $e->type,
                'amount' => (float) $e->amount,
                'balance' => (float) $e->balance,
                'reference_type' => $e->reference_type,
                'description' => $e->description,
            ])->values()->all(),
        ]);
    }

    /**
     * GET /api/v1/customer/bottles
     */
    public function bottles(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $tracking = BottleTracking::where('customer_id', $customer->id)->first();
        $openings = CustomerBottleOpening::with('product')
            ->where('customer_id', $customer->id)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'issued_count' => (int) ($tracking->issued_count ?? 0),
                'returned_count' => (int) ($tracking->returned_count ?? 0),
                'broken_count' => (int) ($tracking->broken_count ?? 0),
                'balance_bottles' => (int) ($tracking->balance_bottles ?? 0),
                'deposit_rate_per_bottle' => (float) ($tracking->deposit_rate_per_bottle ?? 0),
                'total_deposit_amount' => (float) ($tracking->total_deposit_amount ?? 0),
                'openings' => $openings->map(fn ($o) => [
                    'product_id' => $o->product_id,
                    'product_name' => $o->product?->name ?? 'Bottle',
                    'opening_count' => (int) $o->opening_count,
                ])->values()->all(),
            ],
        ]);
    }
}
