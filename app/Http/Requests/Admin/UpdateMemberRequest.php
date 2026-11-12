<?php

namespace App\Http\Requests\Admin;

use App\Models\Member;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'admin';
    }

    public function rules(): array
    {
        /** @var Member|null $member */
        $member = $this->route('member');
        $nisRules = ['sometimes', 'required', 'string', Rule::unique('members', 'nis')->ignore($member?->nis, 'nis')];

        if ($this->input('nis') !== $member?->nis) {
            $nisRules[] = 'regex:/\A[0-9]{1,5}\z/';
        }

        return [
            'nis' => $nisRules,
            'full_name' => ['sometimes', 'required', 'string', 'max:100'],
            'class_name' => ['sometimes', 'nullable', 'string', 'max:30'],
            'graduation_year' => ['sometimes', 'nullable', 'string', 'max:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'nis.required' => 'NIS wajib diisi.',
            'nis.unique' => 'NIS tersebut sudah terdaftar.',
            'nis.regex' => 'NIS baru harus terdiri dari 1 sampai 5 digit angka.',
            'full_name.required' => 'Nama siswa wajib diisi.',
        ];
    }
}
