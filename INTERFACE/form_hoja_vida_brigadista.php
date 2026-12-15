<!-- Modal: formulario de Hoja de Vida del Brigadista -->
<div
    class="modal fade"
    id="modal_formulario_brigadista"
    tabindex="-1"
    aria-labelledby="titulo_modal_formulario_brigadista"
    aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">

        <div class="modal-content border-0 shadow rounded-4">

            <div class="modal-header border-0 px-4 pt-4">

                <div>
                    <h5
                        class="modal-title fw-bold"
                        id="titulo_modal_formulario_brigadista">
                        Hoja de Vida del Brigadista
                    </h5>

                    <p class="text-muted small mb-0">
                        Formato EC-HSE-F-59
                    </p>
                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Cerrar"></button>

            </div>

            <form id="form_hoja_vida_brigadista">

                <div class="modal-body px-4">


                    <!-- Valores internos -->
                    <input
                        type="hidden"
                        id="form_modo"
                        value="CREAR">

                    <input
                        type="hidden"
                        id="form_expediente_editable"
                        value="1">

                    <input
                        type="hidden"
                        id="form_id_brigadista"
                        value="">

                    <input
                        type="hidden"
                        id="form_numero_version"
                        value="0">

                    <input
                        type="hidden"
                        name="FK_persona"
                        id="form_referencia_persona">

                    <input
                        type="hidden"
                        id="form_tiene_firma"
                        value="0">

                    <!-- I. Identificación del trabajador -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div
                            class="card-header border-0 text-white py-3"
                            style="background-color: #0b2240;">
                            <h6 class="fw-bold mb-0">
                                <i class="fas fa-user me-2"></i>
                                I. IDENTIFICACIÓN DEL TRABAJADOR
                            </h6>
                        </div>

                        <div class="card-body p-4">

                            <div class="row g-3">

                                <div class="col-12 col-md-6">

                                    <label
                                        for="form_nombres_completos"
                                        class="form-label fw-semibold">
                                        1. Nombres y apellidos completos
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control bg-light"
                                        name="nombres_completos"
                                        id="form_nombres_completos"
                                        readonly>

                                </div>

                                <div class="col-12 col-md-6">

                                    <label
                                        for="form_identificacion"
                                        class="form-label fw-semibold">
                                        2. Número de identificación
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control bg-light"
                                        name="identificacion"
                                        id="form_identificacion"
                                        readonly>

                                </div>

                                <div class="col-12 col-md-6">

                                    <label
                                        for="form_area_trabajo"
                                        class="form-label fw-semibold">
                                        3. Área de trabajo
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        class="form-select"
                                        name="FK_area_trabajo"
                                        id="form_area_trabajo"
                                        required>
                                        <option value="">
                                            Seleccione un área
                                        </option>
                                    </select>

                                </div>

                                <div class="col-12 col-md-6">

                                    <label
                                        for="form_cargo_actual"
                                        class="form-label fw-semibold">
                                        4. Cargo actual
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control bg-light"
                                        name="cargo_actual"
                                        id="form_cargo_actual"
                                        readonly>

                                </div>

                                <div class="col-12 col-md-4">

                                    <label
                                        for="form_fecha_ingreso_brigada"
                                        class="form-label fw-semibold">
                                        5. Fecha de ingreso o designación
                                        a la brigada
                                        <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="date"
                                        class="form-control"
                                        name="fecha_ingreso_brigada"
                                        id="form_fecha_ingreso_brigada"
                                        required>

                                </div>

                                <div class="col-12 col-md-4">

                                    <label
                                        for="form_antiguedad_empresa"
                                        class="form-label fw-semibold">
                                        6. Antigüedad en la empresa
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        class="form-select"
                                        name="antiguedad_empresa"
                                        id="form_antiguedad_empresa"
                                        required>
                                        <option value="">
                                            Seleccione
                                        </option>

                                        <option value="Menos de 1 año">
                                            Menos de 1 año
                                        </option>

                                        <option value="1 a 3 años">
                                            1 a 3 años
                                        </option>

                                        <option value="Más de 3 años">
                                            Más de 3 años
                                        </option>
                                    </select>

                                </div>

                                <div class="col-12 col-md-4">

                                    <label
                                        for="form_telefono_contacto"
                                        class="form-label fw-semibold">
                                        7. Teléfono de contacto
                                        <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="telefono_contacto"
                                        id="form_telefono_contacto"
                                        maxlength="15"
                                        inputmode="numeric"
                                        autocomplete="tel"
                                        placeholder="Ingrese de 7 a 15 dígitos"
                                        required>

                                    <div class="form-text">
                                        Puede corregir el teléfono sugerido desde Roles.
                                    </div>

                                </div>

                            </div>

                            <div
                                class="alert mt-4 mb-0"
                                id="form_estado_firma"
                                role="alert">
                            </div>

                        </div>

                    </div>

                    <!-- II. Contacto de emergencia -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div
                            class="card-header border-0 text-white py-3"
                            style="background-color: #0b2240;">
                            <h6 class="fw-bold mb-0">
                                <i class="fas fa-phone me-2"></i>
                                II. CONTACTO DE EMERGENCIA
                            </h6>
                        </div>

                        <div class="card-body p-4">

                            <div class="row g-3">

                                <div class="col-12">

                                    <label
                                        for="form_em_nombre_contacto"
                                        class="form-label fw-semibold">
                                        8. Nombre completo del contacto
                                        <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="em_nombre_contacto"
                                        id="form_em_nombre_contacto"
                                        maxlength="200"
                                        autocomplete="off"
                                        required>

                                </div>

                                <div class="col-12 col-md-6">

                                    <label
                                        for="form_em_parentesco"
                                        class="form-label fw-semibold">
                                        9. Parentesco
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        class="form-select"
                                        name="em_parentesco"
                                        id="form_em_parentesco"
                                        required>
                                        <option value="">
                                            Seleccione
                                        </option>

                                        <option value="Esposo(a)">
                                            Esposo(a)
                                        </option>

                                        <option value="Padre/Madre">
                                            Padre/Madre
                                        </option>

                                        <option value="Hermano(a)">
                                            Hermano(a)
                                        </option>

                                        <option value="Hijo(a)">
                                            Hijo(a)
                                        </option>

                                        <option value="Otro">
                                            Otro
                                        </option>
                                    </select>

                                </div>

                                <div class="col-12 col-md-6">

                                    <label
                                        for="form_em_telefono"
                                        class="form-label fw-semibold">
                                        10. Teléfono de emergencia
                                        <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="em_telefono"
                                        id="form_em_telefono"
                                        maxlength="15"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        required>

                                </div>

                            </div>

                        </div>

                    </div>

                    <!-- III. Información para respuesta a emergencias -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div
                            class="card-header border-0 text-white py-3"
                            style="background-color: #0b2240;">
                            <h6 class="fw-bold mb-0">
                                <i class="fas fa-kit-medical me-2"></i>
                                III. INFORMACIÓN PARA RESPUESTA A EMERGENCIAS
                            </h6>
                        </div>

                        <div class="card-body p-4">

                            <div class="row g-3">

                                <div class="col-12 col-md-6">

                                    <label
                                        for="form_grupo_sanguineo"
                                        class="form-label fw-semibold">
                                        11. Grupo y factor sanguíneo
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        class="form-select"
                                        name="FK_grupo_sanguineo"
                                        id="form_grupo_sanguineo"
                                        required>
                                        <option value="">
                                            Seleccione el grupo sanguíneo
                                        </option>
                                    </select>

                                </div>

                            </div>

                        </div>

                    </div>

                    <!-- IV. Experiencia previa -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div
                            class="card-header border-0 text-white py-3"
                            style="background-color: #0b2240;">
                            <h6 class="fw-bold mb-0">
                                <i class="fas fa-helmet-safety me-2"></i>
                                IV. EXPERIENCIA PREVIA EN BRIGADAS
                            </h6>
                        </div>

                        <div class="card-body p-4">

                            <fieldset>

                                <legend class="form-label fw-semibold fs-6">
                                    12. ¿Ha participado anteriormente en brigadas
                                    de emergencia o grupos de respuesta?
                                    <span class="text-danger">*</span>
                                </legend>

                                <div class="d-flex flex-wrap gap-4">

                                    <div class="form-check">

                                        <input
                                            class="form-check-input"
                                            type="radio"
                                            name="tiene_experiencia"
                                            id="form_tiene_experiencia_si"
                                            value="1"
                                            required>

                                        <label
                                            class="form-check-label"
                                            for="form_tiene_experiencia_si">
                                            Sí
                                        </label>

                                    </div>

                                    <div class="form-check">

                                        <input
                                            class="form-check-input"
                                            type="radio"
                                            name="tiene_experiencia"
                                            id="form_tiene_experiencia_no"
                                            value="0"
                                            required>

                                        <label
                                            class="form-check-label"
                                            for="form_tiene_experiencia_no">
                                            No
                                        </label>

                                    </div>

                                </div>

                            </fieldset>

                            <!-- Campos visibles cuando tiene experiencia -->
                            <div
                                class="mt-4 d-none"
                                id="contenedor_experiencia_previa">

                                <div class="row g-3">

                                    <div class="col-12">

                                        <label
                                            for="form_exp_organizacion"
                                            class="form-label fw-semibold">
                                            13. Última organización o empresa
                                        </label>

                                        <input
                                            type="text"
                                            class="form-control"
                                            name="exp_organizacion"
                                            id="form_exp_organizacion"
                                            maxlength="200"
                                            autocomplete="off"
                                            placeholder="Ingrese el nombre de la organización">

                                    </div>

                                    <div class="col-12">

                                        <label class="form-label fw-semibold">
                                            14. Áreas en las que tiene experiencia
                                            <span class="text-danger">*</span>
                                        </label>

                                        <div
                                            class="row g-2"
                                            id="contenedor_areas_experiencia">
                                            <!-- Opciones cargadas desde la base -->
                                        </div>

                                        <div
                                            class="invalid-feedback d-none"
                                            id="error_areas_experiencia">
                                            Seleccione al menos un área de experiencia.
                                        </div>

                                    </div>

                                    <div
                                        class="col-12 d-none"
                                        id="contenedor_exp_otra">

                                        <label
                                            for="form_exp_areas_otra"
                                            class="form-label fw-semibold">
                                            Especifique otra área de experiencia
                                            <span class="text-danger">*</span>
                                        </label>

                                        <input
                                            type="text"
                                            class="form-control"
                                            name="exp_areas_otra"
                                            id="form_exp_areas_otra"
                                            maxlength="200"
                                            autocomplete="off"
                                            placeholder="Describa el área de experiencia">

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>

                    <!-- V. Rol dentro de la brigada -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div
                            class="card-header border-0 text-white py-3"
                            style="background-color: #0b2240;">
                            <h6 class="fw-bold mb-0">
                                <i class="fas fa-user-shield me-2"></i>
                                V. ROL DENTRO DE LA BRIGADA
                            </h6>
                        </div>

                        <div class="card-body p-4">

                            <div class="row g-3">

                                <div class="col-12">

                                    <label
                                        for="form_rol_brigada"
                                        class="form-label fw-semibold">
                                        15. Rol asignado dentro de la brigada
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        class="form-select"
                                        name="FK_rol_brigada"
                                        id="form_rol_brigada"
                                        required>
                                        <option value="">
                                            Seleccione un rol
                                        </option>
                                    </select>

                                </div>

                                <div
                                    class="col-12 d-none"
                                    id="contenedor_lider_ha_liderado">
                                    <fieldset>

                                        <legend class="form-label fw-semibold fs-6">
                                            16. ¿Ha liderado anteriormente simulacros
                                            o emergencias?
                                            <span class="text-danger">*</span>
                                        </legend>

                                        <div class="d-flex flex-wrap gap-4">

                                            <div class="form-check">

                                                <input
                                                    class="form-check-input"
                                                    type="radio"
                                                    name="lider_ha_liderado"
                                                    id="form_lider_ha_liderado_si"
                                                    value="1">

                                                <label
                                                    class="form-check-label"
                                                    for="form_lider_ha_liderado_si">
                                                    Sí
                                                </label>

                                            </div>

                                            <div class="form-check">

                                                <input
                                                    class="form-check-input"
                                                    type="radio"
                                                    name="lider_ha_liderado"
                                                    id="form_lider_ha_liderado_no"
                                                    value="0">

                                                <label
                                                    class="form-check-label"
                                                    for="form_lider_ha_liderado_no">
                                                    No
                                                </label>

                                            </div>

                                        </div>

                                    </fieldset>

                                </div>

                            </div>

                        </div>

                    </div>

                    <!-- VI. Formación recibida -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div
                            class="card-header border-0 text-white py-3"
                            style="background-color: #0b2240;">
                            <h6 class="fw-bold mb-0">
                                <i class="fas fa-graduation-cap me-2"></i>
                                VI. FORMACIÓN RECIBIDA
                            </h6>
                        </div>

                        <div class="card-body p-4">

                            <div class="row g-3">

                                <div class="col-12">

                                    <label class="form-label fw-semibold">
                                        17. Seleccione la formación recibida
                                        <span class="text-danger">*</span>
                                    </label>

                                    <div
                                        class="row g-2"
                                        id="contenedor_tipos_formacion">
                                        <!-- Opciones cargadas desde la base -->
                                    </div>

                                    <div
                                        class="invalid-feedback d-none"
                                        id="error_tipos_formacion">
                                        Seleccione al menos una opción de formación.
                                    </div>

                                </div>

                                <div
                                    class="col-12 d-none"
                                    id="contenedor_formacion_otra">
                                    <label
                                        for="form_form_recibida_otra"
                                        class="form-label fw-semibold">
                                        Especifique la formación recibida
                                        <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="form_recibida_otra"
                                        id="form_form_recibida_otra"
                                        maxlength="200"
                                        autocomplete="off"
                                        placeholder="Describa la formación recibida">

                                </div>

                            </div>

                        </div>

                    </div>

                    <!-- VII. Protección de datos personales -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div
                            class="card-header border-0 text-white py-3"
                            style="background-color: #0b2240;">
                            <h6 class="fw-bold mb-0">
                                <i class="fas fa-user-lock me-2"></i>
                                VII. PROTECCIÓN DE DATOS PERSONALES
                            </h6>
                        </div>

                        <div class="card-body p-4">

                            <div class="alert alert-light border mb-3">

                                <p class="mb-2">
                                    La información registrada en esta Hoja de Vida
                                    será utilizada para la gestión de la Brigada de
                                    Emergencia Integral y para los procesos internos
                                    relacionados con la respuesta ante emergencias.
                                </p>

                                <p class="mb-0">
                                    El tratamiento de los datos se realizará de acuerdo
                                    con las políticas internas y la normativa aplicable
                                    sobre protección de datos personales.
                                </p>

                            </div>

                            <div class="form-check">

                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="acepta_proteccion_datos"
                                    id="form_acepta_proteccion_datos"
                                    value="1"
                                    required>

                                <label
                                    class="form-check-label fw-semibold"
                                    for="form_acepta_proteccion_datos">
                                    18. Confirmo que he leído y acepto el tratamiento
                                    de los datos registrados en este expediente.
                                    <span class="text-danger">*</span>
                                </label>

                                <div class="invalid-feedback">
                                    Debe aceptar el tratamiento de datos para continuar.
                                </div>

                            </div>

                            <div class="form-text mt-3">
                                La fecha y hora de aceptación serán registradas
                                automáticamente por el servidor.
                            </div>

                        </div>

                    </div>

                    <!-- VIII. Declaración del brigadista -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div
                            class="card-header border-0 text-white py-3"
                            style="background-color: #0b2240;">
                            <h6 class="fw-bold mb-0">
                                <i class="fas fa-file-signature me-2"></i>
                                VIII. DECLARACIÓN DEL BRIGADISTA
                            </h6>
                        </div>

                        <div class="card-body p-4">

                            <div class="alert alert-light border mb-3">

                                <p class="mb-2">
                                    Declaro que la información registrada en esta Hoja
                                    de Vida es verdadera y se encuentra actualizada.
                                </p>

                                <p class="mb-2">
                                    Confirmo que mi participación en la Brigada de
                                    Emergencia Integral es voluntaria.
                                </p>

                                <p class="mb-0">
                                    Me comprometo a participar en las capacitaciones,
                                    simulacros y demás actividades relacionadas con la
                                    preparación y respuesta ante emergencias.
                                </p>

                            </div>

                            <div class="form-check">

                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="acepta_declaracion"
                                    id="form_acepta_declaracion"
                                    value="1"
                                    required>

                                <label
                                    class="form-check-label fw-semibold"
                                    for="form_acepta_declaracion">
                                    19. Confirmo la declaración y mi participación
                                    voluntaria en la Brigada de Emergencia Integral.
                                    <span class="text-danger">*</span>
                                </label>

                                <div class="invalid-feedback">
                                    Debe aceptar la declaración para continuar.
                                </div>

                            </div>

                            <div class="form-text mt-3">
                                La fecha y hora de la declaración serán registradas
                                automáticamente por el servidor.
                            </div>

                        </div>

                    </div>

                    <div
                        class="alert d-none mb-4"
                        id="mensaje_validacion_formulario"
                        role="alert">
                    </div>

                    <!-- IX. Firma del trabajador -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div
                            class="card-header border-0 text-white py-3"
                            style="background-color: #0b2240;">
                            <h6 class="fw-bold mb-0">
                                <i class="fas fa-signature me-2"></i>
                                IX. FIRMA DEL TRABAJADOR
                            </h6>
                        </div>

                        <div class="card-body p-4">

                            <div class="row g-3 align-items-center">

                                <div class="col-12 col-md-7">

                                    <label
                                        for="form_firma_nombre_trabajador"
                                        class="form-label fw-semibold">
                                        20. Nombre completo
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control bg-light"
                                        id="form_firma_nombre_trabajador"
                                        readonly>

                                </div>

                                <div class="col-12 col-md-5">

                                    <label class="form-label fw-semibold">
                                        21. Firma digital
                                    </label>

                                    <div
                                        class="border rounded-4 bg-light p-4 text-center"
                                        id="contenedor_firma_trabajador">
                                        <i
                                            class="fas fa-signature fa-2x
                               text-secondary mb-2"></i>

                                        <div
                                            class="fw-semibold"
                                            id="texto_firma_trabajador">
                                            Firma pendiente de validación
                                        </div>

                                        <small
                                            class="text-muted"
                                            id="detalle_firma_trabajador">
                                            La firma será consultada desde Roles.
                                        </small>

                                    </div>

                                    <input
                                        type="hidden"
                                        id="form_firma_trabajador_disponible"
                                        value="0">

                                </div>

                            </div>

                            <div class="form-text mt-3">
                                La ruta original de la firma no será enviada al navegador.
                                Al guardar, el servidor validará y copiará la firma al
                                almacenamiento histórico del expediente.
                            </div>

                        </div>

                    </div>

                    <!-- X. Validación HSE -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div
                            class="card-header border-0 text-white py-3"
                            style="background-color: #212529;">
                            <h6 class="fw-bold mb-0">
                                <i class="fas fa-shield-halved me-2"></i>
                                X. VALIDACIÓN HSE
                            </h6>
                        </div>

                        <div class="card-body p-4">

                            <div
                                class="alert alert-secondary"
                                id="mensaje_acceso_validacion_hse"
                                role="alert">
                                <i class="fas fa-spinner fa-spin me-1"></i>
                                Verificando al responsable autenticado...
                            </div>

                            <div class="row g-3">

                                <div class="col-12 col-md-6">

                                    <label
                                        for="form_estado_participacion"
                                        class="form-label fw-semibold">
                                        22. Estado de participación
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        class="form-select"
                                        name="FK_estado_participacion"
                                        id="form_estado_participacion"
                                        disabled>
                                        <option value="">
                                            Seleccione un estado
                                        </option>
                                    </select>

                                </div>

                                <div class="col-12 col-md-6">

                                    <label
                                        for="form_responsable_hse"
                                        class="form-label fw-semibold">
                                        23. Responsable HSE
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control bg-light"
                                        id="form_responsable_hse"
                                        value=""
                                        readonly>

                                </div>

                                <div class="col-12">

                                    <label
                                        for="form_observacion_hse"
                                        class="form-label fw-semibold">
                                        Observación HSE
                                    </label>

                                    <textarea
                                        class="form-control"
                                        name="observacion_hse"
                                        id="form_observacion_hse"
                                        rows="3"
                                        maxlength="500"
                                        disabled
                                        placeholder="Ingrese una observación"></textarea>

                                    <div class="form-text">
                                        La observación será obligatoria cuando el estado
                                        seleccionado sea No aprobado.
                                    </div>

                                </div>

                                <div class="col-12">

                                    <label class="form-label fw-semibold">
                                        24. Firma digital HSE
                                    </label>

                                    <div
                                        class="border rounded-4 bg-light p-4 text-center"
                                        id="contenedor_firma_hse">
                                        <i
                                            class="fas fa-signature fa-2x text-secondary mb-2"></i>

                                        <div
                                            class="fw-semibold"
                                            id="texto_firma_hse">
                                            Verificando firma HSE
                                        </div>

                                        <small
                                            class="text-muted"
                                            id="detalle_firma_hse">
                                            La firma será consultada desde Roles.
                                        </small>

                                    </div>

                                    <input
                                        type="hidden"
                                        id="form_firma_hse_disponible"
                                        value="0">

                                    <input
                                        type="hidden"
                                        id="form_puede_validar_hse"
                                        value="0">

                                    <input
                                        type="hidden"
                                        id="form_acceso_tecnico_hse"
                                        value="0">

                                </div>

                            </div>

                        </div>

                    </div>


                    <!-- Resumen previo al guardado -->
                    <div class="alert alert-info mb-0" role="alert">

                        <div class="d-flex align-items-start">

                            <i class="fas fa-circle-info me-2 mt-1"></i>

                            <div>
                                <div class="fw-semibold mb-1">
                                    Formulario previo al guardado
                                </div>

                                <div>
                                    Al continuar, el sistema validará todas las secciones
                                    y realizará una prueba transaccional antes de habilitar
                                    el guardado definitivo.
                                </div>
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
                        class="btn btn-primary rounded-pill px-4"
                        id="btn_siguiente_formulario_brigadista">
                        <i class="fas fa-circle-check me-1"></i>
                        Validar formulario
                    </button>

                    <button
                        type="button"
                        class="btn btn-success rounded-pill px-4 d-none"
                        id="btn_guardar_borrador_brigadista">
                        <i class="fas fa-floppy-disk me-1"></i>
                        Guardar expediente
                    </button>

                    <button
                        type="button"
                        class="btn btn-outline-danger rounded-pill px-4 d-none"
                        id="btn_anular_expediente_brigadista">
                        <i class="fas fa-ban me-1"></i>
                        Anular expediente
                    </button>


                    <button
                        type="button"
                        class="btn btn-info rounded-pill px-4 d-none"
                        id="btn_crear_nueva_version_brigadista">
                        <i class="fas fa-code-branch me-1"></i>
                        Crear nueva versión
                    </button>

                </div>

            </form>

        </div>

    </div>
</div>


<!-- Modal compacto: historiales del brigadista -->
<div
    class="modal fade"
    id="modal_historial_brigadista"
    tabindex="-1"
    aria-labelledby="titulo_modal_historial_brigadista"
    aria-hidden="true">
    <div
        class="modal-dialog modal-lg
               modal-dialog-centered
               modal-dialog-scrollable">
        <div class="modal-content border-0 shadow rounded-4">

            <div class="modal-header border-0 px-4 pt-4">
                <div>
                    <h5
                        class="modal-title fw-bold"
                        id="titulo_modal_historial_brigadista">
                        Historial del brigadista
                    </h5>

                    <small
                        class="text-muted"
                        id="subtitulo_modal_historial_brigadista">
                        Versiones y estado operativo
                    </small>
                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Cerrar"></button>
            </div>

            <div class="modal-body px-4">

                <ul
                    class="nav nav-tabs mb-3"
                    id="pestanas_historial_brigadista"
                    role="tablist">
                    <li
                        class="nav-item"
                        role="presentation">
                        <button
                            class="nav-link active"
                            id="tab_versiones_brigadista"
                            data-bs-toggle="tab"
                            data-bs-target="#panel_versiones_brigadista"
                            type="button"
                            role="tab"
                            aria-controls="panel_versiones_brigadista"
                            aria-selected="true">
                            <i class="fas fa-code-branch me-1"></i>
                            Versiones

                            <span
                                class="badge bg-primary ms-1"
                                id="total_historial_versiones_modal">
                                0
                            </span>
                        </button>
                    </li>

                    <li
                        class="nav-item"
                        role="presentation">
                        <button
                            class="nav-link"
                            id="tab_operativo_brigadista"
                            data-bs-toggle="tab"
                            data-bs-target="#panel_operativo_brigadista"
                            type="button"
                            role="tab"
                            aria-controls="panel_operativo_brigadista"
                            aria-selected="false">
                            <i class="fas fa-user-shield me-1"></i>
                            Estado operativo

                            <span
                                class="badge bg-secondary ms-1"
                                id="total_historial_operativo_modal">
                                0
                            </span>
                        </button>
                    </li>
                </ul>

                <div
                    class="tab-content"
                    id="contenido_historial_brigadista">
                    <div
                        class="tab-pane fade show active"
                        id="panel_versiones_brigadista"
                        role="tabpanel"
                        aria-labelledby="tab_versiones_brigadista">
                        <div
                            class="list-group list-group-flush"
                            id="lista_versiones_modal"></div>
                    </div>

                    <div
                        class="tab-pane fade"
                        id="panel_operativo_brigadista"
                        role="tabpanel"
                        aria-labelledby="tab_operativo_brigadista">
                        <div
                            class="list-group list-group-flush"
                            id="lista_operativo_modal"></div>
                    </div>
                </div>

            </div>

            <div class="modal-footer border-0 px-4 pb-4">
                <button
                    type="button"
                    class="btn btn-light border rounded-pill px-4"
                    data-bs-dismiss="modal">
                    Cerrar
                </button>
            </div>

        </div>
    </div>
</div>

<!-- Modal: previsualización del PDF del brigadista -->
<div
    class="modal fade"
    id="modal_pdf_brigadista"
    tabindex="-1"
    aria-labelledby="titulo_modal_pdf_brigadista"
    aria-hidden="true">
    <div
        class="modal-dialog modal-xl
               modal-dialog-centered">
        <div
            class="modal-content border-0 shadow rounded-4"
            style="height: calc(100vh - 3rem);">

            <div class="modal-header border-0 px-4 pt-3 pb-2">
                <div>
                    <h5
                        class="modal-title fw-bold"
                        id="titulo_modal_pdf_brigadista">
                        Hoja de Vida del Brigadista
                    </h5>

                    <small
                        class="text-muted"
                        id="subtitulo_modal_pdf_brigadista">
                        Vista previa del documento
                    </small>
                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Cerrar">
                </button>
            </div>

            <div
                class="modal-body px-3 py-2
                       d-flex flex-column"
                style="min-height: 0;">

                <div
                    class="alert alert-light border
                           py-2 px-3 mb-2"
                    id="mensaje_carga_pdf_brigadista">
                    <i class="fas fa-spinner fa-spin me-1"></i>
                    Preparando la vista previa del documento...
                </div>

                <iframe
                    id="visor_pdf_brigadista"
                    title="Vista previa de la Hoja de Vida del Brigadista"
                    class="w-100 flex-grow-1 border rounded-3"
                    style="min-height: 0; background-color: #f3f4f6;"
                    src="about:blank">
                </iframe>
            </div>

            <div class="modal-footer border-0 px-4 py-3">
                <button
                    type="button"
                    class="btn btn-light border rounded-pill px-4"
                    data-bs-dismiss="modal">
                    Cerrar
                </button>

                <a
                    href="#"
                    class="btn rounded-pill px-4 text-white"
                    id="btn_descargar_pdf_brigadista"
                    target="_blank"
                    rel="noopener"
                    style="background-color: #e87924;">
                    <i class="fas fa-file-arrow-down me-1"></i>
                    Descargar PDF
                </a>
            </div>

        </div>
    </div>
</div>