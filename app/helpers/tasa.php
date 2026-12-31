<?php
declare(strict_types=1);

/**
 * Obtiene la tasa oficial (promedio) desde ve.dolarapi.com.
 * Retorna float > 0 o null si no se puede obtener/parsear.
 */
function obtenerTasaOficial(): ?float
{
    $url = 'https://ve.dolarapi.com/v1/dolares/oficial/ultimo';
    $timeout = 5;

    try {
        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'User-Agent: ASOBOSQUE/1.0 (+https://localhost)',
            ],
        ]);

        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0 || $body === false || $status < 200 || $status >= 300) {
            return null;
        }

        $data = json_decode((string) $body, true);
        if (!is_array($data) || !array_key_exists('promedio', $data)) {
            return null;
        }

        $promedio = $data['promedio'];
        if (is_string($promedio)) {
            $promedio = str_replace(',', '.', trim($promedio));
        }
        if (!is_numeric($promedio)) {
            return null;
        }

        $valor = (float) $promedio;
        if ($valor <= 0) {
            return null;
        }

        return $valor;
    } catch (Throwable $e) {
        error_log('[TASA] Error obteniendo tasa oficial: ' . $e->getMessage());
        return null;
    }
}
