
<?php

namespace YourVendor\LangEditor\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'locale' => ['required','string'],
            'group'  => ['nullable','string'],
            'key'    => ['required','string'],
            'value'  => ['nullable','string'],
        ];
    }
}
