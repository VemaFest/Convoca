<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mensajes de validación
    |--------------------------------------------------------------------------
    |
    | Mensajes por omisión de las reglas. Un Form Request solo declara en
    | messages() los que tengan redacción propia (los que dicen qué hacer).
    |
    */

    'accepted' => 'Debés aceptar :attribute.',
    'accepted_if' => 'Debés aceptar :attribute cuando :other es :value.',
    'active_url' => ':Attribute debe ser una URL válida.',
    'after' => ':Attribute debe ser una fecha posterior a :date.',
    'after_or_equal' => ':Attribute debe ser una fecha posterior o igual a :date.',
    'alpha' => ':Attribute solo puede contener letras.',
    'alpha_dash' => ':Attribute solo puede contener letras, números, guiones y guiones bajos.',
    'alpha_num' => ':Attribute solo puede contener letras y números.',
    'any_of' => ':Attribute no es válido.',
    'array' => ':Attribute debe ser una lista.',
    'array_keys' => ':Attribute solo puede contener las claves: :values.',
    'ascii' => ':Attribute solo puede contener caracteres alfanuméricos y símbolos de un byte.',
    'base64' => ':Attribute debe ser una cadena Base64 válida.',
    'before' => ':Attribute debe ser una fecha anterior a :date.',
    'before_or_equal' => ':Attribute debe ser una fecha anterior o igual a :date.',
    'between' => [
        'array' => ':Attribute debe tener entre :min y :max elementos.',
        'file' => ':Attribute debe pesar entre :min y :max kilobytes.',
        'numeric' => ':Attribute debe estar entre :min y :max.',
        'string' => ':Attribute debe tener entre :min y :max caracteres.',
    ],
    'boolean' => ':Attribute debe ser verdadero o falso.',
    'can' => ':Attribute contiene un valor no autorizado.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'contains' => ':Attribute no tiene un valor obligatorio.',
    'current_password' => 'La contraseña es incorrecta.',
    'date' => ':Attribute debe ser una fecha válida.',
    'date_equals' => ':Attribute debe ser una fecha igual a :date.',
    'date_format' => ':Attribute debe tener el formato :format.',
    'decimal' => ':Attribute debe tener :decimal decimales.',
    'declined' => 'Debés rechazar :attribute.',
    'declined_if' => 'Debés rechazar :attribute cuando :other es :value.',
    'different' => ':Attribute y :other deben ser distintos.',
    'digits' => ':Attribute debe tener :digits dígitos.',
    'digits_between' => ':Attribute debe tener entre :min y :max dígitos.',
    'dimensions' => ':Attribute tiene dimensiones de imagen no válidas.',
    'distinct' => ':Attribute tiene un valor repetido.',
    'doesnt_contain' => ':Attribute no puede contener ninguno de estos valores: :values.',
    'doesnt_end_with' => ':Attribute no puede terminar con ninguno de estos valores: :values.',
    'doesnt_start_with' => ':Attribute no puede empezar con ninguno de estos valores: :values.',
    'email' => ':Attribute debe ser un correo electrónico válido.',
    'encoding' => ':Attribute debe estar codificado en :encoding.',
    'ends_with' => ':Attribute debe terminar con uno de estos valores: :values.',
    'enum' => 'El valor elegido para :attribute no es válido.',
    'exists' => 'El valor elegido para :attribute no es válido.',
    'extensions' => ':Attribute debe tener una de estas extensiones: :values.',
    'file' => ':Attribute debe ser un archivo.',
    'filled' => ':Attribute debe tener un valor.',
    'gt' => [
        'array' => ':Attribute debe tener más de :value elementos.',
        'file' => ':Attribute debe pesar más de :value kilobytes.',
        'numeric' => ':Attribute debe ser mayor que :value.',
        'string' => ':Attribute debe tener más de :value caracteres.',
    ],
    'gte' => [
        'array' => ':Attribute debe tener :value elementos o más.',
        'file' => ':Attribute debe pesar :value kilobytes o más.',
        'numeric' => ':Attribute debe ser mayor o igual que :value.',
        'string' => ':Attribute debe tener :value caracteres o más.',
    ],
    'hex_color' => ':Attribute debe ser un color hexadecimal válido.',
    'image' => ':Attribute debe ser una imagen.',
    'in' => 'El valor elegido para :attribute no es válido.',
    'in_array' => ':Attribute debe existir en :other.',
    'in_array_keys' => ':Attribute debe contener al menos una de estas claves: :values.',
    'integer' => ':Attribute debe ser un número entero.',
    'ip' => ':Attribute debe ser una dirección IP válida.',
    'ipv4' => ':Attribute debe ser una dirección IPv4 válida.',
    'ipv6' => ':Attribute debe ser una dirección IPv6 válida.',
    'json' => ':Attribute debe ser una cadena JSON válida.',
    'list' => ':Attribute debe ser una lista.',
    'lowercase' => ':Attribute debe estar en minúsculas.',
    'lt' => [
        'array' => ':Attribute debe tener menos de :value elementos.',
        'file' => ':Attribute debe pesar menos de :value kilobytes.',
        'numeric' => ':Attribute debe ser menor que :value.',
        'string' => ':Attribute debe tener menos de :value caracteres.',
    ],
    'lte' => [
        'array' => ':Attribute no puede tener más de :value elementos.',
        'file' => ':Attribute debe pesar :value kilobytes o menos.',
        'numeric' => ':Attribute debe ser menor o igual que :value.',
        'string' => ':Attribute debe tener :value caracteres o menos.',
    ],
    'mac_address' => ':Attribute debe ser una dirección MAC válida.',
    'max' => [
        'array' => ':Attribute no puede tener más de :max elementos.',
        'file' => ':Attribute no puede pesar más de :max kilobytes.',
        'numeric' => ':Attribute no puede ser mayor que :max.',
        'string' => ':Attribute no puede pasar de :max caracteres.',
    ],
    'max_digits' => ':Attribute no puede tener más de :max dígitos.',
    'mimes' => ':Attribute debe ser un archivo de tipo: :values.',
    'mimetypes' => ':Attribute debe ser un archivo de tipo: :values.',
    'min' => [
        'array' => ':Attribute debe tener al menos :min elementos.',
        'file' => ':Attribute debe pesar al menos :min kilobytes.',
        'numeric' => ':Attribute debe ser al menos :min.',
        'string' => ':Attribute debe tener al menos :min caracteres.',
    ],
    'min_digits' => ':Attribute debe tener al menos :min dígitos.',
    'missing' => ':Attribute no debe estar presente.',
    'missing_if' => ':Attribute no debe estar presente cuando :other es :value.',
    'missing_unless' => ':Attribute no debe estar presente a menos que :other sea :value.',
    'missing_with' => ':Attribute no debe estar presente cuando :values está presente.',
    'missing_with_all' => ':Attribute no debe estar presente cuando :values están presentes.',
    'multiple_of' => ':Attribute debe ser múltiplo de :value.',
    'not_in' => 'El valor elegido para :attribute no es válido.',
    'not_regex' => 'El formato de :attribute no es válido.',
    'numeric' => ':Attribute debe ser un número.',
    'password' => [
        'letters' => ':Attribute debe contener al menos una letra.',
        'mixed' => ':Attribute debe contener al menos una mayúscula y una minúscula.',
        'numbers' => ':Attribute debe contener al menos un número.',
        'symbols' => ':Attribute debe contener al menos un símbolo.',
        'uncompromised' => ':Attribute apareció en una filtración de datos. Elegí otra.',
    ],
    'present' => ':Attribute debe estar presente.',
    'present_if' => ':Attribute debe estar presente cuando :other es :value.',
    'present_unless' => ':Attribute debe estar presente a menos que :other sea :value.',
    'present_with' => ':Attribute debe estar presente cuando :values está presente.',
    'present_with_all' => ':Attribute debe estar presente cuando :values están presentes.',
    'prohibited' => ':Attribute está prohibido.',
    'prohibited_if' => ':Attribute está prohibido cuando :other es :value.',
    'prohibited_if_accepted' => ':Attribute está prohibido cuando :other está aceptado.',
    'prohibited_if_declined' => ':Attribute está prohibido cuando :other está rechazado.',
    'prohibited_unless' => ':Attribute está prohibido a menos que :other esté en :values.',
    'prohibits' => ':Attribute impide que :other esté presente.',
    'regex' => 'El formato de :attribute no es válido.',
    'required' => ':Attribute es obligatorio.',
    'required_array_keys' => ':Attribute debe contener entradas para: :values.',
    'required_if' => ':Attribute es obligatorio cuando :other es :value.',
    'required_if_accepted' => ':Attribute es obligatorio cuando :other está aceptado.',
    'required_if_declined' => ':Attribute es obligatorio cuando :other está rechazado.',
    'required_unless' => ':Attribute es obligatorio a menos que :other esté en :values.',
    'required_with' => ':Attribute es obligatorio cuando :values está presente.',
    'required_with_all' => ':Attribute es obligatorio cuando :values están presentes.',
    'required_without' => ':Attribute es obligatorio cuando :values no está presente.',
    'required_without_all' => ':Attribute es obligatorio cuando ninguno de :values está presente.',
    'same' => ':Attribute y :other deben coincidir.',
    'size' => [
        'array' => ':Attribute debe contener :size elementos.',
        'file' => ':Attribute debe pesar :size kilobytes.',
        'numeric' => ':Attribute debe ser :size.',
        'string' => ':Attribute debe tener :size caracteres.',
    ],
    'starts_with' => ':Attribute debe empezar con uno de estos valores: :values.',
    'string' => ':Attribute debe ser texto.',
    'timezone' => ':Attribute debe ser una zona horaria válida.',
    'unique' => 'Ya existe un registro con ese valor de :attribute.',
    'uploaded' => 'No se pudo subir :attribute.',
    'uppercase' => ':Attribute debe estar en mayúsculas.',
    'url' => ':Attribute debe ser una URL válida.',
    'ulid' => ':Attribute debe ser un ULID válido.',
    'uuid' => ':Attribute debe ser un UUID válido.',

    /*
    |--------------------------------------------------------------------------
    | Mensajes propios por campo
    |--------------------------------------------------------------------------
    */

    'custom' => [],

    /*
    |--------------------------------------------------------------------------
    | Nombres de los campos
    |--------------------------------------------------------------------------
    |
    | Cómo se nombra cada campo dentro de un mensaje. Cada entidad agrega los
    | suyos acá. Los que no estén se muestran con su nombre técnico.
    |
    */

    'attributes' => [
        'q' => 'la búsqueda',
        'name' => 'el nombre',
        'username' => 'el nombre de usuario',
        'password' => 'la contraseña',
        'current_password' => 'la contraseña actual',
        'nombre_tipo_evento' => 'el nombre del tipo de evento',
        'desde' => 'la fecha inicial',
        'hasta' => 'la fecha final',
        'admin_name' => 'el nombre del administrador',
        'admin_username' => 'el nombre de usuario del administrador',
        'admin_password' => 'la contraseña del administrador',
        'roles' => 'los roles',
        'rol' => 'el rol',
        'page' => 'la página',
        'per_page' => 'la cantidad por página',
        'nombre_plan' => 'el nombre del plan',
        'max_eventos' => 'el máximo de eventos',
        'max_participantes' => 'el máximo de participantes',
        'incluye_gafetes' => 'la opción de gafetes',
        'incluye_informes' => 'la opción de informes',
        'nombre_organizacion' => 'el nombre de la organización',
        'slug' => 'el slug',
        'correo_contacto' => 'el correo de contacto',
        'telefono' => 'el teléfono',
        'logo' => 'el logo',
        'id_plan' => 'el plan',
        'id_modalidad' => 'la modalidad de cobro',
        'activa' => 'el estado',
        'fecha_vencimiento' => 'la fecha de vencimiento',
    ],

];
