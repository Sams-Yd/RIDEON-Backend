<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseApiRequest extends FormRequest
{
    // Setiap Form Request wajib menentukan hak akses
    abstract public function authorize(): bool;

    // Setiap Form Request wajib menentukan aturan validasi
    abstract public function rules(): array;

    // Standar pesan validasi dalam bahasa Indonesia
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'required_if' => ':attribute wajib diisi pada kondisi tersebut.',
            'string' => ':attribute harus berupa teks.',
            'email' => ':attribute harus menggunakan format email yang valid.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'numeric' => ':attribute harus berupa angka.',
            'decimal' => ':attribute harus menggunakan format desimal yang sesuai.',
            'boolean' => ':attribute harus bernilai benar atau salah.',
            'array' => ':attribute harus berupa array.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'date_format' => ':attribute harus menggunakan format :format.',
            'min' => ':attribute tidak boleh kurang dari :min.',
            'max' => ':attribute tidak boleh melebihi :max.',
            'between' => ':attribute harus berada di antara :min dan :max.',
            'unique' => ':attribute sudah digunakan.',
            'exists' => ':attribute tidak ditemukan.',
            'confirmed' => 'Konfirmasi :attribute tidak sesuai.',
            'in' => 'Pilihan :attribute tidak valid.',
            'regex' => 'Format :attribute tidak valid.',
            'after_or_equal' => ':attribute harus sama dengan atau setelah :date.',
            'before_or_equal' => ':attribute harus sama dengan atau sebelum :date.',
        ];
    }
}
