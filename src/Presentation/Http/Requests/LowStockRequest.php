<?php

declare(strict_types=1);

namespace Orderflow\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class LowStockRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'threshold' => ['sometimes', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
