<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once('../CONFIG/sys.res.con.php');

if (
    !defined('CONSOLIDADO_HSE_RETORNAR_DATOS') ||
    CONSOLIDADO_HSE_RETORNAR_DATOS !== true
) {
    header('Content-Type: application/json; charset=utf-8');
}

if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    echo json_encode(
        array(
            'err' => true,
            'status' => 'error',
            'mensaje' => 'La sesión no es válida.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($con);
    exit;
}

$anio = filter_input(
    INPUT_POST,
    'anio',
    FILTER_VALIDATE_INT
);

$mes = filter_input(
    INPUT_POST,
    'mes',
    FILTER_VALIDATE_INT
);

$proyecto = $_POST['proyecto'] ?? '';

if (!$anio || $anio < 2024 || $anio > 2100) {
    echo json_encode(
        array(
            'err' => true,
            'status' => 'warning',
            'mensaje' => 'El año seleccionado no es válido.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($con);
    exit;
}

if ($mes === false || $mes < 0 || $mes > 12) {
    echo json_encode(
        array(
            'err' => true,
            'status' => 'warning',
            'mensaje' => 'El mes seleccionado no es válido.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($con);
    exit;
}

$idProyecto = null;
$nombreProyecto = 'TODOS LOS PROYECTOS';

if ($proyecto !== '') {
    $idProyecto = filter_var(
        $proyecto,
        FILTER_VALIDATE_INT
    );

    if (!$idProyecto || $idProyecto <= 0) {
        echo json_encode(
            array(
                'err' => true,
                'status' => 'warning',
                'mensaje' => 'El proyecto seleccionado no es válido.'
            ),
            JSON_UNESCAPED_UNICODE
        );

        mysqli_close($con);
        exit;
    }

    $queryProyecto = "
        SELECT proyecto
        FROM proyectos
        WHERE PK_pro = ?
        LIMIT 1
    ";

    $stmtProyecto = mysqli_prepare(
        $con,
        $queryProyecto
    );

    if (!$stmtProyecto) {
        echo json_encode(
            array(
                'err' => true,
                'status' => 'error',
                'mensaje' => 'No fue posible verificar el proyecto.'
            ),
            JSON_UNESCAPED_UNICODE
        );

        mysqli_close($con);
        exit;
    }

    mysqli_stmt_bind_param(
        $stmtProyecto,
        'i',
        $idProyecto
    );

    mysqli_stmt_execute($stmtProyecto);

    mysqli_stmt_bind_result(
        $stmtProyecto,
        $nombreProyectoEncontrado
    );

    $proyectoExiste = mysqli_stmt_fetch(
        $stmtProyecto
    );

    mysqli_stmt_close($stmtProyecto);

    if (!$proyectoExiste) {
        echo json_encode(
            array(
                'err' => true,
                'status' => 'warning',
                'mensaje' => 'El proyecto seleccionado no existe.'
            ),
            JSON_UNESCAPED_UNICODE
        );

        mysqli_close($con);
        exit;
    }

    $nombreProyecto = $nombreProyectoEncontrado;
}

if ($mes === 0) {

    $nombreMes = 'TODO EL AÑO';
} else {

    $queryMes = "
        SELECT mes_res
        FROM mes
        WHERE PK_mes = ?
        LIMIT 1
    ";

    $stmtMes = mysqli_prepare(
        $con,
        $queryMes
    );

    if (!$stmtMes) {
        echo json_encode(
            array(
                'err' => true,
                'status' => 'error',
                'mensaje' => 'No fue posible verificar el mes.'
            ),
            JSON_UNESCAPED_UNICODE
        );

        mysqli_close($con);
        exit;
    }

    mysqli_stmt_bind_param(
        $stmtMes,
        'i',
        $mes
    );

    mysqli_stmt_execute($stmtMes);

    mysqli_stmt_bind_result(
        $stmtMes,
        $nombreMes
    );

    $mesExiste = mysqli_stmt_fetch(
        $stmtMes
    );

    mysqli_stmt_close($stmtMes);

    if (!$mesExiste) {
        echo json_encode(
            array(
                'err' => true,
                'status' => 'warning',
                'mensaje' => 'El mes seleccionado no existe.'
            ),
            JSON_UNESCAPED_UNICODE
        );

        mysqli_close($con);
        exit;
    }
}


$aguaSedes = array();

$totalesAguaSedes = array(
    'metros_cubicos' => 0,
    'litros' => 0
);

$queryAguaSedes = "
    SELECT
        c_agua_ag.PK_ca_ag AS id,
        c_agua_ag.fc_in_ca_ag AS fecha_inicio,
        c_agua_ag.fc_crt_ca_ag AS fecha_corte,
        mes.mes_res AS mes,
        proyectos.proyecto AS proyecto,
        c_agua_ag.cm_m_c AS metros_cubicos,
        c_agua_ag.cm_lit AS litros,
        c_agua_ag.user_reg AS responsable
    FROM c_agua_ag
    INNER JOIN mes
        ON mes.PK_mes = c_agua_ag.FK_mes
    INNER JOIN proyectos
        ON proyectos.PK_pro = c_agua_ag.FK_ag
    WHERE
        YEAR(c_agua_ag.fc_crt_ca_ag) = ?
";

if ($mes !== 0) {
    $queryAguaSedes .= "
        AND c_agua_ag.FK_mes = ?
    ";
}

if ($idProyecto !== null) {
    $queryAguaSedes .= "
        AND c_agua_ag.FK_ag = ?
    ";
}

$queryAguaSedes .= "
    ORDER BY
        c_agua_ag.fc_in_ca_ag ASC,
        proyectos.proyecto ASC,
        c_agua_ag.PK_ca_ag ASC
";

$stmtAguaSedes = mysqli_prepare(
    $con,
    $queryAguaSedes
);

if (!$stmtAguaSedes) {
    echo json_encode(
        array(
            'err' => true,
            'status' => 'error',
            'mensaje' =>
            'No fue posible preparar la consulta de Agua Sedes.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($con);
    exit;
}

if ($mes !== 0 && $idProyecto !== null) {

    mysqli_stmt_bind_param(
        $stmtAguaSedes,
        'iii',
        $anio,
        $mes,
        $idProyecto
    );
} elseif ($mes !== 0) {

    mysqli_stmt_bind_param(
        $stmtAguaSedes,
        'ii',
        $anio,
        $mes
    );
} elseif ($idProyecto !== null) {

    mysqli_stmt_bind_param(
        $stmtAguaSedes,
        'ii',
        $anio,
        $idProyecto
    );
} else {

    mysqli_stmt_bind_param(
        $stmtAguaSedes,
        'i',
        $anio
    );
}

mysqli_stmt_execute($stmtAguaSedes);

$resultadoAguaSedes = mysqli_stmt_get_result(
    $stmtAguaSedes
);

while (
    $registroAguaSedes =
    mysqli_fetch_assoc($resultadoAguaSedes)
) {
    $metrosCubicos = (float) (
        $registroAguaSedes['metros_cubicos'] ?? 0
    );

    $litros = (float) (
        $registroAguaSedes['litros'] ?? 0
    );

    $totalesAguaSedes['metros_cubicos'] +=
        $metrosCubicos;

    $totalesAguaSedes['litros'] +=
        $litros;

    $aguaSedes[] = array(
        'id' => $registroAguaSedes['id'],
        'fecha_inicio' =>
        $registroAguaSedes['fecha_inicio'],
        'fecha_corte' =>
        $registroAguaSedes['fecha_corte'],
        'mes' =>
        trim($registroAguaSedes['mes']),
        'proyecto' =>
        $registroAguaSedes['proyecto'],
        'metros_cubicos' => $metrosCubicos,
        'litros' => $litros,
        'responsable' =>
        $registroAguaSedes['responsable']
    );
}

mysqli_stmt_close($stmtAguaSedes);

$totalesAguaSedes['metros_cubicos'] = round(
    $totalesAguaSedes['metros_cubicos'],
    2
);

$totalesAguaSedes['litros'] = round(
    $totalesAguaSedes['litros'],
    2
);

$aguaPozos = array();

$totalesAguaPozos = array(
    'metros_cubicos' => 0,
    'litros' => 0
);

$queryAguaPozos = "
    SELECT
        c_ag_posos.PK_c_ag_ps AS id,
        c_ag_posos.fc_in_p_c_ag_ps AS fecha_inicio,
        c_ag_posos.fc_fn_p_c_ag_ps AS fecha_final,
        mes.mes_res AS mes,
        maquina.serie_maquina AS maquina,
        c_ag_posos.plataforma_c_ag_ps AS plataforma,
        c_ag_posos.pozo_c_ag_ps AS pozo,
        c_ag_posos.t_d_md_in AS dia_inicial,
        c_ag_posos.t_d_md_fn AS dia_final,
        c_ag_posos.t_n_md_in AS noche_inicial,
        c_ag_posos.t_n_md_fn AS noche_final,
        c_ag_posos.cm_t_gl_c_ag_ps AS metros_cubicos,
        c_ag_posos.cm_t_li_c_ag_ps AS litros,
        proyectos.proyecto AS proyecto,
        c_ag_posos.user_rp_ca_ag_ps AS responsable,
        c_ag_posos.comts_c_ag_pz AS comentario
    FROM c_ag_posos
    INNER JOIN mes
        ON mes.PK_mes = c_ag_posos.FK_mes
    INNER JOIN maquina
        ON maquina.PK_maquina = c_ag_posos.FK_maquina
    INNER JOIN proyectos
        ON proyectos.PK_pro = c_ag_posos.FK_pro
    WHERE
        YEAR(c_ag_posos.fc_fn_p_c_ag_ps) = ?
";

if ($mes !== 0) {
    $queryAguaPozos .= "
        AND c_ag_posos.FK_mes = ?
    ";
}

if ($idProyecto !== null) {
    $queryAguaPozos .= "
        AND c_ag_posos.FK_pro = ?
    ";
}

$queryAguaPozos .= "
    ORDER BY
        c_ag_posos.fc_in_p_c_ag_ps ASC,
        proyectos.proyecto ASC,
        c_ag_posos.PK_c_ag_ps ASC
";

$stmtAguaPozos = mysqli_prepare(
    $con,
    $queryAguaPozos
);

if (!$stmtAguaPozos) {
    echo json_encode(
        array(
            'err' => true,
            'status' => 'error',
            'mensaje' =>
            'No fue posible preparar la consulta de Agua Pozos.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($con);
    exit;
}

if ($mes !== 0 && $idProyecto !== null) {

    mysqli_stmt_bind_param(
        $stmtAguaPozos,
        'iii',
        $anio,
        $mes,
        $idProyecto
    );
} elseif ($mes !== 0) {

    mysqli_stmt_bind_param(
        $stmtAguaPozos,
        'ii',
        $anio,
        $mes
    );
} elseif ($idProyecto !== null) {

    mysqli_stmt_bind_param(
        $stmtAguaPozos,
        'ii',
        $anio,
        $idProyecto
    );
} else {

    mysqli_stmt_bind_param(
        $stmtAguaPozos,
        'i',
        $anio
    );
}

mysqli_stmt_execute($stmtAguaPozos);

$resultadoAguaPozos = mysqli_stmt_get_result(
    $stmtAguaPozos
);

while (
    $registroAguaPozos =
    mysqli_fetch_assoc($resultadoAguaPozos)
) {
    $metrosCubicos = (float) (
        $registroAguaPozos['metros_cubicos'] ?? 0
    );

    $litros = (float) (
        $registroAguaPozos['litros'] ?? 0
    );

    $totalesAguaPozos['metros_cubicos'] +=
        $metrosCubicos;

    $totalesAguaPozos['litros'] +=
        $litros;

    $plataforma = trim(
        (string) (
            $registroAguaPozos['plataforma'] ?? ''
        )
    );

    if ($plataforma === '') {
        $plataforma = 'SIN REGISTRAR';
    }

    $aguaPozos[] = array(
        'id' =>
        $registroAguaPozos['id'],
        'fecha_inicio' =>
        $registroAguaPozos['fecha_inicio'],
        'fecha_final' =>
        $registroAguaPozos['fecha_final'],
        'mes' =>
        trim($registroAguaPozos['mes']),
        'maquina' =>
        $registroAguaPozos['maquina'],
        'plataforma' =>
        $plataforma,
        'pozo' =>
        $registroAguaPozos['pozo'],
        'dia_inicial' =>
        (float) (
            $registroAguaPozos['dia_inicial'] ?? 0
        ),
        'dia_final' =>
        (float) (
            $registroAguaPozos['dia_final'] ?? 0
        ),
        'noche_inicial' =>
        (float) (
            $registroAguaPozos['noche_inicial'] ?? 0
        ),
        'noche_final' =>
        (float) (
            $registroAguaPozos['noche_final'] ?? 0
        ),
        'metros_cubicos' =>
        $metrosCubicos,
        'litros' =>
        $litros,
        'proyecto' =>
        $registroAguaPozos['proyecto'],
        'responsable' =>
        $registroAguaPozos['responsable'],
        'comentario' =>
        $registroAguaPozos['comentario']
    );
}

mysqli_stmt_close($stmtAguaPozos);

$totalesAguaPozos['metros_cubicos'] = round(
    $totalesAguaPozos['metros_cubicos'],
    2
);

$totalesAguaPozos['litros'] = round(
    $totalesAguaPozos['litros'],
    2
);

$energia = array();

$totalEnergiaKwh = 0;

$queryEnergia = "
    SELECT
        c_en_ag.PK_c_en_ag AS id,
        c_en_ag.fc_in_en_ag AS fecha_inicio,
        c_en_ag.fc_fn_en_ag AS fecha_corte,
        mes.mes_res AS mes,
        proyectos.proyecto AS proyecto,
        c_en_ag.c_en_ag AS consumo_kwh,
        c_en_ag.rp_rg_en_ag AS responsable
    FROM c_en_ag
    INNER JOIN mes
        ON mes.PK_mes = c_en_ag.FK_mes
    INNER JOIN proyectos
        ON proyectos.PK_pro = c_en_ag.FK_ag
    WHERE
        YEAR(c_en_ag.fc_fn_en_ag) = ?
";

if ($mes !== 0) {
    $queryEnergia .= "
        AND c_en_ag.FK_mes = ?
    ";
}

if ($idProyecto !== null) {
    $queryEnergia .= "
        AND c_en_ag.FK_ag = ?
    ";
}

$queryEnergia .= "
    ORDER BY
        c_en_ag.fc_in_en_ag ASC,
        proyectos.proyecto ASC,
        c_en_ag.PK_c_en_ag ASC
";

$stmtEnergia = mysqli_prepare(
    $con,
    $queryEnergia
);

if (!$stmtEnergia) {
    echo json_encode(
        array(
            'err' => true,
            'status' => 'error',
            'mensaje' =>
            'No fue posible preparar la consulta de Energía.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($con);
    exit;
}

if ($mes !== 0 && $idProyecto !== null) {

    mysqli_stmt_bind_param(
        $stmtEnergia,
        'iii',
        $anio,
        $mes,
        $idProyecto
    );
} elseif ($mes !== 0) {

    mysqli_stmt_bind_param(
        $stmtEnergia,
        'ii',
        $anio,
        $mes
    );
} elseif ($idProyecto !== null) {

    mysqli_stmt_bind_param(
        $stmtEnergia,
        'ii',
        $anio,
        $idProyecto
    );
} else {

    mysqli_stmt_bind_param(
        $stmtEnergia,
        'i',
        $anio
    );
}

mysqli_stmt_execute($stmtEnergia);

$resultadoEnergia = mysqli_stmt_get_result(
    $stmtEnergia
);

while (
    $registroEnergia =
    mysqli_fetch_assoc($resultadoEnergia)
) {
    $consumoKwh = (float) (
        $registroEnergia['consumo_kwh'] ?? 0
    );

    $totalEnergiaKwh += $consumoKwh;

    $energia[] = array(
        'id' =>
        $registroEnergia['id'],
        'fecha_inicio' =>
        $registroEnergia['fecha_inicio'],
        'fecha_corte' =>
        $registroEnergia['fecha_corte'],
        'mes' =>
        trim(
            (string) $registroEnergia['mes']
        ),
        'proyecto' =>
        $registroEnergia['proyecto'],
        'consumo_kwh' =>
        $consumoKwh,
        'responsable' =>
        $registroEnergia['responsable']
    );
}

mysqli_stmt_close($stmtEnergia);

$totalEnergiaKwh = round(
    $totalEnergiaKwh,
    2
);

$aditivos = array();

$totalesAditivos = array(
    'kilogramos' => 0,
    'litros' => 0
);

$queryAditivos = "
    SELECT
        c_aditivos.PK_c_ad AS id,
        c_aditivos.fc_in_c_ad AS fecha,
        mes.mes_res AS mes,
        maquina.serie_maquina AS maquina,
        c_aditivos.pozo_c_ad AS pozo,
        aditivos_rs.ad_rs AS aditivo,
        c_aditivos.kg_c_ad AS kilogramos,
        c_aditivos.lit_c_ad AS litros,
        proyectos.proyecto AS proyecto,
        c_aditivos.rp_in_c_ad AS responsable
    FROM c_aditivos
    INNER JOIN mes
        ON mes.PK_mes = c_aditivos.FK_mes
    INNER JOIN maquina
        ON maquina.PK_maquina = c_aditivos.FK_maquina
    INNER JOIN aditivos_rs
        ON aditivos_rs.PK_ad = c_aditivos.FK_ad_rs
    INNER JOIN proyectos
        ON proyectos.PK_pro = c_aditivos.FK_pro
    WHERE
        YEAR(c_aditivos.fc_in_c_ad) = ?
";

if ($mes !== 0) {
    $queryAditivos .= "
        AND c_aditivos.FK_mes = ?
    ";
}

if ($idProyecto !== null) {
    $queryAditivos .= "
        AND c_aditivos.FK_pro = ?
    ";
}

$queryAditivos .= "
    ORDER BY
        c_aditivos.fc_in_c_ad ASC,
        proyectos.proyecto ASC,
        c_aditivos.PK_c_ad ASC
";

$stmtAditivos = mysqli_prepare(
    $con,
    $queryAditivos
);

if (!$stmtAditivos) {
    echo json_encode(
        array(
            'err' => true,
            'status' => 'error',
            'mensaje' =>
            'No fue posible preparar la consulta de Aditivos.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($con);
    exit;
}

if ($mes !== 0 && $idProyecto !== null) {

    mysqli_stmt_bind_param(
        $stmtAditivos,
        'iii',
        $anio,
        $mes,
        $idProyecto
    );
} elseif ($mes !== 0) {

    mysqli_stmt_bind_param(
        $stmtAditivos,
        'ii',
        $anio,
        $mes
    );
} elseif ($idProyecto !== null) {

    mysqli_stmt_bind_param(
        $stmtAditivos,
        'ii',
        $anio,
        $idProyecto
    );
} else {

    mysqli_stmt_bind_param(
        $stmtAditivos,
        'i',
        $anio
    );
}

mysqli_stmt_execute($stmtAditivos);

$resultadoAditivos = mysqli_stmt_get_result(
    $stmtAditivos
);

while (
    $registroAditivos =
    mysqli_fetch_assoc($resultadoAditivos)
) {
    $kilogramos = (float) (
        $registroAditivos['kilogramos'] ?? 0
    );

    $litros = (float) (
        $registroAditivos['litros'] ?? 0
    );

    $totalesAditivos['kilogramos'] +=
        $kilogramos;

    $totalesAditivos['litros'] +=
        $litros;

    $aditivos[] = array(
        'id' =>
        $registroAditivos['id'],
        'fecha' =>
        $registroAditivos['fecha'],
        'mes' =>
        trim(
            (string) $registroAditivos['mes']
        ),
        'maquina' =>
        $registroAditivos['maquina'],
        'pozo' =>
        $registroAditivos['pozo'],
        'aditivo' =>
        $registroAditivos['aditivo'],
        'kilogramos' =>
        $kilogramos,
        'litros' =>
        $litros,
        'proyecto' =>
        $registroAditivos['proyecto'],
        'responsable' =>
        $registroAditivos['responsable']
    );
}

mysqli_stmt_close($stmtAditivos);

$totalesAditivos['kilogramos'] = round(
    $totalesAditivos['kilogramos'],
    2
);

$totalesAditivos['litros'] = round(
    $totalesAditivos['litros'],
    2
);

$combustible = array();

$totalesCombustible = array(
    'galones' => 0,
    'litros' => 0
);

$queryCombustible = "
    SELECT
        c_co_vh_ag.PK_co_vh_ag AS id,
        c_co_vh_ag.fc_in_c_vh_ag AS fecha,
        mes.mes_res AS mes,
        t_vehiculo.tipo_vehiculo AS fuente_consumo,
        t_vehiculo.clf_comb_rhom AS clasificacion_rhomb,
        maquina.serie_maquina AS identificacion,
        maquina.des_vehiculo AS vehiculo,
        t_combustible.t_com AS tipo_combustible,
        c_co_vh_ag.con_gal_vh_ag AS galones,
        c_co_vh_ag.con_lit_vh_ag AS litros,
        proyectos.proyecto AS proyecto,
        c_co_vh_ag.rp_in_c_vh_ag AS responsable
    FROM c_co_vh_ag
    INNER JOIN mes
        ON mes.PK_mes = c_co_vh_ag.FK_mes
    INNER JOIN maquina
        ON maquina.PK_maquina = c_co_vh_ag.FK_maquina
    INNER JOIN t_vehiculo
        ON t_vehiculo.PK_t_vehiculo =
           maquina.FK_t_vehiculo
    INNER JOIN t_combustible
        ON t_combustible.PK_t_com =
           c_co_vh_ag.FK_t_com
    INNER JOIN proyectos
        ON proyectos.PK_pro = c_co_vh_ag.FK_pro
    WHERE
        YEAR(c_co_vh_ag.fc_in_c_vh_ag) = ?
";

if ($mes !== 0) {
    $queryCombustible .= "
        AND c_co_vh_ag.FK_mes = ?
    ";
}

if ($idProyecto !== null) {
    $queryCombustible .= "
        AND c_co_vh_ag.FK_pro = ?
    ";
}

$queryCombustible .= "
    ORDER BY
        c_co_vh_ag.fc_in_c_vh_ag ASC,
        proyectos.proyecto ASC,
        c_co_vh_ag.PK_co_vh_ag ASC
";

$stmtCombustible = mysqli_prepare(
    $con,
    $queryCombustible
);

if (!$stmtCombustible) {
    echo json_encode(
        array(
            'err' => true,
            'status' => 'error',
            'mensaje' =>
            'No fue posible preparar la consulta de Combustible.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($con);
    exit;
}

if ($mes !== 0 && $idProyecto !== null) {

    mysqli_stmt_bind_param(
        $stmtCombustible,
        'iii',
        $anio,
        $mes,
        $idProyecto
    );
} elseif ($mes !== 0) {

    mysqli_stmt_bind_param(
        $stmtCombustible,
        'ii',
        $anio,
        $mes
    );
} elseif ($idProyecto !== null) {

    mysqli_stmt_bind_param(
        $stmtCombustible,
        'ii',
        $anio,
        $idProyecto
    );
} else {

    mysqli_stmt_bind_param(
        $stmtCombustible,
        'i',
        $anio
    );
}

mysqli_stmt_execute($stmtCombustible);

$resultadoCombustible = mysqli_stmt_get_result(
    $stmtCombustible
);

while (
    $registroCombustible =
    mysqli_fetch_assoc($resultadoCombustible)
) {
    $galones = (float) (
        $registroCombustible['galones'] ?? 0
    );

    $litros = (float) (
        $registroCombustible['litros'] ?? 0
    );

    $totalesCombustible['galones'] +=
        $galones;

    $totalesCombustible['litros'] +=
        $litros;

    $combustible[] = array(
        'id' =>
        $registroCombustible['id'],

        'fecha' =>
        $registroCombustible['fecha'],

        'mes' =>
        trim(
            (string) $registroCombustible['mes']
        ),

        'fuente_consumo' =>
        $registroCombustible['fuente_consumo'],

        'clasificacion_rhomb' =>
        trim(
            (string) (
                $registroCombustible['clasificacion_rhomb'] ?? ''
            )
        ),

        'identificacion' =>
        $registroCombustible['identificacion'],

        'vehiculo' =>
        $registroCombustible['vehiculo'],

        'tipo_combustible' =>
        $registroCombustible['tipo_combustible'],

        'galones' =>
        $galones,

        'litros' =>
        $litros,

        'proyecto' =>
        $registroCombustible['proyecto'],

        'responsable' =>
        $registroCombustible['responsable']
    );
}

mysqli_stmt_close($stmtCombustible);

$totalesCombustible['galones'] = round(
    $totalesCombustible['galones'],
    2
);

$totalesCombustible['litros'] = round(
    $totalesCombustible['litros'],
    2
);

$residuosPeligrosos = array();

$totalesResiduosPeligrosos = array(
    'kilogramos' => 0,
    'toneladas' => 0,
    'litros' => 0,
    'galones' => 0
);

$queryResiduosPeligrosos = "
    SELECT
        dispocicion.PK_disp AS id,
        dispocicion.fc_disp AS fecha_entrega,
        mes.mes_res AS mes,
        residuos.code_res AS codigo,
        residuos.descrip_residuo AS descripcion_residuo,
        dispocicion.ct_kg AS kilogramos,
        dispocicion.ct_tn AS toneladas,
        dispocicion.ct_lit AS litros,
        dispocicion.ct_gl AS galones,
        ubicacion.ubicacion AS plataforma,
        maquina.serie_maquina AS maquina,
        clf_desechos.clf_desechos AS clasificacion_desecho,
        certib.CRTIB AS cretib,
        clf_sis_r.clf_sis_r AS clasificacion_rhomb,
        gestor.gestor_res AS gestor,
        dispocicion.mnft AS manifiesto,
        dispocicion.resp_des AS responsable,
        proyectos.proyecto AS proyecto,
        t_residuo.t_residuo AS tipo_residuo
    FROM dispocicion
    INNER JOIN proyectos
        ON proyectos.PK_pro = dispocicion.FK_pro
    INNER JOIN ubicacion
        ON ubicacion.PK_ub = dispocicion.FK_ub
    INNER JOIN residuos
        ON residuos.id_res = dispocicion.FK_res
    INNER JOIN maquina
        ON maquina.PK_maquina = dispocicion.FK_mq
    INNER JOIN gestor
        ON gestor.PK_gestor = dispocicion.FK_gest
    INNER JOIN mes
        ON mes.PK_mes = dispocicion.FK_mes
    INNER JOIN clf_sis_r
        ON clf_sis_r.PK_clf_sis_r =
           residuos.FK_clf_sis_r
    INNER JOIN clf_desechos
        ON clf_desechos.PK_clf_des =
           residuos.FK_clf_res
    INNER JOIN t_residuo
        ON t_residuo.PK_t_res =
           residuos.FK_t_res
    INNER JOIN certib
        ON certib.PK_ceti = residuos.FK_crtib
    WHERE
        clf_desechos.PK_clf_des = 1
        AND YEAR(dispocicion.fc_disp) = ?
";

if ($mes !== 0) {
    $queryResiduosPeligrosos .= "
        AND dispocicion.FK_mes = ?
    ";
}

if ($idProyecto !== null) {
    $queryResiduosPeligrosos .= "
        AND dispocicion.FK_pro = ?
    ";
}

$queryResiduosPeligrosos .= "
    ORDER BY
        dispocicion.fc_disp ASC,
        proyectos.proyecto ASC,
        dispocicion.PK_disp ASC
";

$stmtResiduosPeligrosos = mysqli_prepare(
    $con,
    $queryResiduosPeligrosos
);

if (!$stmtResiduosPeligrosos) {
    echo json_encode(
        array(
            'err' => true,
            'status' => 'error',
            'mensaje' =>
            'No fue posible preparar la consulta de Residuos Peligrosos.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($con);
    exit;
}

if ($mes !== 0 && $idProyecto !== null) {

    mysqli_stmt_bind_param(
        $stmtResiduosPeligrosos,
        'iii',
        $anio,
        $mes,
        $idProyecto
    );
} elseif ($mes !== 0) {

    mysqli_stmt_bind_param(
        $stmtResiduosPeligrosos,
        'ii',
        $anio,
        $mes
    );
} elseif ($idProyecto !== null) {

    mysqli_stmt_bind_param(
        $stmtResiduosPeligrosos,
        'ii',
        $anio,
        $idProyecto
    );
} else {

    mysqli_stmt_bind_param(
        $stmtResiduosPeligrosos,
        'i',
        $anio
    );
}

mysqli_stmt_execute($stmtResiduosPeligrosos);

$resultadoResiduosPeligrosos =
    mysqli_stmt_get_result(
        $stmtResiduosPeligrosos
    );

while (
    $registroResiduoPeligroso =
    mysqli_fetch_assoc(
        $resultadoResiduosPeligrosos
    )
) {
    $kilogramos = (float) (
        $registroResiduoPeligroso['kilogramos'] ?? 0
    );

    $toneladas = (float) (
        $registroResiduoPeligroso['toneladas'] ?? 0
    );

    $litros = (float) (
        $registroResiduoPeligroso['litros'] ?? 0
    );

    $galones = (float) (
        $registroResiduoPeligroso['galones'] ?? 0
    );

    $totalesResiduosPeligrosos['kilogramos'] +=
        $kilogramos;

    $totalesResiduosPeligrosos['toneladas'] +=
        $toneladas;

    $totalesResiduosPeligrosos['litros'] +=
        $litros;

    $totalesResiduosPeligrosos['galones'] +=
        $galones;

    $residuosPeligrosos[] = array(
        'id' =>
        $registroResiduoPeligroso['id'],

        'fecha_entrega' =>
        $registroResiduoPeligroso['fecha_entrega'],

        'mes' =>
        trim(
            (string) $registroResiduoPeligroso['mes']
        ),

        'codigo' =>
        $registroResiduoPeligroso['codigo'],

        'descripcion_residuo' =>
        $registroResiduoPeligroso['descripcion_residuo'],

        'kilogramos' =>
        $kilogramos,

        'toneladas' =>
        $toneladas,

        'litros' =>
        $litros,

        'galones' =>
        $galones,

        'plataforma' =>
        $registroResiduoPeligroso['plataforma'],

        'maquina' =>
        $registroResiduoPeligroso['maquina'],

        'clasificacion_desecho' =>
        $registroResiduoPeligroso['clasificacion_desecho'],

        'cretib' =>
        $registroResiduoPeligroso['cretib'],

        'clasificacion_rhomb' =>
        $registroResiduoPeligroso['clasificacion_rhomb'],

        'gestor' =>
        $registroResiduoPeligroso['gestor'],

        'manifiesto' =>
        $registroResiduoPeligroso['manifiesto'],

        'responsable' =>
        $registroResiduoPeligroso['responsable'],

        'proyecto' =>
        $registroResiduoPeligroso['proyecto'],

        'tipo_residuo' =>
        $registroResiduoPeligroso['tipo_residuo']
    );
}

mysqli_stmt_close($stmtResiduosPeligrosos);

$totalesResiduosPeligrosos['kilogramos'] =
    round(
        $totalesResiduosPeligrosos['kilogramos'],
        2
    );

$totalesResiduosPeligrosos['toneladas'] =
    round(
        $totalesResiduosPeligrosos['toneladas'],
        2
    );

$totalesResiduosPeligrosos['litros'] =
    round(
        $totalesResiduosPeligrosos['litros'],
        2
    );

$totalesResiduosPeligrosos['galones'] =
    round(
        $totalesResiduosPeligrosos['galones'],
        2
    );

$residuosNoPeligrosos = array();

$totalesResiduosNoPeligrosos = array(
    'kilogramos' => 0,
    'toneladas' => 0,
    'litros' => 0,
    'galones' => 0
);

$queryResiduosNoPeligrosos = "
    SELECT
        dispocicion.PK_disp AS id,
        dispocicion.fc_disp AS fecha_entrega,
        mes.mes_res AS mes,
        residuos.code_res AS codigo,
        residuos.descrip_residuo AS descripcion_residuo,
        dispocicion.ct_kg AS kilogramos,
        dispocicion.ct_tn AS toneladas,
        dispocicion.ct_lit AS litros,
        dispocicion.ct_gl AS galones,
        ubicacion.ubicacion AS plataforma,
        maquina.serie_maquina AS maquina,
        clf_desechos.clf_desechos AS clasificacion_desecho,
        certib.CRTIB AS cretib,
        clf_sis_r.clf_sis_r AS clasificacion_rhomb,
        gestor.gestor_res AS gestor,
        dispocicion.mnft AS manifiesto,
        dispocicion.resp_des AS responsable,
        proyectos.proyecto AS proyecto,
        t_residuo.t_residuo AS tipo_residuo
    FROM dispocicion
    INNER JOIN proyectos
        ON proyectos.PK_pro = dispocicion.FK_pro
    INNER JOIN ubicacion
        ON ubicacion.PK_ub = dispocicion.FK_ub
    INNER JOIN residuos
        ON residuos.id_res = dispocicion.FK_res
    INNER JOIN maquina
        ON maquina.PK_maquina = dispocicion.FK_mq
    INNER JOIN gestor
        ON gestor.PK_gestor = dispocicion.FK_gest
    INNER JOIN mes
        ON mes.PK_mes = dispocicion.FK_mes
    INNER JOIN clf_sis_r
        ON clf_sis_r.PK_clf_sis_r =
           residuos.FK_clf_sis_r
    INNER JOIN clf_desechos
        ON clf_desechos.PK_clf_des =
           residuos.FK_clf_res
    INNER JOIN t_residuo
        ON t_residuo.PK_t_res =
           residuos.FK_t_res
    LEFT JOIN certib
        ON certib.PK_ceti = residuos.FK_crtib
    WHERE
        clf_desechos.PK_clf_des = 2
        AND YEAR(dispocicion.fc_disp) = ?
";

if ($mes !== 0) {
    $queryResiduosNoPeligrosos .= "
        AND dispocicion.FK_mes = ?
    ";
}

if ($idProyecto !== null) {
    $queryResiduosNoPeligrosos .= "
        AND dispocicion.FK_pro = ?
    ";
}

$queryResiduosNoPeligrosos .= "
    ORDER BY
        dispocicion.fc_disp ASC,
        proyectos.proyecto ASC,
        dispocicion.PK_disp ASC
";

$stmtResiduosNoPeligrosos = mysqli_prepare(
    $con,
    $queryResiduosNoPeligrosos
);

if (!$stmtResiduosNoPeligrosos) {
    echo json_encode(
        array(
            'err' => true,
            'status' => 'error',
            'mensaje' =>
            'No fue posible preparar la consulta de Residuos No Peligrosos.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($con);
    exit;
}

if ($mes !== 0 && $idProyecto !== null) {

    mysqli_stmt_bind_param(
        $stmtResiduosNoPeligrosos,
        'iii',
        $anio,
        $mes,
        $idProyecto
    );
} elseif ($mes !== 0) {

    mysqli_stmt_bind_param(
        $stmtResiduosNoPeligrosos,
        'ii',
        $anio,
        $mes
    );
} elseif ($idProyecto !== null) {

    mysqli_stmt_bind_param(
        $stmtResiduosNoPeligrosos,
        'ii',
        $anio,
        $idProyecto
    );
} else {

    mysqli_stmt_bind_param(
        $stmtResiduosNoPeligrosos,
        'i',
        $anio
    );
}

mysqli_stmt_execute($stmtResiduosNoPeligrosos);

$resultadoResiduosNoPeligrosos =
    mysqli_stmt_get_result(
        $stmtResiduosNoPeligrosos
    );

while (
    $registroResiduoNoPeligroso =
    mysqli_fetch_assoc(
        $resultadoResiduosNoPeligrosos
    )
) {
    $kilogramos = (float) (
        $registroResiduoNoPeligroso['kilogramos'] ?? 0
    );

    $toneladas = (float) (
        $registroResiduoNoPeligroso['toneladas'] ?? 0
    );

    $litros = (float) (
        $registroResiduoNoPeligroso['litros'] ?? 0
    );

    $galones = (float) (
        $registroResiduoNoPeligroso['galones'] ?? 0
    );

    $totalesResiduosNoPeligrosos['kilogramos'] +=
        $kilogramos;

    $totalesResiduosNoPeligrosos['toneladas'] +=
        $toneladas;

    $totalesResiduosNoPeligrosos['litros'] +=
        $litros;

    $totalesResiduosNoPeligrosos['galones'] +=
        $galones;

    $cretib = trim(
        (string) (
            $registroResiduoNoPeligroso['cretib'] ?? ''
        )
    );

    if ($cretib === '') {
        $cretib = 'NO APLICA';
    }

    $clasificacionRhomb = trim(
        (string) (
            $registroResiduoNoPeligroso['clasificacion_rhomb'] ?? ''
        )
    );

    if ($clasificacionRhomb === '') {
        $clasificacionRhomb = 'SIN REGISTRAR';
    }

    $residuosNoPeligrosos[] = array(
        'id' =>
        $registroResiduoNoPeligroso['id'],

        'fecha_entrega' =>
        $registroResiduoNoPeligroso['fecha_entrega'],

        'mes' =>
        trim(
            (string) $registroResiduoNoPeligroso['mes']
        ),

        'codigo' =>
        $registroResiduoNoPeligroso['codigo'],

        'descripcion_residuo' =>
        $registroResiduoNoPeligroso['descripcion_residuo'],

        'kilogramos' => $kilogramos,
        'toneladas' => $toneladas,
        'litros' => $litros,
        'galones' => $galones,

        'plataforma' =>
        $registroResiduoNoPeligroso['plataforma'],

        'maquina' =>
        $registroResiduoNoPeligroso['maquina'],

        'clasificacion_desecho' =>
        $registroResiduoNoPeligroso['clasificacion_desecho'],

        'cretib' => $cretib,

        'clasificacion_rhomb' =>
        $clasificacionRhomb,

        'gestor' =>
        $registroResiduoNoPeligroso['gestor'],

        'manifiesto' =>
        $registroResiduoNoPeligroso['manifiesto'],

        'responsable' =>
        $registroResiduoNoPeligroso['responsable'],

        'proyecto' =>
        $registroResiduoNoPeligroso['proyecto'],

        'tipo_residuo' =>
        $registroResiduoNoPeligroso['tipo_residuo']
    );
}

mysqli_stmt_close($stmtResiduosNoPeligrosos);

$totalesResiduosNoPeligrosos['kilogramos'] =
    round(
        $totalesResiduosNoPeligrosos['kilogramos'],
        2
    );

$totalesResiduosNoPeligrosos['toneladas'] =
    round(
        $totalesResiduosNoPeligrosos['toneladas'],
        2
    );

$totalesResiduosNoPeligrosos['litros'] =
    round(
        $totalesResiduosNoPeligrosos['litros'],
        2
    );

$totalesResiduosNoPeligrosos['galones'] =
    round(
        $totalesResiduosNoPeligrosos['galones'],
        2
    );

$respuestaConsolidado = array(
    'err' => false,
    'status' => 'success',
    'mensaje' => 'Filtros validados correctamente.',
    'filtros' => array(
        'anio' => $anio,
        'mes' => $mes,
        'nombre_mes' => trim($nombreMes),
        'proyecto' => $idProyecto,
        'nombre_proyecto' => $nombreProyecto
    ),
    'total_registros' => count($aguaSedes) + count($aguaPozos) + count($energia) + count($aditivos) + count($combustible) + count($residuosPeligrosos) + count($residuosNoPeligrosos),
    'indicadores' => array(
        'residuos_peligrosos' => array(
            'cantidad' =>
            count($residuosPeligrosos),

            'totales' =>
            $totalesResiduosPeligrosos,

            'registros' =>
            $residuosPeligrosos
        ),

        'residuos_no_peligrosos' => array(
            'cantidad' =>
            count($residuosNoPeligrosos),

            'totales' =>
            $totalesResiduosNoPeligrosos,

            'registros' =>
            $residuosNoPeligrosos
        ),
        'agua_sedes' => array(
            'cantidad' => count($aguaSedes),
            'totales' => $totalesAguaSedes,
            'registros' => $aguaSedes
        ),
        'agua_pozos' => array(
            'cantidad' => count($aguaPozos),
            'totales' => $totalesAguaPozos,
            'registros' => $aguaPozos
        ),
        'energia' => array(
            'cantidad' => count($energia),
            'totales' => array(
                'kwh' => $totalEnergiaKwh
            ),
            'registros' => $energia
        ),
        'aditivos' => array(
            'cantidad' => count($aditivos),
            'totales' => $totalesAditivos,
            'registros' => $aditivos
        ),
        'combustible' => array(
            'cantidad' => count($combustible),
            'totales' => $totalesCombustible,
            'registros' => $combustible
        )
    )
);

if (
    defined('CONSOLIDADO_HSE_RETORNAR_DATOS') &&
    CONSOLIDADO_HSE_RETORNAR_DATOS === true
) {
    mysqli_close($con);

    return $respuestaConsolidado;
}

echo json_encode(
    $respuestaConsolidado,
    JSON_UNESCAPED_UNICODE
);

mysqli_close($con);
