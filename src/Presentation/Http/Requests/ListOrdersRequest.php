<?php

declare(strict_types=1);

namespace Orderflow\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ListOrdersRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'string', 'in:placed,confirmed,paid,shipped,completed,cancelled'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }
}
