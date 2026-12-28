<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreClienteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Client-generated so a retried sync-queue entry updates the same
            // record instead of creating a duplicate.
            'uuid' => ['required', 'uuid'],
            'nombre' => ['required', 'string', 'max:255'],
            'cedula' => ['required', 'string', 'max:20'],
            'ciudad' => ['nullable', 'string', 'max:255'],
            'origen' => ['nullable', 'string', 'max:255'],
            'device_id' => ['nullable', 'uuid'],
        ];
    }
}
