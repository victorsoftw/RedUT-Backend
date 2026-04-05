<?php

namespace App\Services;

class ContentFilterService
{
    /**
     * Lista básica de palabras inapropiadas o que violan políticas éticas (RF-066).
     * Nota: En el futuro podría cargarse desde base de datos.
     */
    private static $badWords = [
        'puta', 'puto', 'pendejo', 'pendeja', 'idiota', 'estupido', 'estúpido', 'estupida', 'estúpida', 
        'imbecil', 'imbécil', 'mierda', 'cabron', 'cabrón', 'cabrona', 'chingada', 'verga', 'culo', 
        'zorra', 'perra', 'malparido', 'pito', 'vrg',
    ];

    /**
     * Comprueba si el texto contiene lenguaje inapropiado
     *
     * @param string|null $text
     * @return bool
     */
    public static function containsInappropriateContent($text): bool
    {
        if (empty($text)) {
            return false;
        }

        $text = strtolower($text);
        
        foreach (self::$badWords as $word) {
            // Buscamos coincidencia de la palabra
            if (strpos($text, $word) !== false) {
                return true;
            }
        }

        return false;
    }
}
