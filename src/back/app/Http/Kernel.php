<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    protected $routeMiddleware = [
        // ... الميدلوير الموجود
        'process.myfatoorah' => \App\Http\Middleware\ProcessMyFatoorahPayment::class,
    ];
}