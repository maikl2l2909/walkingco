<?php

namespace App\Services;

class StringUtils {
    /**
     * @param string $string
     * @return string
     */
    public function slugify(string $string)
    {
        $temp = strtolower(trim(preg_replace('/[^A-Za-z0-9-_]+/', '-', $string), '-'));
        return preg_replace('/(-)+/', '-', $temp);
    }
}