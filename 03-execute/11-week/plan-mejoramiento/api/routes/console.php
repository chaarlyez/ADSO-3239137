<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function (): void {
    $this->comment('av-equipment — préstamo de equipos audiovisuales.');
})->purpose('Mensaje de cortesía');
