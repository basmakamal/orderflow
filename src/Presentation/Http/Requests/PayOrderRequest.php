<?php

declare(strict_types=1);

namespace Orderflow\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PayOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'payment_reference' => ['required', 'string', 'max:255'],
        ];
    }
}
