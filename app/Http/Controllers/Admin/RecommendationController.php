<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecommendationRequest;
use App\Models\Indicator;
use App\Models\Recommendation;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RecommendationController extends Controller
{
    public function index(): View
    {
        return view('admin.recommendations.index', [
            'indicators' => Indicator::query()->orderBy('code')->get(),
            'recommendations' => Recommendation::query()->with('indicator')->orderBy('indicator_id')->get(),
        ]);
    }

    public function store(StoreRecommendationRequest $request): RedirectResponse
    {
        Recommendation::create($request->validated());

        return redirect()
            ->route('admin.recommendations.index')
            ->with('sakuga_done', 'create-recommendation')
            ->with('sakuga_toast', 'Rekomendasi perbaikan berhasil ditambahkan.');
    }

    public function update(StoreRecommendationRequest $request, Recommendation $recommendation): RedirectResponse
    {
        $recommendation->update($request->validated());

        return redirect()
            ->route('admin.recommendations.index')
            ->with('sakuga_toast', 'Rekomendasi diperbarui.');
    }

    public function destroy(Recommendation $recommendation): RedirectResponse
    {
        $recommendation->delete();

        return redirect()
            ->route('admin.recommendations.index')
            ->with('sakuga_toast', 'Rekomendasi dihapus.');
    }
}
