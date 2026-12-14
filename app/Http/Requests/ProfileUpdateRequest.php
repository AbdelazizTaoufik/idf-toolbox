<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Keeps validation errors from clobbering unrelated forms when the
     * profile-edit modal is submitted from an arbitrary page in the app.
     */
    protected $errorBag = 'profileUpdate';

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', "regex:/^[\p{L}\p{M}\s.'-]+$/u"],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'avatar_preset' => ['nullable', 'integer', Rule::in(array_keys(User::AVATAR_PRESETS))],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Der Name darf nur Buchstaben, Leerzeichen, Punkte, Apostrophe und Bindestriche enthalten.',
        ];
    }
}
