<div class="p-4 bg-light mt-5 mb-5">

    <div class="card border-0 shadow-sm rounded-4">

        <div class="card-body">

            <!-- Encabezado -->
            <div
                class="card border-0 shadow-sm rounded-4 mb-4"
                id="bnn_int">
                <div class="card-body text-white py-4 px-4">

                    <div
                        class="d-flex justify-content-between
                               align-items-center flex-wrap gap-3">
                        <div>
                            <h4 class="fw-semibold mb-1">
                                HOJA DE VIDA DEL BRIGADISTA
                            </h4>

                            <p class="mb-0 small">
                                Gestión de expedientes de la Brigada de
                                Emergencia Integral
                            </p>
                        </div>

                        <span
                            class="badge bg-light text-dark
                                   rounded-pill px-3 py-2">
                            EC-HSE-F-59
                        </span>
                    </div>

                </div>
            </div>

            <!-- Filtros -->
            <div
                class="card border-0 shadow-sm rounded-4 p-3 mb-4">
                <div class="row g-2 align-items-center">

                    <div class="col-12 col-md-6 col-xl-3">

                        <div class="input-group input-group-sm">

                            <span
                                class="input-group-text bg-white
                                       border-end-0 rounded-start-pill">
                                <i
                                    class="fas fa-search text-primary"></i>
                            </span>

                            <input
                                type="text"
                                class="form-control border-start-0
                                       rounded-end-pill"
                                id="fil_brigadista_busqueda"
                                placeholder="Cédula o nombre"
                                autocomplete="off">

                        </div>

                    </div>

                    <div class="col-12 col-md-6 col-xl-3">

                        <select
                            class="form-select form-select-sm
                                   rounded-pill"
                            id="fil_brigadista_area">
                            <option value="">
                                TODAS LAS ÁREAS
                            </option>
                        </select>

                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <select
                            class="form-select form-select-sm rounded-pill"
                            id="fil_brigadista_rol"
                            aria-label="Filtrar por rol">
                            <option value="">
                                TODOS LOS ROLES
                            </option>
                        </select>
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">

                        <select
                            class="form-select form-select-sm
                                   rounded-pill"
                            id="fil_brigadista_expediente">
                            <option value="">
                                ESTADO DEL EXPEDIENTE
                            </option>
                        </select>

                    </div>

                    <div class="col-12 col-md-6 col-xl-3">

                        <select
                            class="form-select form-select-sm
                                   rounded-pill"
                            id="fil_brigadista_participacion">
                            <option value="">
                                ESTADO DE PARTICIPACIÓN
                            </option>
                        </select>

                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <select
                            class="form-select form-select-sm rounded-pill"
                            id="fil_brigadista_operativo"
                            aria-label="Filtrar por estado operativo">
                            <option value="">
                                TODOS LOS ESTADOS OPERATIVOS
                            </option>
                            <option value="ACTIVO">
                                ACTIVO
                            </option>
                            <option value="PASIVO">
                                PASIVO
                            </option>
                            <option value="SIN_ESTADO">
                                SIN ESTADO
                            </option>
                        </select>
                    </div>

                    <div class="col-12 col-md-6 col-xl-2 d-grid">

                        <button
                            type="button"
                            class="btn btn-sm btn-dark rounded-pill"
                            id="btn_filtrar_brigadistas">
                            <i class="fas fa-filter"></i>
                            Filtrar
                        </button>

                    </div>

                    <div class="col-12 col-md-6 col-xl-2 d-grid">
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-secondary rounded-pill"
                            id="btn_limpiar_filtros_brigadistas">
                            <i class="fas fa-eraser me-1"></i>
                            Limpiar filtros
                        </button>
                    </div>

                    <div class="col-12 col-md-6 col-xl-2 d-grid">

                        <button
                            type="button"
                            class="btn btn-sm btn-primary rounded-pill"
                            id="btn_nuevo_brigadista">
                            <i class="fas fa-user-plus me-1"></i>
                            Nuevo registro
                        </button>

                    </div>

                </div>
            </div>

            <!-- Resumen -->
            <div class="row g-3 mb-4">

                <div class="col-12 col-sm-6 col-xl-3">
                    <div
                        class="card h-100 border-0 shadow-sm
                               rounded-4">
                        <div class="card-body">

                            <div
                                class="d-flex justify-content-between
                                       align-items-center">
                                <div>
                                    <small class="text-muted">
                                        Total de expedientes
                                    </small>

                                    <h4
                                        class="fw-bold mb-0"
                                        id="total_brigadistas">
                                        0
                                    </h4>
                                </div>

                                <i
                                    class="fas fa-users fa-2x
                                           text-primary"></i>
                            </div>

                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div
                        class="card h-100 border-0 shadow-sm
                               rounded-4">
                        <div class="card-body">

                            <div
                                class="d-flex justify-content-between
                                       align-items-center">
                                <div>
                                    <small class="text-muted">
                                        Pendientes
                                    </small>

                                    <h4
                                        class="fw-bold mb-0"
                                        id="total_brigadistas_pendientes">
                                        0
                                    </h4>
                                </div>

                                <i
                                    class="fas fa-clock fa-2x
                                           text-warning"></i>
                            </div>

                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div
                        class="card h-100 border-0 shadow-sm
                               rounded-4">
                        <div class="card-body">

                            <div
                                class="d-flex justify-content-between
                                       align-items-center">
                                <div>
                                    <small class="text-muted">
                                        Aprobados
                                    </small>

                                    <h4
                                        class="fw-bold mb-0"
                                        id="total_brigadistas_aprobados">
                                        0
                                    </h4>
                                </div>

                                <i
                                    class="fas fa-check-circle fa-2x
                                           text-success"></i>
                            </div>

                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div
                        class="card h-100 border-0 shadow-sm
                               rounded-4">
                        <div class="card-body">

                            <div
                                class="d-flex justify-content-between
                                       align-items-center">
                                <div>
                                    <small class="text-muted">
                                        No aprobados
                                    </small>

                                    <h4
                                        class="fw-bold mb-0"
                                        id="total_brigadistas_no_aprobados">
                                        0
                                    </h4>
                                </div>

                                <i
                                    class="fas fa-times-circle fa-2x
                                           text-danger"></i>
                            </div>

                        </div>
                    </div>
                </div>

            </div>

            <!-- Tabla de expedientes -->
            <div
                class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div
                    class="card-header bg-white border-0
                           px-4 py-3">
                    <div
                        class="d-flex justify-content-between
                               align-items-center flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold mb-1">
                                Expedientes registrados
                            </h6>

                            <small class="text-muted">
                                Versiones actuales de los brigadistas
                            </small>
                        </div>

                        <span
                            class="badge bg-primary rounded-pill"
                            id="badge_total_brigadistas">
                            0 registros
                        </span>
                    </div>
                </div>

                <div class="table-responsive">

                    <table
                        class="table table-hover align-middle mb-0"
                        id="tabla_brigadistas">
                        <thead class="table-dark">
                            <tr>
                                <th class="px-3 py-3">
                                    N.°
                                </th>

                                <th class="px-3 py-3">
                                    Identificación
                                </th>

                                <th class="px-3 py-3">
                                    Colaborador
                                </th>

                                <th class="px-3 py-3">
                                    Área
                                </th>

                                <th class="px-3 py-3">
                                    Rol
                                </th>

                                <th class="px-3 py-3 text-center">
                                    Versión
                                </th>

                                <th class="px-3 py-3">
                                    Expediente
                                </th>

                                <th class="px-3 py-3">
                                    Participación
                                </th>

                                <th class="px-3 py-3">
                                    Fecha
                                </th>

                                <th class="px-3 py-3 text-center">
                                    Opciones
                                </th>
                            </tr>
                        </thead>

                        <tbody id="contenido_tabla_brigadistas">

                            <tr>
                                <td
                                    colspan="10"
                                    class="text-center text-muted py-5">
                                    <i
                                        class="fas fa-inbox
                                               fa-2x mb-3"></i>

                                    <div class="fw-semibold">
                                        No existen registros cargados
                                    </div>

                                    <small>
                                        La información se mostrará aquí
                                        cuando se conecte el servicio.
                                    </small>
                                </td>
                            </tr>

                        </tbody>
                    </table>

                </div>
            </div>

        </div>

    </div>

</div>
<!-- Modal: buscar colaborador -->
<div
    class="modal fade"
    id="modal_buscar_colaborador"
    tabindex="-1"
    aria-labelledby="titulo_modal_buscar_colaborador"
    aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">

        <div class="modal-content border-0 shadow rounded-4">

            <div class="modal-header border-0 px-4 pt-4">

                <div>
                    <h5
                        class="modal-title fw-bold"
                        id="titulo_modal_buscar_colaborador">
                        Nuevo registro de brigadista
                    </h5>

                    <p class="text-muted small mb-0">
                        Busque al colaborador mediante su número
                        de identificación.
                    </p>
                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Cerrar"></button>

            </div>

            <div class="modal-body px-4 pb-4">

                <!-- Buscador por cédula -->
                <div class="card border-0 bg-light rounded-4 mb-4">

                    <div class="card-body">

                        <label
                            for="buscar_colaborador_identificacion"
                            class="form-label fw-semibold">
                            Número de identificación
                        </label>

                        <div class="input-group">

                            <span class="input-group-text bg-white">
                                <i class="fas fa-id-card text-primary"></i>
                            </span>

                            <input
                                type="text"
                                class="form-control"
                                id="buscar_colaborador_identificacion"
                                maxlength="10"
                                inputmode="numeric"
                                autocomplete="off"
                                placeholder="Ingrese los 10 dígitos">

                            <button
                                type="button"
                                class="btn btn-primary px-4"
                                id="btn_buscar_colaborador_roles">
                                <i class="fas fa-search me-1"></i>
                                Buscar
                            </button>

                        </div>

                        <div class="form-text">
                            La información será consultada en la
                            base de Roles.
                        </div>

                    </div>

                </div>

                <!-- Mensajes controlados -->
                <div
                    id="mensaje_busqueda_colaborador"
                    class="d-none"
                    role="alert"></div>

                <!-- Resultado de la búsqueda -->
                <div
                    class="card border-0 shadow-sm rounded-4 d-none"
                    id="resultado_busqueda_colaborador">
                    <div class="card-body p-4">

                        <div
                            class="d-flex justify-content-between
                                   align-items-start flex-wrap gap-2 mb-4">
                            <div>
                                <h6 class="fw-bold mb-1">
                                    Colaborador encontrado
                                </h6>

                                <small class="text-muted">
                                    Información consultada desde Roles
                                </small>
                            </div>

                            <span
                                class="badge rounded-pill"
                                id="badge_firma_colaborador">
                            </span>
                        </div>

                        <!-- Valores internos -->
                        <input
                            type="hidden"
                            id="buscar_referencia_persona">

                        <input
                            type="hidden"
                            id="buscar_tiene_firma"
                            value="0">

                        <div class="row g-3">

                            <div class="col-12 col-md-6">

                                <label class="form-label small fw-semibold">
                                    Identificación
                                </label>

                                <input
                                    type="text"
                                    class="form-control bg-light"
                                    id="buscar_resultado_identificacion"
                                    readonly>

                            </div>

                            <div class="col-12 col-md-6">

                                <label class="form-label small fw-semibold">
                                    Nombres completos
                                </label>

                                <input
                                    type="text"
                                    class="form-control bg-light"
                                    id="buscar_resultado_nombres"
                                    readonly>

                            </div>

                            <div class="col-12 col-md-6">

                                <label class="form-label small fw-semibold">
                                    Cargo
                                </label>

                                <input
                                    type="text"
                                    class="form-control bg-light"
                                    id="buscar_resultado_cargo"
                                    readonly>

                            </div>

                            <div class="col-12 col-md-6">

                                <label class="form-label small fw-semibold">
                                    Teléfono
                                </label>

                                <input
                                    type="text"
                                    class="form-control bg-light"
                                    id="buscar_resultado_telefono"
                                    readonly>

                            </div>

                        </div>

                        <!-- Información del expediente actual -->
                        <div
                            class="alert alert-info mt-4 mb-0 d-none"
                            id="mensaje_expediente_actual">
                        </div>

                    </div>
                </div>

            </div>

            <div class="modal-footer border-0 px-4 pb-4">

                <button
                    type="button"
                    class="btn btn-light border rounded-pill px-4"
                    data-bs-dismiss="modal">
                    Cancelar
                </button>

                <button
                    type="button"
                    class="btn btn-success rounded-pill px-4 d-none"
                    id="btn_continuar_nuevo_brigadista">
                    <i class="fas fa-arrow-right me-1"></i>
                    Continuar
                </button>

                <button
                    type="button"
                    class="btn btn-primary rounded-pill px-4 d-none"
                    id="btn_abrir_expediente_actual">
                    <i class="fas fa-folder-open me-1"></i>
                    Abrir expediente
                </button>

            </div>

        </div>

    </div>
</div>

<?php
require_once(
    __DIR__ . '/form_hoja_vida_brigadista.php'
);
?>

<script src="../JS/hoja.vida.brigadista.fn.js"></script>