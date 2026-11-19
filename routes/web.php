<?php

use Illuminate\Support\Facades\Route;

// Tampilan web hanya panel Filament (Kasir dan Manajer).
Route::redirect('/', '/admin');
