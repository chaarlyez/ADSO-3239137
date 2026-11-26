<?php

return [
    App\Providers\AppServiceProvider::class,
    // El único punto de composición (Art. III): une cada puerto con su adaptador (T-18).
    App\Infrastructure\Composition\PortBindingsServiceProvider::class,
];
