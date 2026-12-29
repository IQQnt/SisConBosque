<?php
declare(strict_types=1);

/**
 * Helper de idempotencia mediante UUID v4 para formularios sensibles
 * (crear acceso de inquilino y crear recaudación).
 */
class request_id
{
    /**
     * Genera un UUID v4 aleatorio (36 caracteres).
     */
    public static function generar(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40); // versión 4
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80); // variante RFC 4122

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /**
     * Retorna el input hidden HTML con name="_request_id".
     */
    public static function field(?string $id = null): string
    {
        $uuid = ($id !== null && $id !== '') ? $id : self::generar();
        $seguro = htmlspecialchars($uuid, ENT_QUOTES, 'UTF-8');

        return '<input type="hidden" name="_request_id" value="' . $seguro . '">';
    }
}
