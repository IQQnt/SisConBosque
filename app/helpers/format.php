<?php
declare(strict_types=1);

/**
 * Convierte un datetime almacenado en UTC a la zona horaria indicada (default America/Caracas)
 * y lo formatea como dd/mm/YYYY HH:ii.
 */
function format_fecha(?string $datetime, string $tz = 'America/Caracas'): string
{
    if ($datetime === null || trim($datetime) === '') {
        return '';
    }

    try {
        $dt = new DateTimeImmutable($datetime, new DateTimeZone('UTC'));
        return $dt->setTimezone(new DateTimeZone($tz))->format('d/m/Y H:i');
    } catch (Throwable) {
        return '';
    }
}

/**
 * Convierte un datetime almacenado en UTC a la zona horaria indicada (default America/Caracas)
 * y lo formatea como dd/mm/YYYY.
 */
function format_fecha_corta(?string $datetime, string $tz = 'America/Caracas'): string
{
    if ($datetime === null || trim($datetime) === '') {
        return '';
    }

    try {
        $dt = new DateTimeImmutable($datetime, new DateTimeZone('UTC'));
        return $dt->setTimezone(new DateTimeZone($tz))->format('d/m/Y');
    } catch (Throwable) {
        return '';
    }
}
