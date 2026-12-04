<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'fingerprint_id' => ['required', 'string'],
            'timestamp' => ['required', 'date_format:Y-m-d H:i:s'],
        ];
    }
}
