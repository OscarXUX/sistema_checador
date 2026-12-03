<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Descansos (P10 a P13) y validación de turno por empleado (P1).
 * - Checadas: tipos rest_out / rest_in (teclas 5 y 6 de la terminal).
 * - Turno: cuántos descansos se permiten y de cuántos minutos cada uno.
 * - Resumen diario: descansos del día, minutos, minutos excedidos y su tipo de evento.
 * - Empleado: si sus checadas se validan contra el turno (retardos, salidas anticipadas, ventanas).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_logs', function (Blueprint $table): void {
            $table->enum('event_type', ['check_in', 'break_out', 'break_in', 'rest_out', 'rest_in', 'check_out', 'unclassified'])
                ->default('unclassified')->change();
        });

        Schema::table('work_shifts', function (Blueprint $table): void {
            $table->unsignedTinyInteger('rest_breaks_allowed')->default(2)->after('meal_duration_minutes');
            $table->unsignedSmallInteger('rest_duration_minutes')->default(15)->after('rest_breaks_allowed');
        });

        Schema::table('daily_summaries', function (Blueprint $table): void {
            $table->enum('status', ['on_time', 'late', 'in_meal', 'meal_exceeded', 'in_rest', 'incomplete', 'absent'])
                ->default('incomplete')->change();
        });

        Schema::table('daily_summaries', function (Blueprint $table): void {
            $table->json('rests')->nullable()->after('break_in');
            $table->unsignedInteger('rest_minutes')->default(0)->after('meal_minutes');
            $table->unsignedInteger('rest_exceeded_minutes')->default(0)->after('meal_exceeded_minutes');
            $table->foreignId('rest_event_type_id')->nullable()->after('meal_event_type_id')->constrained('attendance_event_types')->nullOnDelete();
        });

        Schema::table('employees', function (Blueprint $table): void {
            $table->boolean('validate_shift')->default(true)->after('work_shift_id');
        });

        $now = now();
        foreach ([
            ['descanso_normal', 'Descanso en tiempo', 0, 0, 'success', 80],
            ['descanso_excedido', 'Descanso excedido', 1, null, 'warning', 90],
        ] as [$code, $name, $min, $max, $color, $order]) {
            DB::table('attendance_event_types')->insertOrIgnore([
                'code' => $code, 'name' => $name, 'applies_to' => 'descanso',
                'min_minutes' => $min, 'max_minutes' => $max, 'color' => $color,
                'sort_order' => $order, 'is_system' => true, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('attendance_event_types')->whereIn('code', ['descanso_normal', 'descanso_excedido'])->delete();

        Schema::table('employees', function (Blueprint $table): void {
            $table->dropColumn('validate_shift');
        });

        Schema::table('daily_summaries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('rest_event_type_id');
            $table->dropColumn(['rests', 'rest_minutes', 'rest_exceeded_minutes']);
        });

        DB::table('daily_summaries')->where('status', 'in_rest')->update(['status' => 'incomplete']);
        Schema::table('daily_summaries', function (Blueprint $table): void {
            $table->enum('status', ['on_time', 'late', 'in_meal', 'meal_exceeded', 'incomplete', 'absent'])
                ->default('incomplete')->change();
        });

        Schema::table('work_shifts', function (Blueprint $table): void {
            $table->dropColumn(['rest_breaks_allowed', 'rest_duration_minutes']);
        });

        DB::table('attendance_logs')->whereIn('event_type', ['rest_out', 'rest_in'])->update(['event_type' => 'unclassified']);
        Schema::table('attendance_logs', function (Blueprint $table): void {
            $table->enum('event_type', ['check_in', 'break_out', 'break_in', 'check_out', 'unclassified'])
                ->default('unclassified')->change();
        });
    }
};
