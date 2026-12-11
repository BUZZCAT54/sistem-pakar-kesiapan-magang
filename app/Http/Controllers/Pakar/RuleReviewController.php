<?php

namespace App\Http\Controllers\Pakar;

use App\Exceptions\FrozenRuleVersionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApproveRuleVersionRequest;
use App\Models\Rule;
use App\Services\RuleManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RuleReviewController extends Controller
{
    public function index(RuleManagementService $ruleManager): View
    {
        $versions = $ruleManager->versionsSummary();
        $rulesByVersion = Rule::query()
            ->orderBy('version')
            ->orderBy('priority')
            ->get()
            ->groupBy('version');

        return view('pakar.rules', [
            'versions' => $versions,
            'rulesByVersion' => $rulesByVersion,
        ]);
    }

    public function approve(
        ApproveRuleVersionRequest $request,
        string $version,
        RuleManagementService $ruleManager
    ): RedirectResponse {
        try {
            $ruleManager->approveVersionByExpert(
                $version,
                $request->user()->id,
                $request->validated('expert_approval_notes')
            );
        } catch (FrozenRuleVersionException $e) {
            return redirect()->route('pakar.rules.index')->with('error', $e->getMessage());
        }

        return redirect()
            ->route('pakar.rules.index')
            ->with('status', "Basis aturan versi {$version} disetujui oleh pakar.");
    }
}
