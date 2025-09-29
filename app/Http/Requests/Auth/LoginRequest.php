<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Se o seu form usa "senha" ao invés de "password",
     * mapeamos aqui para o backend esperar sempre "password".
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('senha') && ! $this->has('password')) {
            $this->merge([
                'password' => $this->input('senha'),
            ]);
        }

        // Normaliza remember
        $this->merge([
            'remember' => (bool) $this->boolean('remember'),
        ]);
    }

    public function rules(): array
    {
        return [
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'email'    => 'E-mail',
            'password' => 'Senha',
        ];
    }

    public function messages(): array
    {
        return [
            'email.required'    => 'Informe seu e-mail.',
            'email.email'       => 'E-mail inválido.',
            'password.required' => 'Informe sua senha.',
        ];
    }
}
