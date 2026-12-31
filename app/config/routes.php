<?php
declare(strict_types=1);

/**
 * Whitelist de rutas method-aware.
 * Formato: 'Controlador' => ['accion' => ['GET', 'POST']]
 *
 * Toda acción nueva de controlador debe agregarse aquí.
 */
return [
    'Auth'           => ['login' => ['GET', 'POST'], 'logout' => ['POST']],
    'Setup'          => ['index' => ['GET', 'POST'], 'crear' => ['POST']],
    'Activacion'     => ['index' => ['GET'], 'verificarCodigo' => ['POST'], 'crearPassword' => ['GET', 'POST']],
    'Dashboard'      => ['index' => ['GET']],
    'Usuario'        => ['listar' => ['GET'], 'crear' => ['GET', 'POST'], 'editar' => ['GET', 'POST'], 'desactivar' => ['POST'], 'resetPassword' => ['GET', 'POST']],
    'Vivienda'       => ['listar' => ['GET'], 'crear' => ['GET', 'POST'], 'editar' => ['GET', 'POST']],
    'AccesoVivienda' => ['crearInquilino' => ['POST'], 'gestionar' => ['GET'], 'revocar' => ['POST']],
    'Pago'           => ['subirComprobante' => ['GET', 'POST'], 'listarPendientes' => ['GET'], 'verDetalle' => ['GET'], 'confirmar' => ['POST'], 'rechazar' => ['POST']],
    'Solvencia'      => ['ver' => ['GET'], 'estadoCuenta' => ['GET']],
    'Recaudacion'    => ['crear' => ['GET', 'POST'], 'listar' => ['GET'], 'cerrar' => ['POST'], 'verActivas' => ['GET']],
    'DebeHaber'      => ['subir' => ['GET', 'POST'], 'ver' => ['GET']],
    'Notificacion'   => ['listar' => ['GET'], 'marcarLeida' => ['POST']],
    'Configuracion'  => ['index' => ['GET', 'POST'], 'actualizar' => ['POST']],
];
