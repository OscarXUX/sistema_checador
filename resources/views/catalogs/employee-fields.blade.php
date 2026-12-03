@extends('layouts.app')

@section('title', 'Campos de la ficha — Checador Hikvision')
@section('page_title', 'Campos de la ficha')
@section('page_subtitle', 'Qué datos opcionales del empleado son obligatorios al capturarlo')

@section('content')
<form method="POST" action="{{ route('catalogs.employee-fields.update') }}" class="surface-card p-3 p-md-4" style="max-width: 720px;">
    @csrf
    @method('PUT')
    <p class="text-secondary small">
        Número de reloj, nombre, departamento, puesto y turno siempre son obligatorios. Los de esta lista son opcionales salvo que se marquen aquí.
        Un campo solo se exige a quien tiene permiso para capturarlo (por ejemplo, el tipo de sangre a quien tiene "Ver y editar tipo de sangre").
    </p>
    <div tabindex="0" role="region" aria-labelledby="lblCampos" class="table-responsive catalog-table-wrapper mb-3">
        <h2 id="lblCampos" class="visually-hidden">Campos opcionales</h2>
        <table id="gridCampos" class="table table-dark align-middle mb-0 catalog-table">
            <thead>
                <tr class="text-secondary small text-uppercase">
                    <th scope="col">Campo</th>
                    <th scope="col">Permiso para capturarlo</th>
                    <th scope="col">Obligatorio</th>
                </tr>
            </thead>
            <tbody>
                @foreach($dataCampos as $campo => [$nombre, $permiso])
                    <tr>
                        <th scope="row" class="fw-normal">{{ $nombre }}</th>
                        <td data-label="Permiso" class="small text-secondary font-mono-tabular">{{ $permiso }}</td>
                        <td data-label="Obligatorio">
                            <div class="form-check form-switch mb-0">
                                <input id="ckObligatorio{{ ucfirst(\Illuminate\Support\Str::camel($campo)) }}" name="required[]" type="checkbox" class="form-check-input" value="{{ $campo }}" @checked(in_array($campo, $lstObligatorios, true)) @cannot('catalogos.administrar') disabled @endcannot>
                                <label for="ckObligatorio{{ ucfirst(\Illuminate\Support\Str::camel($campo)) }}" class="visually-hidden">{{ $nombre }} obligatorio</label>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @can('catalogos.administrar')
        <button id="btnGuardarCampos" type="submit" class="btn btn-primary">Guardar</button>
    @endcan
</form>
@endsection
