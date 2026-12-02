<?php

namespace App\Http\Requests;

use App\Models\Dataumat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by the role middleware
    }

    protected function prepareForValidation(): void
    {
        // Empty strings from the form become null so optional columns stay clean.
        $this->merge(collect($this->all())->map(fn ($v) => is_string($v) && trim($v) === '' ? null : (is_string($v) ? trim($v) : $v))->all());
    }

    public function rules(): array
    {
        return [
            'vihara_id' => ['required', 'integer', 'exists:viharas,id'],
            'vihara_asal' => ['nullable', 'integer', 'exists:viharas,id'],
            'pandita_id' => ['required', 'integer', 'exists:panditas,id'],
            'nama_umat' => ['required', 'string', 'max:255'],
            'nama_alias' => ['nullable', 'string', 'max:255'],
            'mandarin' => ['nullable', 'string', 'max:100'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'tgl_lahir' => ['required', 'date', 'before_or_equal:today'],
            'alamat' => ['required', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'telp' => ['nullable', 'string', 'max:40'],
            'hp' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'pengajak' => ['required', 'string', 'max:255'],
            'penjamin' => ['required', 'string', 'max:255'],
            'tgl_mohonTao' => ['nullable', 'date', 'before_or_equal:today'],
            'tgl_sd3h' => ['nullable', 'date'],
            'tgl_vtotal' => ['nullable', 'date'],
            'status' => ['required', Rule::in(Dataumat::STATUSES)],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'add_another' => ['sometimes', 'boolean'],
        ];
    }
}
