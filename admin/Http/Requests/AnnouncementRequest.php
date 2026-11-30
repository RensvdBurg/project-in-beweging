<?php

namespace Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validatie van een mededeling (aanmaken en bewerken).
 */
class AnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:80'],
            'message' => ['required', 'string', 'max:300'],
            'is_active' => ['nullable', 'boolean'],
            'ends_at' => ['nullable', 'date', 'after:now'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.max' => 'De titel mag maximaal 80 tekens bevatten.',
            'message.required' => 'Schrijf een bericht.',
            'message.max' => 'Het bericht mag maximaal 300 tekens bevatten.',
            'ends_at.date' => 'Kies een geldige einddatum.',
            'ends_at.after' => 'De einddatum moet in de toekomst liggen.',
        ];
    }
}
