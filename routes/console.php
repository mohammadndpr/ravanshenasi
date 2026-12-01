<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('about:platform', function () {
    $this->comment('Ravanshenasi online consultation platform');
})->purpose('Display platform information');
