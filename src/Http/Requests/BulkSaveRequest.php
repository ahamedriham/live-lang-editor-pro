
<?php

namespace YourVendor\LangEditor\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkSaveRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'locale' => ['required','string'],
            'items'  => ['required','array'],
            'items.*.group' => ['nullable','string'],
            'items.*.key'   => ['required','string'],
            'items.*.value' => ['nullable','string'],
        ];
    }
}
