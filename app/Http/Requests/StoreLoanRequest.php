<?php

namespace App\Http\Requests;

use App\Models\Loan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'book_id' => ['required', 'exists:books,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            // El lector solo pide: el estado se anota cuando el personal entrega el libro
            ...($this->user()->isCliente() ? [] : [
                'condition' => ['required', Rule::in(Loan::CONDITIONS)],
                'condition_notes' => ['nullable', 'string', 'max:500'],
            ]),
        ];
    }
}
