<?php

namespace App\Services;

/**
 * Lee la duración (en segundos) de un video MP4 / MOV / M4V / 3GP sin librerías externas.
 *
 * Estos formatos guardan la duración en la caja "mvhd" que está dentro de "moov".
 * Los celulares a veces ponen "moov" al final del archivo, por eso se recorren las
 * cajas de primer nivel saltando de una en una (sin cargar el video en memoria).
 *
 * Devuelve null si el archivo no es de ese tipo o no se encuentra la duración.
 */
class VideoDurationReader
{
    public static function seconds(string $path): ?float
    {
        $fh = @fopen($path, 'rb');
        if (!$fh) return null;

        try {
            $fileSize = filesize($path);
            $moov = self::findBox($fh, 0, $fileSize, 'moov');
            if (!$moov) return null;

            $mvhd = self::findBox($fh, $moov['data'], $moov['end'], 'mvhd');
            if (!$mvhd) return null;

            fseek($fh, $mvhd['data']);
            $head = fread($fh, 4);
            if (strlen($head) < 4) return null;
            $version = ord($head[0]);

            if ($version === 1) {
                // creation(8) modification(8) timescale(4) duration(8)
                $buf = fread($fh, 28);
                if (strlen($buf) < 28) return null;
                $timescale = unpack('N', substr($buf, 16, 4))[1];
                $duration  = unpack('J', substr($buf, 20, 8))[1];
            } else {
                // creation(4) modification(4) timescale(4) duration(4)
                $buf = fread($fh, 16);
                if (strlen($buf) < 16) return null;
                $timescale = unpack('N', substr($buf, 8, 4))[1];
                $duration  = unpack('N', substr($buf, 12, 4))[1];
            }

            if ($timescale <= 0 || $duration < 0) return null;

            return $duration / $timescale;
        } finally {
            fclose($fh);
        }
    }

    /** Busca una caja por tipo entre $start y $end. Devuelve ['data' => inicio del contenido, 'end' => fin]. */
    private static function findBox($fh, int $start, int $end, string $type): ?array
    {
        $pos = $start;
        $guard = 0;

        while ($pos + 8 <= $end && $guard++ < 10000) {
            fseek($fh, $pos);
            $header = fread($fh, 8);
            if (strlen($header) < 8) return null;

            $size = unpack('N', substr($header, 0, 4))[1];
            $boxType = substr($header, 4, 4);
            $headerLen = 8;

            if ($size === 1) {
                $ext = fread($fh, 8);
                if (strlen($ext) < 8) return null;
                $size = unpack('J', $ext)[1];
                $headerLen = 16;
            } elseif ($size === 0) {
                $size = $end - $pos; // la caja llega hasta el final
            }

            if ($size < $headerLen) return null; // archivo dañado

            if ($boxType === $type) {
                return ['data' => $pos + $headerLen, 'end' => min($pos + $size, $end)];
            }

            $pos += $size;
        }

        return null;
    }
}
