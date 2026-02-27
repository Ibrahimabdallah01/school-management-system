<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;

class RecordPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermissionTo('record-payments');
    }

    public function rules(): array
    {
        return [
            'fee_invoice_id'   => ['required', 'integer', 'exists:fee_invoices,id'],
            'amount'           => ['required', 'numeric', 'min:0.01'],
            'payment_method'   => ['required', 'in:cash,bank_transfer,mobile_money,card,cheque'],
            'payment_date'     => ['required', 'date'],
            'transaction_id'   => ['nullable', 'string', 'max:100'],
            'cheque_number'    => ['nullable', 'string', 'max:50'],
            'bank_reference'   => ['nullable', 'string', 'max:100'],
            'notes'            => ['nullable', 'string'],
        ];
    }
}
