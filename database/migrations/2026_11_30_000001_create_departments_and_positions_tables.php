<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nota 15 de Oscar: departamento y puesto como catálogos del administrador.
 * Se cargan con los textos que ya tienen los empleados para no perder datos. El empleado sigue
 * guardando el nombre (las rotaciones por departamento y los filtros lo usan), pero el formulario
 * solo acepta valores del catálogo y renombrar en el catálogo actualiza a los empleados.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['departments', 'positions'] as $tabla) {
            Schema::create($tabla, function (Blueprint $table): void {
                $table->id();
                $table->string('name', 100)->unique();
                $table->string('description', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $now = now();
        foreach (['departments' => 'department', 'positions' => 'position'] as $tabla => $columna) {
            $lstNombres = DB::table('employees')->whereNotNull($columna)->where($columna, '!=', '')
                ->distinct()->orderBy($columna)->pluck($columna);
            foreach ($lstNombres as $nombre) {
                DB::table($tabla)->insertOrIgnore(['name' => trim((string) $nombre), 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        // Nota 17: qué campos opcionales de la ficha son obligatorios (configurable)
        Schema::create('settings', function (Blueprint $table): void {
            $table->string('key', 100)->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('positions');
        Schema::dropIfExists('departments');
    }
};
