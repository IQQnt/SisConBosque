<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$nombre_usuario = htmlspecialchars((string) ($_SESSION['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
$rol_usuario = (string) ($_SESSION['rol'] ?? '');

$bancos = require __DIR__ . '/../../config/bancos.php';
$vivienda_valor = old_get('vivienda_id', (string) ($_SESSION['vivienda_actual'] ?? ''));
$tipo_valor = old_get('tipo', (string) ($tipo_get ?? 'ordinario'));
$periodo_valor = old_get('periodo', '');
$recaudacion_valor = old_get('recaudacion_id', (string) ($recaudacion_id_get ?? ''));
$monto_old = old_get('monto_usd', '');

$recaudacion_monto_opcion = '';
$concepto_valor = '';
if ($recaudacion_valor !== '') {
    foreach ($recaudaciones_activas as $recaudacion_opcion) {
        if ((string) ($recaudacion_opcion['id'] ?? '') === $recaudacion_valor) {
            $recaudacion_monto_opcion = number_format((float) ($recaudacion_opcion['monto_usd'] ?? 0), 2, '.', '');
            $concepto_valor = (string) ($recaudacion_opcion['titulo'] ?? '');
            break;
        }
    }
}
if ($concepto_valor === '' && (string) ($concepto_recaudacion_get ?? '') !== '') {
    $concepto_valor = (string) $concepto_recaudacion_get;
}
$recaudacion_seleccionada = $recaudacion_valor !== '' && $recaudacion_monto_opcion !== '';

$monto_precarga = $monto_old;
if ($tipo_valor === 'ordinario' && isset($cuota_ordinaria)) {
    $monto_precarga = number_format((float) $cuota_ordinaria, 2, '.', '');
} elseif ($tipo_valor === 'extraordinario' && $recaudacion_seleccionada) {
    $monto_precarga = $recaudacion_monto_opcion;
}
$monto_usd_valor = $monto_precarga;
$cuota_ordinaria_valor = isset($cuota_ordinaria) ? number_format((float) $cuota_ordinaria, 2, '.', '') : '';
$monto_readonly = $tipo_valor === 'ordinario'
    || ($tipo_valor === 'extraordinario' && $recaudacion_seleccionada);
$monto_editado_inicial = $tipo_valor === 'extraordinario'
    && !$recaudacion_seleccionada
    && $monto_old !== '';
$tasa_valor = old_get('tasa', $tasa_sugerida !== null ? number_format((float) $tasa_sugerida, 2, '.', '') : '');
$fecha_pago_valor = old_get('fecha_pago', '');
$metodo_valor = old_get('metodo', 'transferencia');
$referencia_valor = old_get('referencia', '');
$banco_valor = old_get('banco', '');
$recibido_por_valor = old_get('recibido_por', '');

$es_efectivo = $metodo_valor === 'efectivo';
$es_extraordinario = $tipo_valor === 'extraordinario';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subir comprobante | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php
require dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h1 class="h4 mb-0">Subir comprobante de pago</h1>
                            <span class="text-muted small">El pago quedará pendiente de validación por la Junta Directiva.</span>
                        </div>
                        <a href="?c=Dashboard&amp;a=index" class="btn btn-outline-secondary btn-sm">Volver</a>
                    </div>

                    <?php if (!empty($flash_error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= htmlspecialchars((string) $flash_error, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($flash_exito)): ?>
                        <div class="alert alert-success" role="alert">
                            <?= htmlspecialchars((string) $flash_exito, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($viviendas)): ?>
                        <div class="alert alert-info" role="alert">
                            No tienes viviendas con acceso activo. Contacta al administrador para solicitar acceso.
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errores)): ?>
                        <div class="alert alert-danger" role="alert">
                            Corrige <?= count($errores) ?> campo<?= count($errores) === 1 ? '' : 's' ?> antes de continuar.
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="?c=Pago&amp;a=subirComprobante" enctype="multipart/form-data" novalidate
                          onsubmit="this.querySelector('button[type=submit]').disabled=true; return true;">

                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="vivienda_id" class="form-label">Vivienda</label>
                            <select
                                class="form-select<?= isset($errores['vivienda_id']) ? ' is-invalid' : '' ?>"
                                id="vivienda_id"
                                name="vivienda_id"
                                required
                            >
                                <option value="">Selecciona una vivienda...</option>
                                <?php foreach ($viviendas as $vivienda): ?>
                                    <?php
                                    $vid = (string) $vivienda['id'];
                                    $codigo = (string) ($vivienda['codigo'] ?? '');
                                    $tipo_acceso = (string) ($vivienda['tipo_acceso'] ?? '');
                                    $etiqueta_tipo = $tipo_acceso === 'titular' ? 'Titular' : ($tipo_acceso === 'inquilino' ? 'Inquilino' : $tipo_acceso);
                                    ?>
                                    <option value="<?= htmlspecialchars($vid, ENT_QUOTES, 'UTF-8') ?>" <?= $vivienda_valor === $vid ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($etiqueta_tipo, ENT_QUOTES, 'UTF-8') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errores['vivienda_id'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars((string) $errores['vivienda_id'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="tipo" class="form-label">Tipo de pago</label>
                                <select
                                    class="form-select<?= isset($errores['tipo']) ? ' is-invalid' : '' ?>"
                                    id="tipo"
                                    name="tipo"
                                    required
                                >
                                    <option value="ordinario" <?= $tipo_valor === 'ordinario' ? 'selected' : '' ?>>Ordinario</option>
                                    <option value="extraordinario" <?= $tipo_valor === 'extraordinario' ? 'selected' : '' ?>>Extraordinario</option>
                                </select>
                                <?php if (isset($errores['tipo'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars((string) $errores['tipo'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6<?= $es_extraordinario ? ' d-none' : '' ?>" id="grupo_periodo">
                                <label for="periodo" class="form-label">Período</label>
                                <input
                                    type="month"
                                    class="form-control<?= isset($errores['periodo']) ? ' is-invalid' : '' ?>"
                                    id="periodo"
                                    name="periodo"
                                    maxlength="7"
                                    value="<?= htmlspecialchars($periodo_valor, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $es_extraordinario ? '' : 'required' ?>
                                >
                                <?php if (isset($errores['periodo'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars((string) $errores['periodo'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                                <div class="form-text">Formato AAAA-MM. Si es ordinario, la cuota vigente es $<?= htmlspecialchars(number_format((float) $cuota_ordinaria, 2, '.', ''), ENT_QUOTES, 'UTF-8') ?>.</div>
                            </div>
                        </div>

                        <div class="mb-3 mt-3<?= $es_extraordinario ? '' : ' d-none' ?>" id="grupo_recaudacion">
                            <label for="recaudacion_id" class="form-label">Recaudación extraordinaria (opcional)</label>
                            <select
                                class="form-select<?= isset($errores['recaudacion_id']) ? ' is-invalid' : '' ?>"
                                id="recaudacion_id"
                                name="recaudacion_id"
                            >
                                <option value="">Sin recaudación específica</option>
                                <?php foreach ($recaudaciones_activas as $recaudacion): ?>
                                    <?php
                                    $rid = (string) $recaudacion['id'];
                                    $monto_rec = number_format((float) ($recaudacion['monto_usd'] ?? 0), 2, '.', '');
                                    ?>
                                    <option
                                        value="<?= htmlspecialchars($rid, ENT_QUOTES, 'UTF-8') ?>"
                                        data-monto="<?= htmlspecialchars($monto_rec, ENT_QUOTES, 'UTF-8') ?>"
                                        data-titulo="<?= htmlspecialchars((string) ($recaudacion['titulo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $recaudacion_valor === $rid ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars((string) $recaudacion['titulo'], ENT_QUOTES, 'UTF-8') ?> ($<?= htmlspecialchars($monto_rec, ENT_QUOTES, 'UTF-8') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errores['recaudacion_id'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars((string) $errores['recaudacion_id'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                            <div class="form-text">Al seleccionar una recaudación se precargan su concepto y monto en USD (monto fijo).</div>
                        </div>

                        <div class="mb-3<?= $es_extraordinario ? '' : ' d-none' ?>" id="grupo_concepto">
                            <label for="concepto_precarga" class="form-label">Concepto</label>
                            <input
                                type="text"
                                class="form-control"
                                id="concepto_precarga"
                                value="<?= htmlspecialchars($concepto_valor, ENT_QUOTES, 'UTF-8') ?>"
                                readonly
                            >
                            <div class="form-text">Se toma del título de la recaudación seleccionada.</div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="monto_usd" class="form-label">Monto USD</label>
                                <input
                                    type="number"
                                    class="form-control<?= isset($errores['monto_usd']) ? ' is-invalid' : '' ?>"
                                    id="monto_usd"
                                    name="monto_usd"
                                    min="0.01"
                                    step="0.01"
                                    value="<?= htmlspecialchars($monto_usd_valor, ENT_QUOTES, 'UTF-8') ?>"
                                    data-cuota="<?= htmlspecialchars($cuota_ordinaria_valor, ENT_QUOTES, 'UTF-8') ?>"
                                    data-monto-editado="<?= $monto_editado_inicial ? '1' : '0' ?>"
                                    <?= $monto_readonly ? 'readonly' : '' ?>
                                    required
                                >
                                <?php if (isset($errores['monto_usd'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars((string) $errores['monto_usd'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-4">
                                <label for="tasa" class="form-label">Tasa (Bs/USD)</label>
                                <input
                                    type="number"
                                    class="form-control<?= isset($errores['tasa']) ? ' is-invalid' : '' ?>"
                                    id="tasa"
                                    name="tasa"
                                    min="0.0001"
                                    step="0.0001"
                                    value="<?= htmlspecialchars($tasa_valor, ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                                <?php if (isset($errores['tasa'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars((string) $errores['tasa'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                                <div class="form-text">
                                    <?= $tasa_sugerida !== null
                                        ? 'Precargada desde dolarapi.com; puedes editarla.'
                                        : 'No se pudo obtener la tasa automáticamente; ingrésala manualmente.' ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="monto_bs" class="form-label">Monto Bs (calculado)</label>
                                <input
                                    type="number"
                                    class="form-control"
                                    id="monto_bs"
                                    name="monto_bs"
                                    step="0.01"
                                    readonly
                                >
                                <div class="form-text">Se calcula en el servidor como monto USD × tasa.</div>
                            </div>
                        </div>

                        <div class="row g-3 mt-1">
                            <div class="col-md-4">
                                <label for="fecha_pago" class="form-label">Fecha de pago</label>
                                <input
                                    type="date"
                                    class="form-control<?= isset($errores['fecha_pago']) ? ' is-invalid' : '' ?>"
                                    id="fecha_pago"
                                    name="fecha_pago"
                                    value="<?= htmlspecialchars($fecha_pago_valor, ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                                <?php if (isset($errores['fecha_pago'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars((string) $errores['fecha_pago'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-8">
                                <label for="metodo" class="form-label">Método de pago</label>
                                <select
                                    class="form-select<?= isset($errores['metodo']) ? ' is-invalid' : '' ?>"
                                    id="metodo"
                                    name="metodo"
                                    required
                                >
                                    <option value="transferencia" <?= $metodo_valor === 'transferencia' ? 'selected' : '' ?>>Transferencia</option>
                                    <option value="pago_movil" <?= $metodo_valor === 'pago_movil' ? 'selected' : '' ?>>Pago móvil</option>
                                    <option value="efectivo" <?= $metodo_valor === 'efectivo' ? 'selected' : '' ?>>Efectivo</option>
                                </select>
                                <?php if (isset($errores['metodo'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars((string) $errores['metodo'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div id="grupo_no_efectivo" class="<?= $es_efectivo ? 'd-none' : '' ?>">
                            <div class="row g-3 mt-1">
                                <div class="col-md-4">
                                    <label for="referencia" class="form-label">Referencia (últimos 4 dígitos)</label>
                                    <input
                                        type="text"
                                        class="form-control<?= isset($errores['referencia']) ? ' is-invalid' : '' ?>"
                                        id="referencia"
                                        name="referencia"
                                        maxlength="4"
                                        pattern="\d{4}"
                                        inputmode="numeric"
                                        value="<?= htmlspecialchars($referencia_valor, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $es_efectivo ? '' : 'required' ?>
                                    >
                                    <?php if (isset($errores['referencia'])): ?>
                                        <div class="invalid-feedback"><?= htmlspecialchars((string) $errores['referencia'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-8">
                                    <label for="banco" class="form-label">Banco</label>
                                    <select
                                        class="form-select<?= isset($errores['banco']) ? ' is-invalid' : '' ?>"
                                        id="banco"
                                        name="banco"
                                        <?= $es_efectivo ? '' : 'required' ?>
                                    >
                                        <option value="">Selecciona un banco</option>
                                        <?php foreach ($bancos as $codigo => $nombre): ?>
                                            <option value="<?= htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8') ?>" <?= $banco_valor === $codigo ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($codigo . ' - ' . $nombre, ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (isset($errores['banco'])): ?>
                                        <div class="invalid-feedback"><?= htmlspecialchars((string) $errores['banco'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3 mt-3<?= $es_efectivo ? '' : ' d-none' ?>" id="grupo_efectivo">
                            <label for="recibido_por" class="form-label">Recibido por</label>
                            <select
                                class="form-select<?= isset($errores['recibido_por']) ? ' is-invalid' : '' ?>"
                                id="recibido_por"
                                name="recibido_por"
                                <?= $es_efectivo ? 'required' : '' ?>
                            >
                                <option value="">Selecciona quién recibió el pago...</option>
                                <?php foreach ($miembros_junta as $miembro): ?>
                                    <?php
                                    $mid = (string) $miembro['id'];
                                    $etiqueta = trim((string) ($miembro['nombre'] ?? ''));
                                    if ($etiqueta === '') {
                                        $etiqueta = (string) ($miembro['email'] ?? ('Usuario #' . $mid));
                                    }
                                    if (!empty($miembro['cedula'])) {
                                        $etiqueta .= ' — ' . (string) $miembro['cedula'];
                                    }
                                    ?>
                                    <option value="<?= htmlspecialchars($mid, ENT_QUOTES, 'UTF-8') ?>" <?= $recibido_por_valor === $mid ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errores['recibido_por'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars((string) $errores['recibido_por'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                            <div class="form-text">Solo un miembro de la Junta con el que se entregó el efectivo podrá confirmar este pago.</div>
                        </div>

                        <div class="mb-3">
                            <label for="comprobante" class="form-label">Comprobante</label>
                            <input
                                type="file"
                                class="form-control<?= isset($errores['comprobante']) ? ' is-invalid' : '' ?>"
                                id="comprobante"
                                name="comprobante"
                                accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                                <?= $es_efectivo ? '' : 'required' ?>
                            >
                            <?php if (isset($errores['comprobante'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars((string) $errores['comprobante'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                            <div class="form-text">JPG, PNG o PDF, máximo 5 MB. Obligatorio salvo pago en efectivo.</div>
                        </div>

                        <div class="d-grid gap-2 d-sm-flex justify-content-sm-end">
                            <a href="?c=Dashboard&amp;a=index" class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary">Subir comprobante</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
(function () {
    var tipo = document.getElementById('tipo');
    var metodo = document.getElementById('metodo');
    var grupoPeriodo = document.getElementById('grupo_periodo');
    var periodo = document.getElementById('periodo');
    var grupoRecaudacion = document.getElementById('grupo_recaudacion');
    var grupoConcepto = document.getElementById('grupo_concepto');
    var conceptoPrecarga = document.getElementById('concepto_precarga');
    var grupoEfectivo = document.getElementById('grupo_efectivo');
    var grupoNoEfectivo = document.getElementById('grupo_no_efectivo');
    var recibidoPor = document.getElementById('recibido_por');
    var referencia = document.getElementById('referencia');
    var banco = document.getElementById('banco');
    var comprobante = document.getElementById('comprobante');
    var montoUsd = document.getElementById('monto_usd');
    var tasa = document.getElementById('tasa');
    var montoBs = document.getElementById('monto_bs');
    var recaudacion = document.getElementById('recaudacion_id');

    var cuotaOrdinaria = montoUsd ? (montoUsd.getAttribute('data-cuota') || '') : '';
    var montoEditadoManualmente = montoUsd && montoUsd.getAttribute('data-monto-editado') === '1';
    var tipoAnterior = tipo ? tipo.value : 'ordinario';

    function calcularBs() {
        if (!montoUsd || !tasa || !montoBs) { return; }
        var m = parseFloat(montoUsd.value);
        var t = parseFloat(tasa.value);
        if (isFinite(m) && isFinite(t) && m > 0 && t > 0) {
            montoBs.value = (Math.round(m * t * 100) / 100).toFixed(2);
        } else {
            montoBs.value = '';
        }
    }

    function valoresIguales(a, b) {
        var na = parseFloat(a);
        var nb = parseFloat(b);
        return isFinite(na) && isFinite(nb) && na === nb;
    }

    function aplicarCambioTipo() {
        if (!tipo || !montoUsd) { return; }
        var valorActual = montoUsd.value.trim();
        if (tipo.value === 'ordinario') {
            var veniaDeExtraordinario = tipoAnterior === 'extraordinario';
            var debePrecargar = valorActual === '' || (veniaDeExtraordinario && !montoEditadoManualmente);
            if (debePrecargar && cuotaOrdinaria !== '') {
                montoUsd.value = cuotaOrdinaria;
                montoEditadoManualmente = false;
            }
        } else if (tipo.value === 'extraordinario') {
            if (!montoEditadoManualmente && cuotaOrdinaria !== '' && valoresIguales(valorActual, cuotaOrdinaria)) {
                montoUsd.value = '';
            }
        }
        tipoAnterior = tipo.value;
        calcularBs();
    }

    function actualizarVisibilidad() {
        var esExtra = tipo && tipo.value === 'extraordinario';
        var esEfectivo = metodo && metodo.value === 'efectivo';
        if (grupoPeriodo) { grupoPeriodo.classList.toggle('d-none', esExtra); }
        if (periodo) { periodo.required = !esExtra; }
        if (grupoRecaudacion) { grupoRecaudacion.classList.toggle('d-none', !esExtra); }
        if (grupoConcepto) { grupoConcepto.classList.toggle('d-none', !esExtra); }
        if (grupoEfectivo) { grupoEfectivo.classList.toggle('d-none', !esEfectivo); }
        if (grupoNoEfectivo) { grupoNoEfectivo.classList.toggle('d-none', esEfectivo); }
        if (montoUsd) {
            var esOrdinario = tipo && tipo.value === 'ordinario';
            var recSeleccionada = recaudacion && recaudacion.value !== '';
            if (esOrdinario) {
                // Ordinario: siempre mostrar la cuota vigente (fresca), nunca un old stale.
                if (cuotaOrdinaria !== '') { montoUsd.value = cuotaOrdinaria; }
                montoUsd.readOnly = true;
                montoEditadoManualmente = false;
            } else if (esExtra && recSeleccionada) {
                // Extra con recaudación: siempre el monto vigente de la recaudación.
                var opt = recaudacion.options[recaudacion.selectedIndex];
                var monto = opt && opt.getAttribute('data-monto') ? opt.getAttribute('data-monto') : '';
                if (monto !== '') { montoUsd.value = monto; }
                montoUsd.readOnly = true;
                montoEditadoManualmente = false;
            } else {
                // Extra sin recaudación: monto libre (se respeta lo escrito/old).
                montoUsd.readOnly = false;
            }
        }
        if (recibidoPor) { recibidoPor.required = esEfectivo; }
        if (referencia) { referencia.required = !esEfectivo; }
        if (banco) { banco.required = !esEfectivo; }
        if (comprobante) { comprobante.required = !esEfectivo; }
    }

    if (montoUsd) {
        montoUsd.addEventListener('input', function () {
            montoEditadoManualmente = true;
            calcularBs();
        });
    }
    if (tasa) { tasa.addEventListener('input', calcularBs); }
    if (tipo) {
        tipo.addEventListener('change', function () {
            aplicarCambioTipo();
            actualizarVisibilidad();
            if (tipo.value !== 'extraordinario') {
                if (recaudacion) { recaudacion.value = ''; }
                if (conceptoPrecarga) { conceptoPrecarga.value = ''; }
            }
        });
    }
    if (metodo) { metodo.addEventListener('change', actualizarVisibilidad); }
    if (recaudacion) {
        recaudacion.addEventListener('change', function () {
            var opt = recaudacion.options[recaudacion.selectedIndex];
            var monto = opt && opt.getAttribute('data-monto') ? opt.getAttribute('data-monto') : '';
            var titulo = opt && opt.getAttribute('data-titulo') ? opt.getAttribute('data-titulo') : '';
            if (conceptoPrecarga) { conceptoPrecarga.value = titulo; }
            if (monto && montoUsd) {
                montoUsd.value = monto;
                montoEditadoManualmente = false;
            }
            actualizarVisibilidad();
            calcularBs();
        });
    }

    calcularBs();
    actualizarVisibilidad();
})();
</script>
</body>
</html>
<?php old_clear(); ?>
