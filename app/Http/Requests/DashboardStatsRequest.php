<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DashboardStatsRequest extends FormRequest
{
    public function authorize(): bool
    {
        // L'accès est déjà contrôlé par le middleware auth.simple sur la route.
        return true;
    }

    public function rules(): array
    {
        return [
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'prev_from_date' => ['nullable', 'date'],
            'prev_to_date' => ['nullable', 'date'],
            'department_id' => ['nullable', 'integer', 'exists:locations,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', 'string', 'in:en_stock,affecte,en_reparation'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }
                if ($this->filled('from_date') && $this->filled('to_date')
                    && $this->input('to_date') < $this->input('from_date')) {
                    $validator->errors()->add('to_date', 'La date de fin doit être postérieure ou égale à la date de début.');
                }
            },
        ];
    }
}
