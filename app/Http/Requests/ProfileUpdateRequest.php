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
            'name' => ['required', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'avatar_preset' => ['nullable', 'integer', Rule::in(array_keys(User::AVATAR_PRESETS))],
            'remove_avatar' => ['nullable', 'boolean'],
            'theme' => ['required', 'string', Rule::in(array_keys(User::THEMES))],
        ];
    }
}
