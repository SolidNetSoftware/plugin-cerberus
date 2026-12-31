<?php

use Blesta\Core\Util\Helpers\Helper;

/**
 * CerberusFormat helper
 *
 * Presentation helpers for the client ticket views
 */
class CerberusFormat extends Helper
{
    /**
     * @param string $status The Cerb ticket status
     * @return string The Bootstrap badge class for the status
     */
    public function statusToLabel($status)
    {
        if ($status == 'open') {
            return 'badge-success';
        } elseif ($status == 'waiting') {
            return 'badge-danger';
        } else {
            return 'badge-secondary';
        }
    }

    /**
     * @param int|float $size A size in bytes
     * @param int $precision The number of decimals
     * @return string The size with its unit (e.g. "5.14 KiB")
     */
    public function humanFilesize($size, $precision = 2)
    {
        static $units = ['Bytes','KiB','MiB','GiB','TiB','PiB','EiB'];
        $step = 1024;
        $i = 0;
        while (($size / $step) > 0.9) {
            $size = $size / $step;
            $i++;
        }
        return round($size, $precision) . ' ' . $units[$i];
    }
}
