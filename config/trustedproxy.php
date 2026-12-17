<?php

/*
|--------------------------------------------------------------------------
| Trusted proxies
|--------------------------------------------------------------------------
|
| The reverse proxies allowed to report the visitor's real address and scheme
| (X-Forwarded-For / -Port / -Proto), which rate limits and audit logs rely on.
| Exact IPs or CIDR ranges only: anything else, including "*", is ignored, because
| trusting everyone would let any visitor choose their own address. Read by
| Illuminate\Http\Middleware\TrustProxies; the trusted headers are set in
| bootstrap/app.php.
|
*/

$isAddress = function (string $entry): bool {
    [$ip, $bits] = [...explode('/', $entry, 2), null];

    if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
        return false;
    }

    // "/0" would trust everyone, just like "*".
    return $bits === null
        || (ctype_digit($bits) && (int) $bits >= 1 && (int) $bits <= (str_contains($ip, ':') ? 128 : 32));
};

return [

    'proxies' => array_values(array_filter(
        array_map(trim(...), explode(',', (string) env('TRUSTED_PROXIES', ''))),
        $isAddress,
    )),

];
