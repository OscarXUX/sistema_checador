<?php

namespace Tests\Feature;

use App\Models\AttendanceLog;
use App\Models\DailySummary;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkShift;
use App\Services\HikvisionIsapiService;
use App\Services\PunchClassifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * Descansos con las teclas 5 y 6 (P10 a P13) y validación de turno por empleado (P1).
 */
class RestBreaksAndShiftValidationTest extends TestCase
{
    use RefreshDatabase;

    private WorkShift $shift;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shift = WorkShift::create([
            'name' => 'Administrativo', 'entry_time' => '09:00:00', 'exit_time' => '18:00:00',
            'meal_duration_minutes' => 60, 'rest_breaks_allowed' => 2, 'rest_duration_minutes' => 15,
            'tolerance_minutes' => 10, 'max_weekly_hours' => 48,
        ]);
        $this->employee = Employee::create([
            'hikvision_employee_no' => '5001', 'full_name' => 'Ana Ruiz', 'department' => 'Almacén',
            'position' => 'Auxiliar', 'work_shift_id' => $this->shift->id, 'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, string>  $dataChecadas  hora => tipo
     * @return array<string, AttendanceLog>
     */
    private function punch(array $dataChecadas, string $date = '2026-11-10', ?Employee $employee = null): array
    {
        $lstChecadas = [];
        foreach ($dataChecadas as $time => $type) {
            $lstChecadas[$time] = AttendanceLog::create([
                'employee_id' => ($employee ?? $this->employee)->id, 'device_ip' => '192.168.0.69', 'punched_at' => "{$date} {$time}",
                'event_type' => $type, 'verification_mode' => 'fingerprint', 'raw_payload' => [],
            ]);
        }

        return $lstChecadas;
    }

    private function summary(string $date = '2026-11-10', ?Employee $employee = null): DailySummary
    {
        return DailySummary::where('employee_id', ($employee ?? $this->employee)->id)->where('work_date', $date)->firstOrFail();
    }

    public function test_terminal_keys_5_and_6_map_to_rest(): void
    {
        $service = app(HikvisionIsapiService::class);
        $method = new \ReflectionMethod($service, 'mapAttendanceStatus');

        $this->assertSame(AttendanceLog::EVENT_REST_OUT, $method->invoke($service, null, 5));
        $this->assertSame(AttendanceLog::EVENT_REST_IN, $method->invoke($service, null, 6));
        $this->assertSame(AttendanceLog::EVENT_REST_OUT, $method->invoke($service, 'overtimeIn', null));
        $this->assertSame(AttendanceLog::EVENT_REST_IN, $method->invoke($service, 'overtimeOut', null));
    }

    public function test_rests_count_as_worked_time_and_only_the_excess_is_discounted(): void
    {
        // Las teclas pueden venir invertidas: el orden lo decide la hora
        $this->punch([
            '09:00:00' => AttendanceLog::EVENT_CHECK_IN,
            '11:00:00' => AttendanceLog::EVENT_REST_IN,
            '11:20:00' => AttendanceLog::EVENT_REST_OUT,
            '14:00:00' => AttendanceLog::EVENT_BREAK_OUT,
            '15:00:00' => AttendanceLog::EVENT_BREAK_IN,
            '16:00:00' => AttendanceLog::EVENT_REST_OUT,
            '16:10:00' => AttendanceLog::EVENT_REST_IN,
            '18:00:00' => AttendanceLog::EVENT_CHECK_OUT,
        ]);

        $summary = $this->summary();
        $this->assertCount(2, $summary->rests);
        $this->assertSame('11:00-11:20, 16:00-16:10', $summary->restsLabel());
        $this->assertSame(30, $summary->rest_minutes);
        $this->assertSame(5, $summary->rest_exceeded_minutes);
        // 9 h brutas - 60 de comida - 5 de descanso excedido
        $this->assertSame(475, $summary->worked_minutes);
        $this->assertSame('Descanso excedido', $summary->restEventType?->name);
        $this->assertNull($summary->incidents);
        $this->assertSame('14:00:00', $summary->break_out->format('H:i:s'));
    }

    public function test_extra_rest_is_an_incident_and_counts_fully_as_excess(): void
    {
        $this->shift->update(['rest_breaks_allowed' => 1]);
        $this->punch([
            '09:00:00' => AttendanceLog::EVENT_CHECK_IN,
            '11:00:00' => AttendanceLog::EVENT_REST_OUT,
            '11:10:00' => AttendanceLog::EVENT_REST_IN,
            '16:00:00' => AttendanceLog::EVENT_REST_OUT,
            '16:10:00' => AttendanceLog::EVENT_REST_IN,
            '18:00:00' => AttendanceLog::EVENT_CHECK_OUT,
        ]);

        $summary = $this->summary();
        $this->assertSame(10, $summary->rest_exceeded_minutes);
        $this->assertContains(PunchClassifier::INCIDENT_EXTRA_REST, array_column($summary->incidents, 'code'));
    }

    public function test_open_rest_sets_in_rest_status_and_dashboard_count(): void
    {
        $this->travelTo(now()->setTime(11, 5));
        $date = now()->toDateString();
        $this->punch(['09:00:00' => AttendanceLog::EVENT_CHECK_IN, '11:00:00' => AttendanceLog::EVENT_REST_OUT], $date);

        $this->assertSame(DailySummary::STATUS_IN_REST, $this->summary($date)->status);

        $this->actingAs(User::factory()->create());
        $this->getJson('/dashboard/data')->assertOk()
            ->assertJsonPath('kpis.in_rest', 1)
            ->assertJsonPath('kpis.in_plant', 0);
    }

    public function test_closed_day_with_unreturned_rest_is_an_incident(): void
    {
        $this->punch([
            '09:00:00' => AttendanceLog::EVENT_CHECK_IN,
            '11:00:00' => AttendanceLog::EVENT_REST_OUT,
            '18:00:00' => AttendanceLog::EVENT_CHECK_OUT,
        ]);

        $this->assertContains(PunchClassifier::INCIDENT_REST_NOT_CLOSED, array_column($this->summary()->incidents, 'code'));
    }

    public function test_punch_can_be_corrected_as_rest(): void
    {
        $lstChecadas = $this->punch([
            '09:00:00' => AttendanceLog::EVENT_CHECK_IN,
            '11:00:00' => AttendanceLog::EVENT_UNCLASSIFIED,
            '11:12:00' => AttendanceLog::EVENT_UNCLASSIFIED,
            '18:00:00' => AttendanceLog::EVENT_CHECK_OUT,
        ]);

        $this->actingAs(User::factory()->create());
        foreach (['11:00:00' => AttendanceLog::EVENT_REST_OUT, '11:12:00' => AttendanceLog::EVENT_REST_IN] as $time => $type) {
            $this->postJson("/reports/kardex/punches/{$lstChecadas[$time]->id}/correction", [
                'corrected_type' => $type, 'reason' => 'Fue descanso, no comida',
            ])->assertOk();
        }

        $summary = $this->summary();
        $this->assertSame('11:00-11:12', $summary->restsLabel());
        $this->assertNull($summary->break_out);
        $this->assertSame(12, $summary->rest_minutes);
    }

    public function test_rests_appear_in_kardex_and_excel(): void
    {
        $this->punch([
            '09:00:00' => AttendanceLog::EVENT_CHECK_IN,
            '11:00:00' => AttendanceLog::EVENT_REST_OUT,
            '11:15:00' => AttendanceLog::EVENT_REST_IN,
            '18:00:00' => AttendanceLog::EVENT_CHECK_OUT,
        ]);
        $this->actingAs(User::factory()->create());

        $this->getJson('/reports/kardex/data?start_date=2026-11-10&end_date=2026-11-10')->assertOk()
            ->assertJsonPath('kardex_rows.0.rests_label', '11:00-11:15')
            ->assertJsonPath('kardex_rows.0.rest_minutes', 15);

        $response = $this->get('/reports/kardex/export/xlsx?start_date=2026-11-01&end_date=2026-11-30')->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'kardex').'.xlsx';
        file_put_contents($path, $response->streamedContent());
        $sheet = IOFactory::load($path)->getSheet(0);
        @unlink($path);

        $this->assertSame('Descansos', $sheet->getCell('U1')->getValue());
        $this->assertSame('Descanso (min)', $sheet->getCell('V1')->getValue());
        $this->assertSame('11:00-11:15', $sheet->getCell('U2')->getValue());
        $this->assertEquals(15, $sheet->getCell('V2')->getValue());
    }

    public function test_shift_rest_settings_are_saved(): void
    {
        $this->actingAs(User::factory()->create());
        $this->put("/shifts/{$this->shift->id}", [
            'name' => 'Administrativo', 'entry_time' => '09:00', 'exit_time' => '18:00',
            'meal_duration_minutes' => 60, 'rest_breaks_allowed' => 3, 'rest_duration_minutes' => 10,
            'tolerance_minutes' => 10, 'max_weekly_hours' => 48,
        ])->assertRedirect();

        $this->assertSame(3, $this->shift->fresh()->rest_breaks_allowed);
        $this->assertSame(10, $this->shift->fresh()->rest_duration_minutes);
    }

    public function test_employee_without_shift_validation_has_no_lates_and_toggle_recalculates(): void
    {
        $this->travelTo('2026-11-12 20:00:00');
        $this->punch(['10:00:00' => AttendanceLog::EVENT_CHECK_IN, '18:00:00' => AttendanceLog::EVENT_CHECK_OUT], '2026-11-10');
        $this->assertSame(60, $this->summary()->late_minutes);

        $this->registrarCatalogos(['Almacén'], ['Auxiliar']);
        $this->actingAs(User::factory()->create());
        $this->putJson("/employees/{$this->employee->id}", [
            'hikvision_employee_no' => '5001', 'full_name' => 'Ana Ruiz', 'department' => 'Almacén',
            'position' => 'Auxiliar', 'work_shift_id' => $this->shift->id, 'is_active' => true, 'validate_shift' => false,
        ])->assertOk()->assertJsonPath('employee.validate_shift', false);

        $summary = $this->summary();
        $this->assertSame(0, $summary->late_minutes);
        $this->assertNull($summary->entry_event_type_id);
        $this->assertSame(480, $summary->worked_minutes);
    }
}
