<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class EmployeeFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Al editar sin permiso de datos personales, RFC, CURP y NSS no se validan ni se guardan
        if ($this->isMethod('put') && ! $this->user()?->can('empleados.datos_personales')) {
            $this->request->remove('rfc');
            $this->request->remove('curp');
            $this->request->remove('nss');
            $this->json()->remove('rfc');
            $this->json()->remove('curp');
            $this->json()->remove('nss');
        }

        // El tipo de sangre (dato de salud) solo se recibe con su permiso, al crear y al editar
        if (! $this->user()?->can('empleados.datos_salud')) {
            $this->request->remove('blood_type');
            $this->json()->remove('blood_type');
        } elseif ($this->has('blood_type')) {
            $this->merge(['blood_type' => $this->filled('blood_type') ? strtoupper(trim((string) $this->input('blood_type'))) : null]);
        }

        $this->merge([
            'hikvision_employee_no' => trim((string) $this->input('hikvision_employee_no')),
            'rfc' => $this->filled('rfc') ? strtoupper(trim((string) $this->input('rfc'))) : null,
            'curp' => $this->filled('curp') ? strtoupper(trim((string) $this->input('curp'))) : null,
            'nss' => $this->filled('nss') ? str_replace([' ', '-'], '', trim((string) $this->input('nss'))) : null,
            'is_active' => $this->boolean('is_active', $this->defaultActiveValue()),
        ]);

        // P1: si no llega, el empleado se valida contra su turno
        if ($this->has('validate_shift')) {
            $this->merge(['validate_shift' => $this->boolean('validate_shift')]);
        }
    }

    abstract protected function defaultActiveValue(): bool;

    protected function ignoreEmployeeId(): mixed
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $uniqueRule = Rule::unique('employees', 'hikvision_employee_no');
        $ignoreId = $this->ignoreEmployeeId();
        if ($ignoreId !== null) {
            $uniqueRule->ignore($ignoreId);
        }

        $dataReglas = [
            'hikvision_employee_no' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9_-]+$/', $uniqueRule],
            'full_name' => ['required', 'string', 'max:150'],
            'rfc' => ['nullable', 'string', 'min:12', 'max:13', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/'],
            'curp' => ['nullable', 'string', 'size:18', 'regex:/^[A-Z]{4}\d{6}[HM][A-Z]{5}[A-Z0-9]\d$/'],
            'nss' => ['nullable', 'string', 'size:11', 'regex:/^\d{11}$/'],
            'blood_type' => ['nullable', 'string', Rule::in(\App\Models\Employee::BLOOD_TYPES)],
            // Nota 15: solo valores activos del catálogo (o el que ya tenía el empleado, aunque se haya desactivado)
            'department' => ['required', 'string', 'max:100', $this->catalogRule(\App\Models\Department::class, 'department', 'departamento')],
            'position' => ['required', 'string', 'max:100', $this->catalogRule(\App\Models\Position::class, 'position', 'puesto')],
            'work_shift_id' => ['required', 'integer', 'exists:work_shifts,id'],
            'is_active' => ['boolean'],
            'validate_shift' => ['sometimes', 'boolean'],
        ];

        // Nota 17: campos opcionales que el administrador volvió obligatorios (solo si quien captura puede verlos)
        foreach (\App\Support\EmployeeFields::required() as $campo) {
            $permiso = \App\Support\EmployeeFields::OPTIONAL[$campo][1];
            if ($this->user()?->can($permiso) && isset($dataReglas[$campo])) {
                $dataReglas[$campo][0] = 'required';
            }
        }

        return $dataReglas;
    }

    /**
     * El valor debe existir activo en el catálogo, salvo que sea el que el empleado ya tenía.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $clase
     */
    private function catalogRule(string $clase, string $columna, string $nombre): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($clase, $columna, $nombre): void {
            $empleado = $this->route('employee');
            if ($empleado instanceof \App\Models\Employee && $empleado->{$columna} === $value) {
                return;
            }
            if (! $clase::active()->where('name', $value)->exists()) {
                $fail("Elige un {$nombre} del catálogo.");
            }
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hikvision_employee_no.required' => 'El número de empleado Hikvision es obligatorio.',
            'hikvision_employee_no.unique' => 'Ya existe un empleado con ese número en el reloj.',
            'hikvision_employee_no.regex' => 'El número de empleado solo debe contener letras, números, guiones o guion bajo.',
            'full_name.required' => 'El nombre completo del empleado es obligatorio.',
            'department.required' => 'El departamento es obligatorio.',
            'position.required' => 'El puesto es obligatorio.',
            'work_shift_id.required' => 'Debe seleccionar un turno fiscal.',
            'rfc.min' => 'El RFC debe tener al menos 12 caracteres.',
            'blood_type.in' => 'Elige un tipo de sangre de la lista.',
            'rfc.required' => 'El RFC es obligatorio.',
            'curp.required' => 'La CURP es obligatoria.',
            'nss.required' => 'El NSS es obligatorio.',
            'blood_type.required' => 'El tipo de sangre es obligatorio.',
            'rfc.max' => 'El RFC no puede exceder 13 caracteres.',
            'rfc.regex' => 'El RFC no cumple con la estructura válida del SAT (12 o 13 caracteres).',
            'curp.size' => 'La CURP debe tener exactamente 18 caracteres.',
            'curp.regex' => 'La CURP debe tener 18 caracteres con formato oficial RENAPO.',
            'nss.size' => 'El NSS debe tener exactamente 11 dígitos.',
            'nss.regex' => 'El NSS debe contener exactamente 11 dígitos numéricos.',
        ];
    }
}

