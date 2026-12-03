<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\DailySummary;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard', [
            'dataDashboard' => $this->buildDashboardPayload(),
        ]);
    }

    public function data(): JsonResponse
    {
        return response()->json($this->buildDashboardPayload());
    }

    /**
     * Construye los KPIs ejecutivos, datasets para Wijmo FlexChart y monitor en vivo.
     *
     * @return array<string, mixed>
     */
    private function buildDashboardPayload(): array
    {
        $now = CarbonImmutable::now();
        $today = $now->startOfDay();
        $todayStr = $today->toDateString();

        $activeEmployeesCount = Employee::active()->count();

        // Comparaciones directas en lugar de whereDate() para usar los índices (auditoría OP-03)
        // Incluye turnos nocturnos iniciados ayer cuya ventana laboral siga activa en $now (SE-11)
        $yesterdayStr = $today->subDay()->toDateString();
        $lstResumenesEnCurso = DailySummary::with(['employee.workShift'])
            ->whereIn('work_date', [$yesterdayStr, $todayStr])
            ->get()
            ->filter(function (DailySummary $summary) use ($now, $todayStr): bool {
                if ($summary->work_date?->toDateString() === $todayStr) {
                    return true;
                }

                $shift = $summary->employee?->workShift;
                if ($shift === null || ! $shift->crossesMidnight()) {
                    return false;
                }

                [$winStart, $winEnd] = $shift->shiftWindowForDate($summary->work_date);

                return $now->betweenIncluded($winStart, $winEnd);
            })
            ->values();

        // Incidencias de las jornadas en curso (paquete 3: checadas repetidas o fuera de orden)
        $lstIncidencias = $lstResumenesEnCurso
            ->flatMap(fn (DailySummary $summary): array => array_map(fn (array $incident): array => [
                'employee_name' => $summary->employee?->full_name ?? 'N/D',
                'employee_no' => $summary->employee?->hikvision_employee_no ?? '-',
                'label' => $incident['label'],
                'at' => $incident['at'],
            ], $summary->incidentList()))
            ->sortByDesc('at')
            ->values();

        $lstResumenesHoy = $lstResumenesEnCurso->filter(
            fn (DailySummary $summary): bool => $summary->work_date?->toDateString() === $todayStr
        );

        // Empleados en descanso ahora (P10 a P13): salieron con la tecla de descanso y no han regresado
        $isInRest = fn (DailySummary $summary): bool => $summary->last_check_out === null
            && collect($summary->rests ?? [])->contains(fn (array $rest): bool => ($rest['in'] ?? null) === null);
        $inRestCount = $lstResumenesEnCurso->filter($isInRest)->count();

        // Empleados actualmente dentro de planta (entraron, no han salido ni están en comida o descanso)
        $inPlantCount = $lstResumenesEnCurso->filter(function (DailySummary $summary) use ($isInRest): bool {
            if ($isInRest($summary)) {
                return false;
            }

            $inActiveMeal = $summary->break_out !== null
                && $summary->break_in === null
                && $summary->last_check_out === null;

            return $summary->first_check_in !== null
                && $summary->last_check_out === null
                && ! $inActiveMeal;
        })->count();

        // Empleados actualmente en hora de comida (break_out marcado y sin break_in/check_out)
        $lstEnComida = $lstResumenesEnCurso->filter(function (DailySummary $summary): bool {
            return $summary->break_out !== null
                && $summary->break_in === null
                && $summary->last_check_out === null;
        });

        $lstAvisosComida = [];
        foreach ($lstResumenesEnCurso as $summary) {
            $allowed = $summary->employee?->workShift?->meal_duration_minutes ?? 60;
            $isActiveMeal = $summary->break_out !== null && $summary->break_in === null && $summary->last_check_out === null;

            if ($isActiveMeal) {
                $elapsed = (int) CarbonImmutable::instance($summary->break_out)->diffInMinutes($now);
                if ($elapsed > $allowed) {
                    $lstAvisosComida[] = [
                        'employee_name' => $summary->employee?->full_name ?? 'N/D',
                        'elapsed_minutes' => $elapsed,
                        'allowed_minutes' => $allowed,
                        'active' => true,
                    ];
                }
            } elseif ($summary->status === DailySummary::STATUS_MEAL_EXCEEDED) {
                $lstAvisosComida[] = [
                    'employee_name' => $summary->employee?->full_name ?? 'N/D',
                    'elapsed_minutes' => $summary->meal_minutes,
                    'allowed_minutes' => $allowed,
                    'active' => false,
                ];
            }
        }

        $lateToday = $lstResumenesHoy->where('late_minutes', '>', 0);
        $lateTodayCount = $lateToday->count();
        $lateTodayMinutes = (int) $lateToday->sum('late_minutes');

        // Horas extra acumuladas de la semana en curso (Lunes a Domingo)
        $weekStart = $now->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
        $weekEnd = $now->endOfWeek(CarbonImmutable::SUNDAY)->toDateString();

        $weeklyOvertimeMinutes = (int) DailySummary::whereBetween('work_date', [$weekStart, $weekEnd])
            ->sum('overtime_minutes');

        // FlexChart 1: Puntualidad semanal (últimos 7 días)
        $chartStart = $today->subDays(6);
        $dataResumenesSemana = DailySummary::whereBetween('work_date', [$chartStart->toDateString(), $todayStr])
            ->get()
            ->groupBy(fn (DailySummary $s): string => $s->work_date->toDateString());

        $lstGraficaPuntualidad = [];
        for ($i = 0; $i < 7; $i++) {
            $cursor = $chartStart->addDays($i);
            $key = $cursor->toDateString();
            $lstDelDia = $dataResumenesSemana->get($key, collect());

            $onTimeCount = $lstDelDia->filter(
                fn (DailySummary $s): bool => $s->first_check_in !== null && $s->late_minutes === 0
            )->count();

            $lateCount = $lstDelDia->filter(
                fn (DailySummary $s): bool => $s->late_minutes > 0
            )->count();

            $lstGraficaPuntualidad[] = [
                'date' => $key,
                'day' => mb_convert_case($cursor->locale('es')->isoFormat('ddd DD'), MB_CASE_TITLE, 'UTF-8'),
                'on_time' => $onTimeCount,
                'late' => $lateCount,
            ];
        }

        // FlexChart 2: Horas ordinarias vs horas extra por departamento (semana en curso)
        $lstTotalesDepartamento = DailySummary::query()
            ->join('employees', 'daily_summaries.employee_id', '=', 'employees.id')
            ->whereBetween('daily_summaries.work_date', [$weekStart, $todayStr])
            ->groupBy('employees.department')
            ->select([
                'employees.department',
                DB::raw('SUM(daily_summaries.worked_minutes) as total_worked_minutes'),
                DB::raw('SUM(daily_summaries.overtime_minutes) as total_overtime_minutes'),
            ])
            ->orderBy('employees.department')
            ->get();

        $lstGraficaDepartamentos = $lstTotalesDepartamento->map(function ($row): array {
            $totalWorked = (int) $row->total_worked_minutes;
            $overtime = (int) $row->total_overtime_minutes;
            $ordinary = max(0, $totalWorked - $overtime);

            return [
                'department' => $row->department,
                'ordinary_hours' => round($ordinary / 60, 2),
                'overtime_hours' => round($overtime / 60, 2),
            ];
        })->values()->all();

        // FlexGrid Monitor en Vivo: últimas checadas del día (fallback a últimas registradas si hoy aún no hay)
        $lstChecadasRecientes = AttendanceLog::with(['employee.workShift'])
            ->whereBetween('punched_at', [$today, $today->endOfDay()])
            ->orderByDesc('punched_at')
            ->limit(150)
            ->get();

        $liveLogsScope = 'today';
        if ($lstChecadasRecientes->isEmpty()) {
            $lstChecadasRecientes = AttendanceLog::with(['employee.workShift'])
                ->orderByDesc('punched_at')
                ->limit(50)
                ->get();
            if ($lstChecadasRecientes->isNotEmpty()) {
                $liveLogsScope = 'recent';
            }
        }

        $dataResumenesPorDia = DailySummary::whereIn('employee_id', $lstChecadasRecientes->pluck('employee_id')->unique()->all())
            ->whereIn('work_date', $lstChecadasRecientes->map(function (AttendanceLog $log): string {
                $shift = $log->employee?->workShift;

                return $shift !== null
                    ? $shift->resolveWorkDateForPunch($log->punched_at)->toDateString()
                    : CarbonImmutable::instance($log->punched_at)->toDateString();
            })->unique()->all())
            ->get()
            ->keyBy(fn (DailySummary $s): string => $s->employee_id.'|'.$s->work_date->toDateString());

        $lstMonitor = $lstChecadasRecientes->map(function (AttendanceLog $log) use ($dataResumenesPorDia): array {
            $emp = $log->employee;
            $shift = $emp?->workShift;
            $workDate = $shift !== null
                ? $shift->resolveWorkDateForPunch($log->punched_at)->toDateString()
                : CarbonImmutable::instance($log->punched_at)->toDateString();
            $summary = $emp ? $dataResumenesPorDia->get($emp->id.'|'.$workDate) : null;
            $status = $summary?->status ?? DailySummary::STATUS_INCOMPLETE;

            return [
                'id' => $log->id,
                'employee_no' => $emp?->hikvision_employee_no ?? '-',
                'full_name' => $emp?->full_name ?? 'Desconocido',
                'department' => $emp?->department ?? '-',
                'shift_name' => $shift?->name ?? '-',
                'punched_at' => $log->punched_at->format('Y-m-d H:i:s'),
                'punched_time' => $log->punched_at->format('H:i:s'),
                'event_type' => $log->event_type,
                'event_label' => AttendanceLog::eventTypeLabel($log->event_type),
                'verification_mode' => $log->verification_mode,
                'verification_label' => AttendanceLog::verificationModeLabel($log->verification_mode),
                'device_ip' => $log->device_ip,
                'daily_status' => $status,
                'daily_status_label' => DailySummary::statusLabel($status),
            ];
        })->values()->all();

        return [
            'kpis' => [
                'active_employees' => $activeEmployeesCount,
                'in_plant' => $inPlantCount,
                'in_meal' => $lstEnComida->count(),
                'in_rest' => $inRestCount,
                'meal_exceeded_count' => count($lstAvisosComida),
                'meal_alerts' => $lstAvisosComida,
                'incidents_today' => $lstIncidencias->count(),
                'incident_alerts' => $lstIncidencias->take(30)->all(),
                'late_today' => $lateTodayCount,
                'late_today_minutes' => $lateTodayMinutes,
                'weekly_overtime_hours' => round($weeklyOvertimeMinutes / 60, 1),
                'weekly_overtime_minutes' => $weeklyOvertimeMinutes,
            ],
            'charts' => [
                'punctuality' => $lstGraficaPuntualidad,
                'departments' => $lstGraficaDepartamentos,
            ],
            'live_logs' => $lstMonitor,
            'live_logs_scope' => $liveLogsScope,
            'generated_at' => $now->format('d/m/Y H:i:s'),
        ];
    }
}

