<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pantalla de la bitácora de acciones (SE-09). Solo lectura: la bitácora no se edita ni se borra.
 * Los valores de RFC, CURP, NSS y tipo de sangre ya vienen como [protegido] desde AuditLogger.
 */
class AuditLogController extends Controller
{
    private const POR_PAGINA = 50;

    private const MAX_DIAS = 93;

    /** Prefijo de la acción => nombre del módulo */
    public const MODULOS = [
        'auth' => 'Inicio de sesión',
        'user' => 'Usuarios',
        'profile' => 'Perfiles',
        'permission' => 'Permisos',
        'employee' => 'Empleados',
        'device' => 'Terminal',
        'attendance' => 'Checadas',
        'shift' => 'Turnos',
        'shift_rotation' => 'Rotaciones',
        'employee_group' => 'Grupos',
        'event_type' => 'Tipos de evento',
        'catalog' => 'Catálogos',
    ];

    public function index(Request $request): View
    {
        $dataFiltros = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'modulo' => ['nullable', 'string', 'max:40'],
            'action' => ['nullable', 'string', 'max:60'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $hasta = isset($dataFiltros['hasta']) ? CarbonImmutable::parse($dataFiltros['hasta']) : CarbonImmutable::today();
        $desde = isset($dataFiltros['desde']) ? CarbonImmutable::parse($dataFiltros['desde']) : $hasta->subDays(6);
        if ($desde->greaterThan($hasta)) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        $rangoAjustado = $desde->diffInDays($hasta) > self::MAX_DIAS;
        if ($rangoAjustado) {
            $desde = $hasta->subDays(self::MAX_DIAS);
        }

        $lstRegistros = AuditLog::with('user:id,name,email')
            ->whereBetween('created_at', [$desde->startOfDay(), $hasta->endOfDay()])
            ->when($dataFiltros['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($dataFiltros['action'] ?? null, fn ($q, $accion) => $q->where('action', $accion))
            ->when(($dataFiltros['action'] ?? null) === null && ($dataFiltros['modulo'] ?? null), fn ($q) => $q->where('action', 'like', $dataFiltros['modulo'].'.%'))
            ->when($dataFiltros['q'] ?? null, fn ($q, $texto) => $q->where('description', 'like', '%'.addcslashes($texto, '%_\\').'%'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::POR_PAGINA)
            ->withQueryString();

        return view('admin.audit.index', [
            'lstRegistros' => $lstRegistros,
            'lstUsuarios' => User::orderBy('name')->get(['id', 'name']),
            'lstAcciones' => AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
            'dataModulos' => self::MODULOS,
            'dataFiltros' => [
                'user_id' => $dataFiltros['user_id'] ?? null,
                'modulo' => $dataFiltros['modulo'] ?? '',
                'action' => $dataFiltros['action'] ?? '',
                'desde' => $desde->toDateString(),
                'hasta' => $hasta->toDateString(),
                'q' => $dataFiltros['q'] ?? '',
            ],
            'rangoAjustado' => $rangoAjustado,
            'maxDias' => self::MAX_DIAS,
        ]);
    }
}
