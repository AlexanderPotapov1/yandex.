<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'url' => [
                'required',
                'string',
                'max:2048',
                'url',
                'regex:#^https?://(www\.)?(yandex\\.ru|maps\\.yandex\\.ru|yandex\\.com)/maps/#i',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'url.regex' => 'Нужна ссылка на карточку организации в Яндекс.Картах.',
        ];
    }
}
