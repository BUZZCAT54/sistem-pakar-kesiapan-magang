<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\FrozenRuleVersionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRuleRequest;
use App\Models\Indicator;
use App\Models\Rule;
use App\Services\RuleManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

class RuleController extends Controller
{
    public function index(Request $request, RuleManagementService $ruleManager): View
    {
        return $this->renderIndex($request, $ruleManager, null);
    }

    public function store(StoreRuleRequest $request): RedirectResponse
    {
        $version = $request->string('version')->trim()->toString();
        $ruleCode = $request->string('rule_code')->trim()->toString();
        $ruleType = $request->string('rule_type')->toString();

        if (Rule::where('version', $version)->where('is_frozen', true)->exists()) {
            return back()->withErrors(['rule' => "Versi {$version} sudah frozen. Kloning ke versi baru untuk menambah aturan."]);
        }

        if (Rule::where('version', $version)->where('rule_code', $ruleCode)->exists()) {
            return back()->withErrors(['rule' => "Kode aturan {$ruleCode} sudah ada di versi {$version}."]);
        }

        Rule::create([
            'version' => $version,
            'rule_code' => $ruleCode,
            'rule_type' => $ruleType,
            'priority' => (int) $request->validated('priority'),
            'condition_json' => $request->buildConditionJson($ruleType),
            'conclusion_category' => $request->string('conclusion_category')->trim()->toString(),
            'conclusion_detail' => $request->filled('conclusion_detail')
                ? $request->string('conclusion_detail')->trim()->toString()
                : null,
            'is_active' => Rule::where('version', $version)->where('is_active', true)->exists(),
            'is_frozen' => false,
        ]);

        return redirect()
            ->route('admin.rules.index', ['version' => $version])
            ->with('sakuga_done', 'create-rule')
            ->with('sakuga_toast', "Aturan {$ruleCode} ditambahkan ke {$version}.");
    }

    public function update(StoreRuleRequest $request, Rule $rule): RedirectResponse
    {
        try {
            if ($rule->is_frozen) {
                throw new FrozenRuleVersionException($rule->version, $rule->rule_code);
            }

            $rule->update([
                'priority' => (int) $request->validated('priority'),
                'condition_json' => $request->buildConditionJson($rule->rule_type),
                'conclusion_category' => $request->string('conclusion_category')->trim()->toString(),
                'conclusion_detail' => $request->filled('conclusion_detail')
                    ? $request->string('conclusion_detail')->trim()->toString()
                    : null,
            ]);
        } catch (FrozenRuleVersionException $e) {
            return back()->withErrors(['rule' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.rules.index', ['version' => $rule->version])
            ->with('sakuga_toast', "Aturan {$rule->rule_code} diperbarui.");
    }

    public function destroy(Rule $rule): RedirectResponse
    {
        $version = $rule->version;
        try {
            $rule->delete();
        } catch (FrozenRuleVersionException $e) {
            return back()->withErrors(['rule' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.rules.index', ['version' => $version])
            ->with('sakuga_toast', "Aturan {$rule->rule_code} dihapus.");
    }

    public function cloneVersion(Request $request, RuleManagementService $ruleManager): RedirectResponse
    {
        $validated = $request->validate([
            'source_version' => ['required', 'string', 'max:32'],
            'new_version' => ['required', 'string', 'max:32'],
        ]);

        try {
            $ruleManager->cloneVersion($validated['source_version'], $validated['new_version']);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['rule' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.rules.index', ['version' => $validated['new_version']])
            ->with('sakuga_toast', "Versi {$validated['new_version']} dikloning dari {$validated['source_version']}.");
    }

    public function activateVersion(string $version, RuleManagementService $ruleManager): RedirectResponse
    {
        try {
            $ruleManager->activateVersion($version);
        } catch (RuntimeException $e) {
            return back()->withErrors(['rule' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.rules.index', ['version' => $version])
            ->with('sakuga_toast', "Versi aturan {$version} diaktifkan.");
    }

    public function freezeVersion(string $version, RuleManagementService $ruleManager): RedirectResponse
    {
        try {
            $ruleManager->freezeVersion($version);
        } catch (FrozenRuleVersionException|InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['rule' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.rules.index', ['version' => $version])
            ->with('sakuga_done', "freeze-{$version}")
            ->with('sakuga_toast', "Versi aturan {$version} resmi dibekukan (Frozen).");
    }

    public function simulate(Request $request, RuleManagementService $ruleManager): View
    {
        $version = (string) ($request->input('version') ?: $ruleManager->activeVersion());
        $statuses = (array) $request->input('statuses', []);
        $scores = (array) $request->input('scores', []);

        $inputs = [];
        foreach (['K1', 'K2', 'K3', 'K4', 'K5'] as $code) {
            $inputs[$code] = [
                'status' => (string) ($statuses[$code] ?? 'terverifikasi'),
                'score' => isset($scores[$code]) && $scores[$code] !== '' ? (int) $scores[$code] : null,
            ];
        }

        $simulationResult = $ruleManager->simulateDryRun($version, $inputs);

        return $this->renderIndex($request, $ruleManager, $simulationResult, $version, $inputs);
    }

    /**
     * @param  array<string, mixed>|null  $simulationResult
     * @param  array<string, array<string, mixed>>|null  $simulationInputs
     */
    private function renderIndex(
        Request $request,
        RuleManagementService $ruleManager,
        ?array $simulationResult,
        ?string $overrideVersion = null,
        ?array $simulationInputs = null
    ): View {
        $versions = $ruleManager->versionsSummary();
        $selectedVersion = (string) ($overrideVersion ?: $request->query('version') ?: $ruleManager->activeVersion());
        $rules = Rule::query()->where('version', $selectedVersion)->orderBy('priority')->get();
        $selectedMeta = collect($versions)->firstWhere('version', $selectedVersion);

        return view('admin.rules.index', [
            'versions' => $versions,
            'selectedVersion' => $selectedVersion,
            'selectedMeta' => $selectedMeta,
            'rules' => $rules,
            'indicators' => Indicator::query()->orderBy('code')->get(),
            'simulationResult' => $simulationResult,
            'simulationInputs' => $simulationInputs,
        ]);
    }
}
