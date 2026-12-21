<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAccount extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('users.view') && $this->user()->can($this->route('user') ? 'users.update' : 'users.create');
    }

    public function rules(): array
    {
        $account = $this->route('user');

        return [
            'name' => 'required|string|max:100',
            'username' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9._-]+$/', Rule::unique('users')->ignore($account?->id)],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($account?->id)],
            'phone' => 'nullable|string|max:25',
            'password' => $account ? 'prohibited' : 'required|string|min:12|max:72|confirmed',
            'roles' => [$this->user()->can('users.assign-role') ? 'required' : 'prohibited', 'array', 'min:1'],
            'roles.*' => 'integer|distinct|exists:roles,id',
            'active' => [$this->user()->can('users.deactivate') ? 'sometimes' : 'prohibited', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'unique' => ':attribute sudah digunakan.', 'email' => 'Masukkan email yang valid.', 'username.regex' => 'Gunakan huruf, angka, titik, tanda hubung atau garis bawah.', 'password.confirmed' => 'Konfirmasi kata sandi berbeda.', 'password.min' => 'Gunakan setidaknya 12 karakter.', 'roles.required' => 'Pilih minimal satu role.'];
    }
}
