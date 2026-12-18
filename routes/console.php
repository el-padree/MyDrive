<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('gallery:about', function (): void {
    $this->info('Private Cloud Gallery is ready.');
})->purpose('Display a short application description');
