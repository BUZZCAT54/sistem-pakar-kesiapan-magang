<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PreferenceController extends Controller
{
    public function updateReducedMotion(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'minimal_motion' => ['required', 'boolean'],
        ]);

        $minimalMotion = (bool) $validated['minimal_motion'];
        $request->session()->put('minimal_motion', $minimalMotion);

        if ($request->expectsJson()) {
            return response()->json([
                'minimal_motion' => $minimalMotion,
            ]);
        }

        return back()->with(
            'sakuga_toast',
            $minimalMotion ? 'Mode Minimal Gerak aktif.' : 'Mode Minimal Gerak nonaktif.'
        );
    }
}
