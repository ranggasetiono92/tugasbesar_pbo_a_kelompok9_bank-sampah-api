<?php

use App\Console\CrudCommand;
use Illuminate\Support\Facades\Artisan;

Artisan::command('bank-sampah:routes', function (): void {
    $this->call('route:list', ['--path' => 'api']);
})->purpose('Menampilkan seluruh endpoint API Bank Sampah');

Artisan::command('bank-sampah:crud', function (): void {
    app(CrudCommand::class)->run();
})->purpose('Membuka menu CRUD interaktif Bank Sampah');
