<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\ShiftRotation;
use App\Models\ShiftRotationAssignment;
use App\Models\User;
use App\Models\WorkShift;
use App\Support\EmployeeFields;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Catálogos de departamentos y puestos (nota 15), campos obligatorios configurables (nota 17)
 * y pantalla de bitácora (SE-09).
 */
class CatalogsAndAuditTest extends TestCase
{
    use RefreshDatabase;

    private WorkShift $turno;

    protected function setUp(): void
    {
        parent::setUp();

        $this->turno = WorkShift::create([
            'name' => 'Matutino', 'entry_time' => '09:00:00', 'exit_time' => '18:00:00',
            'meal_duration_minutes' => 60, 'tolerance_minutes' => 10, 'max_weekly_hours' => 48,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dataEmpleado(array $dataExtra = []): array
    {
        return [
            'hikvision_employee_no' => '6001', 'full_name' => 'Elena Soto', 'department' => 'Calidad',
            'position' => 'Inspectora', 'work_shift_id' => $this->turno->id, 'is_active' => true,
            ...$dataExtra,
        ];
    }

    public function test_employee_form_only_accepts_active_catalog_values(): void
    {
        Department::create(['name' => 'Calidad']);
        Position::create(['name' => 'Inspectora']);
        $this->actingAs(User::factory()->create());

        $this->postJson('/employees', $this->dataEmpleado(['department' => 'Inventado']))
            ->assertStatus(422)->assertJsonValidationErrors('department');
        $this->postJson('/employees', $this->dataEmpleado())->assertCreated();

        Position::where('name', 'Inspectora')->update(['is_active' => false]);
        $this->postJson('/employees', $this->dataEmpleado(['hikvision_employee_no' => '6002']))
            ->assertStatus(422)->assertJsonValidationErrors('position');

        // El empleado que ya lo tenía puede guardarse sin cambiarlo
        $empleado = Employee::where('hikvision_employee_no', '6001')->firstOrFail();
        $this->putJson("/employees/{$empleado->id}", $this->dataEmpleado(['full_name' => 'Elena Soto Ruiz']))->assertOk();
    }

    public function test_values_saved_outside_the_form_are_added_to_the_catalog(): void
    {
        Employee::create($this->dataEmpleado(['department' => 'Mantenimiento', 'position' => 'Técnico']));

        $this->assertTrue(Department::where('name', 'Mantenimiento')->exists());
        $this->assertTrue(Position::where('name', 'Técnico')->exists());
    }

    public function test_renaming_a_department_updates_employees_and_rotations(): void
    {
        $empleado = Employee::create($this->dataEmpleado(['department' => 'Almacen']));
        $rotacion = ShiftRotation::create(['name' => 'Rot', 'cycle_days' => 7, 'is_active' => true]);
        ShiftRotationAssignment::create([
            'shift_rotation_id' => $rotacion->id, 'target_type' => ShiftRotationAssignment::TARGET_DEPARTMENT,
            'department' => 'Almacen', 'starts_on' => '2026-11-01', 'start_step_order' => 1,
        ]);
        $departamento = Department::where('name', 'Almacen')->firstOrFail();
        $this->actingAs(User::factory()->create());

        $this->put("/catalogos/departamentos/{$departamento->id}", ['name' => 'Almacén', 'is_active' => '1'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('Almacén', $empleado->fresh()->department);
        $this->assertSame('Almacén', ShiftRotationAssignment::first()->department);
        $this->assertTrue(AuditLog::where('action', 'catalog.departamentos.updated')->exists());
    }

    public function test_used_values_cannot_be_deleted_but_unused_can(): void
    {
        Employee::create($this->dataEmpleado());
        $enUso = Position::where('name', 'Inspectora')->firstOrFail();
        $libre = Position::create(['name' => 'Becario']);
        $this->actingAs(User::factory()->create());

        $this->delete("/catalogos/puestos/{$enUso->id}")->assertSessionHasErrors('catalogo');
        $this->delete("/catalogos/puestos/{$libre->id}")->assertSessionHasNoErrors();

        $this->assertNotNull($enUso->fresh());
        $this->assertNull($libre->fresh());
    }

    public function test_duplicate_names_are_rejected(): void
    {
        Department::create(['name' => 'Calidad']);
        $this->actingAs(User::factory()->create());

        $this->post('/catalogos/departamentos', ['name' => ' Calidad '])->assertSessionHasErrors('name');
    }

    public function test_required_optional_fields_are_enforced_only_when_configured(): void
    {
        Department::create(['name' => 'Calidad']);
        Position::create(['name' => 'Inspectora']);
        $this->actingAs(User::factory()->create());

        $this->postJson('/employees', $this->dataEmpleado())->assertCreated();

        $this->put('/catalogos/campos-ficha', ['required' => ['rfc', 'blood_type']])->assertSessionHasNoErrors();
        $this->assertSame(['rfc', 'blood_type'], EmployeeFields::required());

        $this->postJson('/employees', $this->dataEmpleado(['hikvision_employee_no' => '6002']))
            ->assertStatus(422)->assertJsonValidationErrors(['rfc', 'blood_type']);
        $this->postJson('/employees', $this->dataEmpleado(['hikvision_employee_no' => '6002', 'rfc' => 'SOEL900101AB1', 'blood_type' => 'A+']))
            ->assertCreated();
        $this->assertTrue(AuditLog::where('action', 'catalog.employee_fields.updated')->exists());
    }

    public function test_audit_screen_filters_and_hides_protected_values(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->withoutVite();
        $empleado = Employee::create($this->dataEmpleado());
        $this->putJson("/employees/{$empleado->id}", $this->dataEmpleado(['rfc' => 'SOEL900101AB1']))->assertOk();

        $respuesta = $this->get('/bitacora?modulo=employee')->assertOk()->assertSee('employee.updated')->assertSee('[protegido]');
        $this->assertStringNotContainsString('SOEL900101AB1', (string) $respuesta->getContent());

        $this->get('/bitacora?modulo=auth')->assertOk()->assertDontSee('Cambio en el empleado');
        $this->get('/bitacora?desde=2026-01-01&hasta=2026-11-30')->assertOk()->assertSee('se ajustó la fecha de inicio');
    }

    public function test_query_profile_cannot_open_catalog_admin_or_audit(): void
    {
        Department::create(['name' => 'Calidad']);
        $this->actingAs(User::factory()->withProfile('Consulta')->create())->withoutVite();

        $this->get('/catalogos/departamentos')->assertForbidden();
        $this->get('/bitacora')->assertForbidden();
        $this->post('/catalogos/departamentos', ['name' => 'Nuevo'])->assertForbidden();
    }

    public function test_catalog_pages_render_for_admin(): void
    {
        Department::create(['name' => 'Calidad']);
        $this->actingAs(User::factory()->create())->withoutVite();

        $this->get('/catalogos/departamentos')->assertOk()->assertSee('Calidad')->assertSee('Nuevo departamento');
        $this->get('/catalogos/puestos')->assertOk()->assertSee('Nuevo puesto');
        $this->get('/catalogos/campos-ficha')->assertOk()->assertSee('Tipo de sangre');
        $this->get('/employees')->assertOk()->assertSee('<option value="Calidad">Calidad</option>', false);
    }
}
