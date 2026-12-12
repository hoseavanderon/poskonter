<?php

namespace App\Http\Controllers;

use App\Support\HabitCalendar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SecretGateController extends Controller
{
    private const PIN = '8421';

    private const SESSION_KEY = 'secret_gate_open';

    public function show(Request $request): View
    {
        $unlocked = (bool) $request->session()->get(self::SESSION_KEY, false);

        return view('secret.gate', [
            'unlocked' => $unlocked,
            'marks' => $unlocked ? HabitCalendar::marks() : [],
        ]);
    }

    public function unlock(Request $request): JsonResponse
    {
        $pin = preg_replace('/\D+/', '', (string) $request->input('pin', '')) ?? '';

        if (! hash_equals(self::PIN, $pin)) {
            return response()->json(['ok' => false], 422);
        }

        $request->session()->put(self::SESSION_KEY, true);

        return response()->json([
            'ok' => true,
            'marks' => HabitCalendar::marks(),
        ]);
    }

    public function save(Request $request): JsonResponse
    {
        if (! $request->session()->get(self::SESSION_KEY)) {
            return response()->json(['ok' => false], 403);
        }

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', 'in:main,off,clear'],
        ]);

        if (! HabitCalendar::editable($data['date'])) {
            $message = HabitCalendar::contains($data['date'])
                ? 'Tanggal ini belum bisa diubah.'
                : 'Tanggal di luar kalender.';

            return response()->json(['ok' => false, 'message' => $message], 422);
        }

        return response()->json([
            'ok' => true,
            'marks' => HabitCalendar::save($data['date'], $data['status']),
        ]);
    }

    public function lock(Request $request): JsonResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return response()->json(['ok' => true]);
    }
}
