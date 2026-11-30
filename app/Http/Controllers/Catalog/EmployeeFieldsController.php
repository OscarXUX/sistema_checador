<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\EmployeeFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Nota 17: el administrador elige qué campos opcionales de la ficha del empleado son obligatorios.
 */
class EmployeeFieldsController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function index(): View
    {
        return view('catalogs.employee-fields', [
            'dataCampos' => EmployeeFields::OPTIONAL,
            'lstObligatorios' => EmployeeFields::required(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $dataValidado = $request->validate([
            'required' => ['array'],
            'required.*' => [Rule::in(array_keys(EmployeeFields::OPTIONAL))],
        ]);

        $lstAntes = EmployeeFields::required();
        EmployeeFields::setRequired($dataValidado['required'] ?? []);
        $lstDespues = EmployeeFields::required();

        if ($lstAntes !== $lstDespues) {
            $this->audit->record('catalog.employee_fields.updated', null, 'Cambio en los campos obligatorios de la ficha del empleado', ['obligatorios' => $lstAntes], ['obligatorios' => $lstDespues]);
        }

        return redirect()->route('catalogs.employee-fields')->with('status', 'Campos de la ficha guardados.');
    }
}
