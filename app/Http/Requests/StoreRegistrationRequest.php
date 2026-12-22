<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRegistrationRequest extends FormRequest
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
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', "regex:/^[\p{L}\p{M}\s.'-]+$/u"],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => [
                'required',
                'min:8',
                'regex:/[A-Z]/',  // At least one uppercase
                'regex:/[0-9]/',  // At least one number
            ],
            // 'confirmed' attaches its mismatch error to the base 'password'
            // field, not 'password_confirmation' - users then suspect a
            // typo in the wrong field (issue #55). 'same:password' on the
            // confirmation field itself attaches the error where the user
            // is actually looking.
            'password_confirmation' => ['required', 'same:password'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     */
    public function messages(): array
    {
        return [
            'password.regex' => 'Das Passwort muss mindestens einen Großbuchstaben und eine Zahl enthalten.',
            'password.min' => 'Das Passwort muss mindestens 8 Zeichen lang sein.',
            'name.required' => 'Der Name ist erforderlich.',
            'name.regex' => 'Der Name darf nur Buchstaben, Leerzeichen, Punkte, Apostrophe und Bindestriche enthalten.',
            'email.required' => 'Die Email-Adresse ist erforderlich.',
            'email.unique' => 'Diese Email-Adresse ist bereits registriert.',
        ];
    }
}
