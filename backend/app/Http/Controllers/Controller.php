<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests;

    protected function perPage(Request $request, int $default = 15): int
    {
        $perPage = (int) $request->integer('per_page', $default);

        return max(1, min($perPage, 100));
    }
}
