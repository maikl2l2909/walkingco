<?php

namespace App\Helpers;

class OS
{
    public static function isWindows()
    {
        return (strtoupper(substr(php_uname(), 0, 7)) === 'WINDOWS');
    }

    public static function isCommandRunning($search)
    {
        $isSyncStarted = false;
        if(self::isWindows())
            return $isSyncStarted;
        $output = [];
        exec('ps aux | grep "'.$search.'"', $output);
        foreach ($output as $command) {
            if (strpos($command, 'artisan '.$search) !== false) {
                $isSyncStarted = true;
                break;
            }
        }
        return $isSyncStarted;
    }
}