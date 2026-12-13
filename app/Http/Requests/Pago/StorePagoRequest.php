<?php

namespace App\Http\Requests\Pago;

use App\Models\Pago;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * La inscripción sale de la URL. La ruta del comprobante no se recibe: la asigna el servicio.
 */
class StorePagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Pago::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'monto' => ['bail', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
            'fecha_pago' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'id_metodo_pago' => ['required', 'integer', Rule::exists('catalogo_metodos_pago', 'id_metodo_pago')->whereNull('deleted_at')],
            'referencia' => ['nullable', 'string', 'max:80'],
            // RF-M3-18. `mimes` mira el contenido, no la extensión del nombre (RNF-10).
            'comprobante' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ];
    }

    /**
     * Un archivo que supera `upload_max_filesize` llega vacío y con su código de error: se dice que es grande, no
     * que «no se pudo subir».
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        if ($this->file('comprobante')?->getError() !== UPLOAD_ERR_INI_SIZE) {
            return [];
        }

        return ['comprobante.uploaded' => 'El comprobante es muy grande: este servidor admite hasta '.ini_get('upload_max_filesize').'.'];
    }
}
