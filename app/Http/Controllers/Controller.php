<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected function done(string $msg, array $extra = [])
    {
        return request()->wantsJson()
            ? response()->json(['ok' => $msg] + $extra)
            : back()->with('ok', $msg);
    }
}
