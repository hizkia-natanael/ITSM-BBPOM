<?php

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:25', $this->nipBelumDipakai(...)],
            'nik' => ['nullable', 'string', 'max:25'],
            'phone_number' => ['nullable', 'string', 'max:25'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];
    }

    /** SSO mencocokkan akun lewat NIP tanpa spasi, jadi NIP milik akun lain tidak boleh dipakai. */
    private function nipBelumDipakai(string $attribute, mixed $value, Closure $fail): void
    {
        $nip = preg_replace('/\s+/', '', (string) $value);

        if (User::whereKeyNot($this->user()->id)->whereRaw("REPLACE(nip, ' ', '') = ?", [$nip])->exists()) {
            $fail('NIP ini sudah dipakai akun lain.');
        }
    }
}
