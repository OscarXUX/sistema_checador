<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Nota 17: campos de la ficha del empleado que son opcionales por defecto y que el administrador
 * puede volver obligatorios desde Catálogos → Campos de la ficha.
 */
class EmployeeFields
{
    public const SETTING_KEY = 'employee.required_fields';

    /** campo => [nombre en pantalla, permiso que se necesita para capturarlo] */
    public const OPTIONAL = [
        'rfc' => ['RFC', 'empleados.datos_personales'],
        'curp' => ['CURP', 'empleados.datos_personales'],
        'nss' => ['NSS', 'empleados.datos_personales'],
        'blood_type' => ['Tipo de sangre', 'empleados.datos_salud'],
    ];

    /**
     * @return list<string>
     */
    public static function required(): array
    {
        $lstCampos = Setting::read(self::SETTING_KEY, []);

        return array_values(array_intersect(array_keys(self::OPTIONAL), is_array($lstCampos) ? $lstCampos : []));
    }

    /**
     * @param  list<string>  $lstCampos
     */
    public static function setRequired(array $lstCampos): void
    {
        Setting::write(self::SETTING_KEY, array_values(array_intersect(array_keys(self::OPTIONAL), $lstCampos)));
    }
}
