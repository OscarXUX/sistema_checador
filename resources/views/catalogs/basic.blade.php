@extends('layouts.app')

@section('title', $titulo.' — Checador Hikvision')
@section('page_title', $titulo)
@section('page_subtitle', 'Catálogo que usa la ficha del empleado; renombrar actualiza a los empleados que lo tienen')

@section('content')
<div class="row g-3">
    <section class="col-12 {{ auth()->user()->can('catalogos.administrar') ? 'col-xl-8' : '' }}">
        <div class="surface-card p-3 p-md-4">
            <p class="text-secondary small">Un {{ $singular }} con empleados no se puede eliminar: desactívalo y deja de aparecer en el formulario (los empleados lo conservan).</p>
            <div tabindex="0" role="region" aria-labelledby="lblCatalogo" class="table-responsive catalog-table-wrapper">
                <h2 id="lblCatalogo" class="visually-hidden">{{ $titulo }}</h2>
                <table id="gridCatalogo" class="table table-dark align-middle mb-0 catalog-table">
                    <thead>
                        <tr class="text-secondary small text-uppercase">
                            <th scope="col">Nombre</th>
                            <th scope="col">Descripción</th>
                            <th scope="col">Empleados</th>
                            <th scope="col">Activo</th>
                            @can('catalogos.administrar')<th scope="col" class="text-end">Acción</th>@endcan
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lstRegistros as $registro)
                            @php($idFormulario = 'frmRegistro'.$registro->id)
                            @php($totalEmpleados = $dataUso[$registro->name] ?? 0)
                            <tr>
                                <th scope="row" class="fw-normal">
                                    <label for="txtNombre{{ $registro->id }}" class="visually-hidden">Nombre</label>
                                    <input id="txtNombre{{ $registro->id }}" form="{{ $idFormulario }}" name="name" type="text" class="form-control form-control-sm" maxlength="100" value="{{ $registro->name }}" required @cannot('catalogos.administrar') disabled @endcannot>
                                </th>
                                <td data-label="Descripción">
                                    <label for="txtDescripcion{{ $registro->id }}" class="visually-hidden">Descripción</label>
                                    <input id="txtDescripcion{{ $registro->id }}" form="{{ $idFormulario }}" name="description" type="text" class="form-control form-control-sm" maxlength="255" value="{{ $registro->description }}" @cannot('catalogos.administrar') disabled @endcannot>
                                </td>
                                <td data-label="Empleados" class="font-mono-tabular">{{ $totalEmpleados }}</td>
                                <td data-label="Activo">
                                    <input form="{{ $idFormulario }}" type="hidden" name="is_active" value="0">
                                    <div class="form-check form-switch mb-0">
                                        <input id="ckActivo{{ $registro->id }}" form="{{ $idFormulario }}" name="is_active" type="checkbox" class="form-check-input" value="1" @checked($registro->is_active) @cannot('catalogos.administrar') disabled @endcannot>
                                        <label for="ckActivo{{ $registro->id }}" class="visually-hidden">Activo</label>
                                    </div>
                                </td>
                                @can('catalogos.administrar')
                                    <td data-label="Acción" class="text-end text-nowrap">
                                        <form id="{{ $idFormulario }}" method="POST" action="{{ route('catalogs.basic.update', [$catalogo, $registro->id]) }}" class="d-inline">
                                            @csrf
                                            @method('PUT')
                                            <button id="btnGuardar{{ $registro->id }}" type="submit" class="btn btn-outline-light btn-sm">Guardar</button>
                                        </form>
                                        @if($totalEmpleados === 0)
                                            <form method="POST" action="{{ route('catalogs.basic.destroy', [$catalogo, $registro->id]) }}" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button id="btnEliminar{{ $registro->id }}" type="submit" class="btn btn-outline-danger btn-sm" aria-label="Eliminar {{ $registro->name }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                            </form>
                                        @endif
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary py-4">No hay registros.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    @can('catalogos.administrar')
    <section class="col-12 col-xl-4">
        <form method="POST" action="{{ route('catalogs.basic.store', $catalogo) }}" class="surface-card p-3 p-md-4" novalidate>
            @csrf
            <h2 class="h6 fw-semibold mb-3">Nuevo {{ $singular }}</h2>
            <div class="mb-3">
                <label for="txtNombreNuevo" class="form-label">Nombre</label>
                <input id="txtNombreNuevo" name="name" type="text" class="form-control" maxlength="100" value="{{ old('name') }}" required>
            </div>
            <div class="mb-3">
                <label for="txtDescripcionNueva" class="form-label">Descripción <small class="text-secondary">(opcional)</small></label>
                <input id="txtDescripcionNueva" name="description" type="text" class="form-control" maxlength="255" value="{{ old('description') }}">
            </div>
            <button id="btnCrear" type="submit" class="btn btn-primary w-100">Crear {{ $singular }}</button>
        </form>
    </section>
    @endcan
</div>
@endsection
