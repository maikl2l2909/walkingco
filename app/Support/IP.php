<?php

namespace App\Support;

class IP
{
    public static function ipCIDRCheck ($IP, $CIDR) {
        list ($net, $mask) = explode ('/', $CIDR);

        $ip_net = ip2long ($net);
        $ip_mask = ~((1 << (32 - $mask)) - 1);

        $ip_ip = ip2long ($IP);

        return (($ip_ip & $ip_mask) == ($ip_net & $ip_mask));
    }
}