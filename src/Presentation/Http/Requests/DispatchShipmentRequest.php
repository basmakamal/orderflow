<?php

declare(strict_types=1);

namespace Orderflow\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class DispatchShipmentRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'tracking_number' => ['required', 'string', 'max:64'],
        ];
    }
}
