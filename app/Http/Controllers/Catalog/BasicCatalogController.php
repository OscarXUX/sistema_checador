<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\ShiftRotationAssignment;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Catálogos de "nombre + descripción" (como CatalogosBasicos del sistema de tickets): departamentos
 * y puestos de los empleados (nota 15). Renombrar actualiza a los empleados que lo usan; un valor
 * en uso no se elimina, se desactiva.
 */
class BasicCatalogController extends Controller
{
    /** catálogo en la URL => [modelo, columna en employees, título, singular] */
    public const CATALOGS = [
        'departamentos' => [Department::class, 'department', 'Departamentos', 'departamento'],
        'puestos' => [Position::class, 'position', 'Puestos', 'puesto'],
    ];

    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function index(string $catalogo): View
    {
        [$clase, $columna, $titulo, $singular] = self::CATALOGS[$catalogo];
        $dataUso = Employee::query()->selectRaw("{$columna} as nombre, count(*) as total")->groupBy($columna)->pluck('total', 'nombre')->all();

        return view('catalogs.basic', [
            'catalogo' => $catalogo,
            'titulo' => $titulo,
            'singular' => $singular,
            'lstRegistros' => $clase::orderBy('name')->get(),
            'dataUso' => $dataUso,
        ]);
    }

    public function store(Request $request, string $catalogo): RedirectResponse
    {
        [$clase, , , $singular] = self::CATALOGS[$catalogo];
        $dataValidado = $this->validated($request, $clase);

        $registro = $clase::create([...$dataValidado, 'is_active' => true]);
        $this->audit->record("catalog.{$catalogo}.created", $registro, ucfirst($singular)." creado: {$registro->name}", [], $registro->only(['name', 'description']));

        return redirect()->route('catalogs.basic', $catalogo)->with('status', ucfirst($singular)." {$registro->name} creado.");
    }

    public function update(Request $request, string $catalogo, int $id): RedirectResponse
    {
        [$clase, $columna, , $singular] = self::CATALOGS[$catalogo];
        /** @var Model $registro */
        $registro = $clase::findOrFail($id);
        $request->merge(['is_active' => $request->boolean('is_active')]);
        $dataValidado = $this->validated($request, $clase, $registro->id);

        $dataAntes = $registro->only(['name', 'description', 'is_active']);
        $nombreAnterior = $registro->name;
        $afectados = 0;

        DB::transaction(function () use ($registro, $dataValidado, $columna, $nombreAnterior, &$afectados): void {
            $registro->update($dataValidado);

            // Renombrar en cascada: los empleados (y las rotaciones por departamento) guardan el nombre
            if ($registro->name !== $nombreAnterior) {
                $afectados = Employee::where($columna, $nombreAnterior)->update([$columna => $registro->name]);
                if ($columna === 'department') {
                    ShiftRotationAssignment::where('target_type', ShiftRotationAssignment::TARGET_DEPARTMENT)
                        ->where('department', $nombreAnterior)
                        ->update(['department' => $registro->name]);
                }
            }
        });

        [$dataViejo, $dataNuevo] = $this->audit->diff($dataAntes, $registro->only(['name', 'description', 'is_active']));
        if ($dataNuevo !== []) {
            $this->audit->record("catalog.{$catalogo}.updated", $registro, "Cambio en el {$singular} {$registro->name}", $dataViejo, $dataNuevo);
        }

        $mensaje = ucfirst($singular)." {$registro->name} guardado.".($afectados > 0 ? " Se actualizaron {$afectados} empleado(s)." : '');

        return redirect()->route('catalogs.basic', $catalogo)->with('status', $mensaje);
    }

    public function destroy(string $catalogo, int $id): RedirectResponse
    {
        [$clase, $columna, , $singular] = self::CATALOGS[$catalogo];
        $registro = $clase::findOrFail($id);

        $enUso = Employee::where($columna, $registro->name)->exists()
            || ($columna === 'department' && ShiftRotationAssignment::where('department', $registro->name)->exists());
        if ($enUso) {
            return back()->withErrors(['catalogo' => "{$registro->name} está en uso: desactívalo en lugar de eliminarlo."]);
        }

        $nombre = $registro->name;
        $registro->delete();
        $this->audit->record("catalog.{$catalogo}.deleted", null, ucfirst($singular)." eliminado: {$nombre}", ['name' => $nombre]);

        return redirect()->route('catalogs.basic', $catalogo)->with('status', ucfirst($singular)." {$nombre} eliminado.");
    }

    /**
     * @param  class-string<Model>  $clase
     * @return array<string, mixed>
     */
    private function validated(Request $request, string $clase, ?int $ignorarId = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $tabla = (new $clase)->getTable();

        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique($tabla, 'name')->ignore($ignorarId)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'name.required' => 'Escribe el nombre.',
            'name.unique' => 'Ya existe con ese nombre.',
            'name.max' => 'El nombre admite hasta 100 caracteres.',
        ]);
    }
}
