<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SecretGateController extends Controller
{
    private const PIN = '8421';

    private const SESSION_KEY = 'secret_gate_open';

    public function show(Request $request): View
    {
        return view('secret.gate', [
            'unlocked' => (bool) $request->session()->get(self::SESSION_KEY, false),
        ]);
    }

    public function unlock(Request $request): JsonResponse
    {
        $pin = preg_replace('/\D+/', '', (string) $request->input('pin', '')) ?? '';

        if (! hash_equals(self::PIN, $pin)) {
            return response()->json(['ok' => false], 422);
        }

        $request->session()->put(self::SESSION_KEY, true);

        return response()->json(['ok' => true]);
    }

    public function lock(Request $request): JsonResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return response()->json(['ok' => true]);
    }
}
