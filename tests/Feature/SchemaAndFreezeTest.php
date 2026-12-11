<?php

namespace Tests\Feature;

use App\Exceptions\FrozenRuleVersionException;
use App\Models\Indicator;
use App\Models\Recommendation;
use App\Models\Rule;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaAndFreezeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_nine_domain_tables_exist(): void
    {
        foreach ([
            'users',
            'indicators',
            'evidences',
            'rules',
            'evaluations',
            'inference_traces',
            'recommendations',
            'expert_validations',
            'sus_responses',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }
    }

    public function test_database_seeder_populates_users_indicators_v1_rules_and_recommendations(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThanOrEqual(1, User::where('role', User::ROLE_MAHASISWA)->count());
        $this->assertGreaterThanOrEqual(1, User::where('role', User::ROLE_PENILAI)->count());
        $this->assertGreaterThanOrEqual(1, User::where('role', User::ROLE_PAKAR)->count());
        $this->assertGreaterThanOrEqual(1, User::where('role', User::ROLE_ADMIN)->count());

        $this->assertSame(5, Indicator::count());
        $this->assertSame(3, Indicator::where('category', Indicator::CATEGORY_TEKNIS)->count());
        $this->assertSame(2, Indicator::where('category', Indicator::CATEGORY_NONTEKNIS)->count());
        $this->assertSame(5, Indicator::where('min_score', 70)->count());

        $rules = Rule::where('version', 'v1.0')->orderBy('priority')->get();
        $this->assertCount(11, $rules);
        $this->assertSame(11, $rules->where('is_active', true)->count());
        $this->assertSame(11, $rules->where('is_frozen', false)->count());

        foreach (['K1', 'K2', 'K3', 'K4', 'K5'] as $code) {
            $indicator = Indicator::where('code', $code)->firstOrFail();
            $this->assertGreaterThanOrEqual(1, Recommendation::where('indicator_id', $indicator->id)->count());
        }
    }

    public function test_frozen_rule_cannot_be_updated_or_deleted(): void
    {
        $this->seed(DatabaseSeeder::class);

        $rule = Rule::where('version', 'v1.0')->where('rule_code', 'R2')->firstOrFail();
        $rule->forceFill([
            'is_frozen' => true,
            'frozen_at' => now(),
        ])->saveQuietly();

        $this->expectException(FrozenRuleVersionException::class);
        $rule->update(['conclusion_category' => 'Modified']);
    }

    public function test_frozen_rule_cannot_be_deleted(): void
    {
        $this->seed(DatabaseSeeder::class);

        $rule = Rule::where('version', 'v1.0')->where('rule_code', 'R3')->firstOrFail();
        $rule->forceFill([
            'is_frozen' => true,
            'frozen_at' => now(),
        ])->saveQuietly();

        try {
            $rule->delete();
            $this->fail('Expected FrozenRuleVersionException was not thrown.');
        } catch (FrozenRuleVersionException $e) {
            $this->assertDatabaseHas('rules', ['id' => $rule->id, 'is_frozen' => true]);
        }
    }
}
