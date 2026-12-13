<?php

namespace App\Http\Requests\Organizacion;

use App\Http\Requests\Usuario\StoreUsuarioRequest;
use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Rules\PasswordCabeEnBcrypt;
use App\Services\OrganizacionService;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreOrganizacionRequest extends FormRequest
{
    /** Tamaño máximo del logo, en kilobytes (RNF-10). */
    public const LOGO_MAX_KB = 2048;

    /** Tipos de imagen aceptados. SVG queda fuera a propósito: puede llevar scripts. */
    public const LOGO_TIPOS = ['png', 'jpg', 'jpeg', 'webp'];

    /** Formato del slug: minúsculas, números y guiones, sin guiones al principio, al final ni repetidos. */
    private const FORMATO_SLUG = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public function authorize(): bool
    {
        return $this->user()->can('create', Organizacion::class);
    }

    /**
     * El slug va en minúsculas y sin espacios en los extremos; una casilla sin
     * marcar no viaja y se toma como falso.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::lower(trim((string) $this->input('slug'))),
            'activa' => $this->boolean('activa'),
        ]);

        $this->separarPar();
    }

    /**
     * El formulario envía el par plan–modalidad en un solo campo, `plan_tarifa`
     * («{id_plan}-{id_modalidad}»), para que solo se pueda elegir una tarifa que
     * existe. Acá se parte en `id_plan` e `id_modalidad`, que son las columnas y
     * lo que validan las reglas: ni las reglas, ni las columnas, ni la llave
     * foránea compuesta cambian. La API sigue enviando los dos campos sueltos. Si
     * viene `plan_tarifa`, manda sobre ellos; si viene mal formado, deja los dos
     * vacíos para que falte el plan y no se cuele un valor viejo.
     */
    protected function separarPar(): void
    {
        if (! $this->has('plan_tarifa')) {
            return;
        }

        $encaja = preg_match('/^(\d+)-(\d+)$/', (string) $this->input('plan_tarifa'), $partes) === 1;

        $this->merge([
            'id_plan' => $encaja ? (int) $partes[1] : null,
            'id_modalidad' => $encaja ? (int) $partes[2] : null,
        ]);
    }

    /**
     * RN-31: si el usuario del administrador llega vacío (sin JavaScript no lo escribe nadie), se deriva del slug, y
     * se valida ese. Se agrega solo a los datos que se validan, no a la petición: así, al volver el formulario con
     * errores, el campo sigue vacío y el nombre propuesto sigue al slug que se corrija.
     *
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        $datos = parent::validationData();

        if ($this->usuarioPorDerivar()) {
            $datos['admin_username'] = OrganizacionService::usuarioDelAdministrador((string) $this->input('slug'));
        }

        return $datos;
    }

    /**
     * La excepción a lo anterior: si el nombre derivado es el que falla (ya lo usa alguien), se devuelve escrito en
     * el campo, para que se vea cuál chocó y se pueda cambiar.
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($this->usuarioPorDerivar() && $validator->errors()->has('admin_username')) {
            // Sobre la petición original, que es de donde salen los valores que vuelven; el Form Request es una copia.
            request()->merge(['admin_username' => OrganizacionService::usuarioDelAdministrador((string) $this->input('slug'))]);
        }

        parent::failedValidation($validator);
    }

    /** Vacío y con un slug del que se pueda derivar: con un slug mal escrito ya falla el slug, y alcanza. */
    private function usuarioPorDerivar(): bool
    {
        return blank($this->input('admin_username'))
            && preg_match(self::FORMATO_SLUG, (string) $this->input('slug')) === 1;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nombre_organizacion' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:80', 'regex:'.self::FORMATO_SLUG, $this->slugDisponible(...)],
            'correo_contacto' => ['nullable', 'string', 'email', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'logo' => ['nullable', 'file', 'mimes:'.implode(',', self::LOGO_TIPOS), 'max:'.self::LOGO_MAX_KB],
            'id_plan' => ['required', 'integer', Rule::exists('planes', 'id_plan')->whereNull('deleted_at')],
            'id_modalidad' => [
                // Si falta el plan, el error es uno solo («elegí una tarifa»), no dos.
                'required_with:id_plan',
                'integer',
                Rule::exists('catalogo_modalidades_cobro', 'id_modalidad')->whereNull('deleted_at'),
                $this->tarifaExistente(...),
            ],
            'activa' => ['boolean'],
            'fecha_vencimiento' => ['nullable', 'date'],
        ] + $this->reglasDelAdministrador();
    }

    /**
     * RN-29: la organización nace con su primer Administrador de organización. Estos campos se piden solo al
     * crear; `UpdateOrganizacionRequest` los descarta. El rol no se pide: siempre es ese. La organización del
     * usuario no se pide nunca: la fija el servicio desde la organización recién creada.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function reglasDelAdministrador(): array
    {
        return [
            'admin_name' => ['required', 'string', 'max:150'],
            'admin_username' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')],
            'admin_password' => ['required', 'string', 'min:8', new PasswordCabeEnBcrypt, 'confirmed'],
        ];
    }

    /**
     * El UNIQUE de la base cuenta también las organizaciones en la papelera, y
     * es una protección: el slug es la URL pública. Si una organización borrada
     * liberara el suyo, otra podría tomarlo y los enlaces viejos llevarían a una
     * organización distinta. El mensaje distingue los dos casos y dice por qué.
     */
    private function slugDisponible(string $atributo, mixed $valor, Closure $fallar): void
    {
        $existente = Organizacion::withTrashed()->where('slug', $valor)->first();

        if ($existente === null) {
            return;
        }

        $fallar($existente->trashed()
            ? 'Ese slug es de una organización que está en la papelera y no se libera: es la URL pública y los enlaces que ya circulan llevarían a otra organización. Elegí otro, o restaurá la organización.'
            : 'Ese slug ya lo usa otra organización.');
    }

    /**
     * RF-M0-04 / RN-09: no se puede cobrar un plan en una modalidad que no
     * ofrece. La pareja tiene que existir como tarifa activa; la base lo exige
     * con la llave foránea compuesta, y acá se da el mensaje que dice qué hacer.
     */
    protected function tarifaExistente(string $atributo, mixed $valor, Closure $fallar): void
    {
        $plan = Plan::find($this->input('id_plan'));

        if ($plan === null) {
            return; // El error es del plan, que ya tiene el suyo.
        }

        if (PlanTarifa::where('id_plan', $plan->getKey())->where('id_modalidad', $valor)->exists()) {
            return;
        }

        $enPapelera = PlanTarifa::onlyTrashed()->where('id_plan', $plan->getKey())->where('id_modalidad', $valor)->exists();

        $fallar($enPapelera
            ? "La tarifa de esa modalidad en el plan «{$plan->nombre_plan}» está en la papelera; restauralá antes de asignarla."
            : "El plan «{$plan->nombre_plan}» no tiene una tarifa en esa modalidad; agregala primero en las tarifas del plan.");
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'El slug solo puede llevar minúsculas, números y guiones, sin guiones al principio, al final ni repetidos.',
            'logo.mimes' => 'El logo debe ser una imagen PNG, JPG o WebP.',
            'logo.max' => 'El logo no puede pesar más de 2 MB.',
            'id_plan.required' => 'Elegí el plan y su modalidad de cobro.',
            'id_modalidad.required_with' => 'Elegí el plan y su modalidad de cobro.',
            'admin_username.unique' => StoreUsuarioRequest::MENSAJE_USERNAME_REPETIDO,
            'admin_username.regex' => StoreUsuarioRequest::MENSAJE_USERNAME_FORMATO,
            'logo.uploaded' => 'No se pudo subir el logo; probá con una imagen más liviana.',
        ];
    }
}
