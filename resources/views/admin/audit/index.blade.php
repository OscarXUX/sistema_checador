@extends('layouts.app')

@section('title', 'Bitácora — Checador Hikvision')
@section('page_title', 'Bitácora de acciones')
@section('page_subtitle', 'Quién hizo qué, cuándo y desde dónde. Solo lectura; los datos protegidos no se muestran')

@section('content')
<search>
    <form id="frmFiltrosBitacora" method="GET" action="{{ route('audit.index') }}" class="surface-card p-3 p-md-4 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label for="dtDesde" class="form-label small fw-medium">Desde</label>
            <input id="dtDesde" name="desde" type="date" class="form-control form-control-sm font-mono-tabular" value="{{ $dataFiltros['desde'] }}">
        </div>
        <div class="col-6 col-md-2">
            <label for="dtHasta" class="form-label small fw-medium">Hasta</label>
            <input id="dtHasta" name="hasta" type="date" class="form-control form-control-sm font-mono-tabular" value="{{ $dataFiltros['hasta'] }}">
        </div>
        <div class="col-12 col-md-2">
            <label for="cbUsuario" class="form-label small fw-medium">Usuario</label>
            <select id="cbUsuario" name="user_id" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach($lstUsuarios as $usuario)
                    <option value="{{ $usuario->id }}" @selected((int) $dataFiltros['user_id'] === $usuario->id)>{{ $usuario->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-2">
            <label for="cbModulo" class="form-label small fw-medium">Módulo</label>
            <select id="cbModulo" name="modulo" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach($dataModulos as $prefijo => $nombreModulo)
                    <option value="{{ $prefijo }}" @selected($dataFiltros['modulo'] === $prefijo)>{{ $nombreModulo }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-2">
            <label for="cbAccion" class="form-label small fw-medium">Acción</label>
            <select id="cbAccion" name="action" class="form-select form-select-sm">
                <option value="">Todas</option>
                @foreach($lstAcciones as $accion)
                    <option value="{{ $accion }}" @selected($dataFiltros['action'] === $accion)>{{ $accion }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-2">
            <label for="txtBuscar" class="form-label small fw-medium">Descripción contiene</label>
            <input id="txtBuscar" name="q" type="search" class="form-control form-control-sm" maxlength="100" value="{{ $dataFiltros['q'] }}">
        </div>
        <div class="col-12 d-flex gap-2 justify-content-end">
            <a id="btnLimpiar" href="{{ route('audit.index') }}" class="btn btn-outline-secondary btn-sm">Limpiar</a>
            <button id="btnFiltrar" type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1" aria-hidden="true"></i>Filtrar</button>
        </div>
    </div>
    @if($rangoAjustado)
        <div class="alert alert-warning py-2 small mt-3 mb-0" role="status">El rango máximo es de {{ $maxDias }} días; se ajustó la fecha de inicio.</div>
    @endif
    </form>
</search>

<section class="surface-card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 id="lblRegistros" class="h6 fw-semibold mb-0">Registros</h2>
        <span id="lblTotal" class="badge text-bg-secondary">{{ $lstRegistros->total() }} registro(s)</span>
    </div>
    <div tabindex="0" role="region" aria-labelledby="lblRegistros" class="table-responsive catalog-table-wrapper">
        <table id="gridBitacora" class="table table-dark table-sm align-middle mb-0 catalog-table">
            <thead>
                <tr class="text-secondary small text-uppercase">
                    <th scope="col">Fecha y hora</th>
                    <th scope="col">Usuario</th>
                    <th scope="col">Acción</th>
                    <th scope="col">Descripción</th>
                    <th scope="col">IP</th>
                    <th scope="col">Cambios</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lstRegistros as $registro)
                    <tr>
                        <td data-label="Fecha y hora" class="font-mono-tabular small text-nowrap">{{ $registro->created_at?->format('d/m/Y H:i:s') }}</td>
                        <td data-label="Usuario" class="small">{{ $registro->user?->name ?? ($registro->user_agent === 'consola' ? 'Consola' : 'Sistema') }}</td>
                        <td data-label="Acción"><span class="badge bg-dark border border-info text-info font-mono-tabular">{{ $registro->action }}</span></td>
                        <th scope="row" data-label="Descripción" class="fw-normal small">{{ $registro->description }}</th>
                        <td data-label="IP" class="font-mono-tabular small">{{ $registro->ip_address ?? '—' }}</td>
                        <td data-label="Cambios" class="small">
                            @if($registro->old_values || $registro->new_values)
                                <details>
                                    <summary class="text-info">Ver</summary>
                                    <dl class="mb-0 mt-1">
                                        @foreach(array_unique([...array_keys($registro->old_values ?? []), ...array_keys($registro->new_values ?? [])]) as $campo)
                                            <dt class="font-mono-tabular">{{ $campo }}</dt>
                                            <dd class="mb-1">
                                                <span class="text-danger">{{ json_encode($registro->old_values[$campo] ?? null, JSON_UNESCAPED_UNICODE) }}</span>
                                                →
                                                <span class="text-success">{{ json_encode($registro->new_values[$campo] ?? null, JSON_UNESCAPED_UNICODE) }}</span>
                                            </dd>
                                        @endforeach
                                    </dl>
                                </details>
                            @else
                                <span class="text-secondary">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-4">No hay registros con esos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">
        {{ $lstRegistros->onEachSide(1)->links('pagination::bootstrap-5') }}
    </div>
</section>
@endsection
