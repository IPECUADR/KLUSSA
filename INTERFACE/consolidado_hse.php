<div class="p-4 bg-light mt-5 mb-5">

    <div class="card border-0 shadow-sm rounded-4">

        <div class="card-body bg-light mt-3 mb-4 rounded-4">

            <!-- BANNER -->
            <div class="card border-0 shadow-sm rounded-4 mb-4" id="bnn_int">
                <div class="card-body text-white py-4 px-4">

                    <div class="col-md-12">
                        <h4 class="fw-semibold mb-1">
                            CONSOLIDADO GENERAL HSE
                        </h4>

                        <small class="text-white-50">
                            Consulta y descarga mensual de indicadores ambientales
                        </small>
                    </div>

                </div>
            </div>

            <!-- FILTROS -->
            <div class="card shadow rounded-4 p-3 mb-3 border-0">

                <div class="row g-3 align-items-end">

                    <!-- AÑO -->
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label
                            for="fil_anio_consolidado"
                            class="form-label small fw-semibold text-muted">
                            AÑO
                        </label>

                        <select
                            id="fil_anio_consolidado"
                            class="form-select form-select-sm rounded-pill">
                            <option value="">
                                SELECCIONE EL AÑO
                            </option>
                        </select>
                    </div>

                    <!-- MES -->
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label
                            for="fil_mes_consolidado"
                            class="form-label small fw-semibold text-muted">
                            MES
                        </label>

                        <select
                            id="fil_mes_consolidado"
                            class="form-select form-select-sm rounded-pill">
                            <option value="">
                                SELECCIONE EL MES
                            </option>
                        </select>
                    </div>

                    <!-- PROYECTO -->
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label
                            for="fil_proyecto_consolidado"
                            class="form-label small fw-semibold text-muted">
                            PROYECTO
                        </label>

                        <select
                            id="fil_proyecto_consolidado"
                            class="form-select form-select-sm rounded-pill">
                            <option value="">
                                TODOS LOS PROYECTOS
                            </option>
                        </select>
                    </div>

                    <!-- CONSULTAR -->
                    <div class="col-12 col-sm-6 col-lg-2 d-grid">
                        <button
                            type="button"
                            id="btn_consultar_consolidado"
                            class="btn btn-sm btn-dark rounded-pill">
                            <i class="fas fa-search me-1"></i>
                            Consultar
                        </button>
                    </div>

                    <!-- EXCEL -->
                    <div class="col-12 col-lg-2 d-grid">
                        <button
                            type="button"
                            id="btn_excel_consolidado"
                            class="btn btn-sm btn-outline-success rounded-pill"
                            disabled>
                            <i class="fas fa-file-excel me-1"></i>
                            Descargar Excel
                        </button>
                    </div>

                </div>

            </div>

            <!-- MENSAJE INICIAL -->
            <div
                id="mensaje_inicial_consolidado"
                class="alert alert-info border-0 shadow-sm rounded-4">
                <div class="d-flex align-items-center">

                    <i class="fas fa-info-circle fa-lg me-3"></i>

                    <div>
                        <div class="fw-semibold">
                            Seleccione los filtros para generar la vista previa
                        </div>

                        <small>
                            El Año y el Mes son obligatorios. El Proyecto es opcional.
                        </small>
                    </div>

                </div>
            </div>

            <!-- CONTENIDO DE LA VISTA PREVIA -->
            <div id="contenedor_vista_previa" class="d-none">

                <!-- ENCABEZADO DE RESULTADOS -->
                <div class="card border-0 shadow-sm rounded-4 mb-3">
                    <div class="card-body py-3">

                        <div
                            class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <h6 class="fw-bold mb-1">
                                    <i class="fas fa-chart-bar me-2 text-primary"></i>
                                    Resumen del consolidado
                                </h6>

                                <small
                                    id="descripcion_filtros_consolidado"
                                    class="text-muted">
                                    Período consultado
                                </small>
                            </div>

                            <span
                                id="cantidad_total_registros"
                                class="badge bg-primary rounded-pill px-3 py-2">
                                0 registros
                            </span>
                        </div>

                    </div>
                </div>

                <!-- TARJETAS DE TOTALES -->
                <div
                    id="resumen_totales_consolidado"
                    class="row g-3 mb-4">
                </div>

                <!-- PESTAÑAS DE VISTA PREVIA -->
                <div class="card border-0 shadow-sm rounded-4">

                    <div class="card-header bg-white border-0 pt-3 px-3">

                        <ul
                            class="nav nav-tabs flex-nowrap overflow-auto"
                            id="tabs_consolidado"
                            role="tablist">

                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link active"
                                    id="tab-resumen"
                                    data-bs-toggle="tab"
                                    data-bs-target="#contenido-resumen"
                                    type="button"
                                    role="tab">
                                    Resumen
                                </button>
                            </li>

                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link"
                                    id="tab-residuos-peligrosos"
                                    data-bs-toggle="tab"
                                    data-bs-target="#contenido-residuos-peligrosos"
                                    type="button"
                                    role="tab">
                                    Res. peligrosos
                                </button>
                            </li>

                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link"
                                    id="tab-residuos-no-peligrosos"
                                    data-bs-toggle="tab"
                                    data-bs-target="#contenido-residuos-no-peligrosos"
                                    type="button"
                                    role="tab">
                                    Res. no peligrosos
                                </button>
                            </li>

                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link"
                                    id="tab-agua-sedes"
                                    data-bs-toggle="tab"
                                    data-bs-target="#contenido-agua-sedes"
                                    type="button"
                                    role="tab">
                                    Agua sedes
                                </button>
                            </li>

                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link"
                                    id="tab-agua-pozos"
                                    data-bs-toggle="tab"
                                    data-bs-target="#contenido-agua-pozos"
                                    type="button"
                                    role="tab">
                                    Agua perforación
                                </button>
                            </li>

                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link"
                                    id="tab-energia"
                                    data-bs-toggle="tab"
                                    data-bs-target="#contenido-energia"
                                    type="button"
                                    role="tab">
                                    Energía
                                </button>
                            </li>

                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link"
                                    id="tab-aditivos"
                                    data-bs-toggle="tab"
                                    data-bs-target="#contenido-aditivos"
                                    type="button"
                                    role="tab">
                                    Aditivos
                                </button>
                            </li>

                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link"
                                    id="tab-combustible"
                                    data-bs-toggle="tab"
                                    data-bs-target="#contenido-combustible"
                                    type="button"
                                    role="tab">
                                    Combustible
                                </button>
                            </li>

                        </ul>

                    </div>

                    <!-- CONTENIDO DE LAS PESTAÑAS -->
                    <div class="card-body">

                        <div
                            class="tab-content"
                            id="contenido_tabs_consolidado">

                            <div
                                class="tab-pane fade show active"
                                id="contenido-resumen"
                                role="tabpanel">
                                <div id="tabla_resumen_consolidado">
                                    <div class="text-center text-muted py-5">
                                        No se ha realizado ninguna consulta.
                                    </div>
                                </div>
                            </div>

                            <div
                                class="tab-pane fade"
                                id="contenido-residuos-peligrosos"
                                role="tabpanel">
                                <div id="tabla_residuos_peligrosos"></div>
                            </div>

                            <div
                                class="tab-pane fade"
                                id="contenido-residuos-no-peligrosos"
                                role="tabpanel">
                                <div id="tabla_residuos_no_peligrosos"></div>
                            </div>

                            <div
                                class="tab-pane fade"
                                id="contenido-agua-sedes"
                                role="tabpanel">
                                <div id="tabla_agua_sedes"></div>
                            </div>

                            <div
                                class="tab-pane fade"
                                id="contenido-agua-pozos"
                                role="tabpanel">
                                <div id="tabla_agua_pozos"></div>
                            </div>

                            <div
                                class="tab-pane fade"
                                id="contenido-energia"
                                role="tabpanel">
                                <div id="tabla_energia"></div>
                            </div>

                            <div
                                class="tab-pane fade"
                                id="contenido-aditivos"
                                role="tabpanel">
                                <div id="tabla_aditivos"></div>
                            </div>

                            <div
                                class="tab-pane fade"
                                id="contenido-combustible"
                                role="tabpanel">
                                <div id="tabla_combustible"></div>
                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<script src="../JS/consolidado.hse.fn.js"></script>