<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateIndicatorRequest;
use App\Models\Indicator;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class IndicatorController extends Controller
{
    public function index(): View
    {
        $indicators = Indicator::query()->orderBy('code')->get();

        return view('admin.indicators.index', [
            'indicators' => $indicators,
        ]);
    }

    public function update(UpdateIndicatorRequest $request, Indicator $indicator): RedirectResponse
    {
        $indicator->update($request->validated());

        return redirect()
            ->route('admin.indicators.index')
            ->with('sakuga_done', "ind-{$indicator->code}")
            ->with('sakuga_toast', "Metadata indikator {$indicator->code} diperbarui.");
    }
}
