<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['aplicacion' => 'Centro Ecoturístico', 'api' => '/api/servicios']));
