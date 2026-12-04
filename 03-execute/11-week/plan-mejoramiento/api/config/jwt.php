<?php

// Session token configuration (TokenIssuer port, JWT adapter). The secret comes from the
// environment (Art. IX); it is never committed. The lifetime is 8 hours (CA-01.1, plan §1).
return [
    'secret' => env('JWT_SECRET', ''),
    'ttl' => (int) env('JWT_TTL', 8 * 3600),
    'algo' => 'HS256',
];
