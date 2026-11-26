<?php

// Configuración del token de sesión (puerto TokenIssuer, adaptador JWT). El secreto viene del
// entorno (Art. IX); nunca se versiona. La vigencia es de 8 horas (CA-01.1, plan §1).
return [
    'secret' => env('JWT_SECRET', ''),
    'ttl' => (int) env('JWT_TTL', 8 * 3600),
    'algo' => 'HS256',
];
