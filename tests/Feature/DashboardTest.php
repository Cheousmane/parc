<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\EquipmentChange;
use App\Models\Item;
use App\Models\ItemAssignment;
use App\Models\Location;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Category $category2;

    private Location $location;

    private Location $location2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create(['name' => 'Ordinateurs', 'slug' => 'ordinateurs']);
        $this->category2 = Category::create(['name' => 'Périphériques', 'slug' => 'peripheriques']);
        $this->location = Location::create(['name' => 'Direction', 'type' => 'service']);
        $this->location2 = Location::create(['name' => 'Agence', 'type' => 'service']);
    }

    private function login(string $role = 'admin'): User
    {
        $user = User::create([
            'login' => $role,
            'name' => ucfirst($role),
            'email' => $role . '@parc.local',
            'password' => 'secret123',
            'role' => $role,
        ]);

        $this->post('/login', [
            'login' => $role,
            'password' => 'secret123',
        ]);

        return $user;
    }

    private function makeItem(array $attributes = []): Item
    {
        return Item::create(array_merge([
            'name' => 'Équipement test',
            'category_id' => $this->category->id,
            'location_id' => $this->location->id,
            'quantity' => 1,
            'status' => 'en_stock',
        ], $attributes));
    }

    private function assign(Item $item, int $quantity, string $name = 'Alice'): ItemAssignment
    {
        return ItemAssignment::create([
            'item_id' => $item->id,
            'assigned_to_type' => 'user',
            'assigned_to_id' => $name,
            'assigned_to_name' => $name,
            'assigned_at' => now(),
            'quantity' => $quantity,
        ]);
    }

    private function move(Item $item, string $type, int $quantity, $date): StockMovement
    {
        return StockMovement::create([
            'item_id' => $item->id,
            'movement_type' => $type,
            'quantity' => $quantity,
            'reason' => 'Test',
            'movement_date' => $date,
        ]);
    }

    public function test_guests_cannot_access_dashboard_stats(): void
    {
        $this->getJson('/api/dashboard/stats')->assertStatus(401);
    }

    public function test_a_regular_user_can_read_dashboard_stats(): void
    {
        $this->login('user');

        $this->getJson('/api/dashboard/stats')->assertOk();
    }

    public function test_kpis_are_computed_from_real_physical_units(): void
    {
        $this->login();

        $item1 = $this->makeItem(['quantity' => 5, 'status' => 'en_stock']);
        $item2 = $this->makeItem(['quantity' => 0, 'status' => 'affecte']);
        $this->assign($item2, 3);

        $item3 = $this->makeItem([
            'category_id' => $this->category2->id,
            'location_id' => $this->location2->id,
            'quantity' => 0,
            'status' => 'en_reparation',
        ]);
        $this->move($item3, 'reparation', 2, now());

        $this->makeItem(['quantity' => 0, 'status' => 'reforme']);
        $this->makeItem(['quantity' => 0, 'status' => 'perdu']);

        $item5 = $this->makeItem([
            'category_id' => $this->category2->id,
            'location_id' => $this->location2->id,
            'quantity' => 2,
            'status' => 'en_stock',
        ]);
        $this->assign($item5, 1);

        $res = $this->getJson('/api/dashboard/stats')->assertOk();
        $data = $res->json('data');

        $this->assertSame(13, $data['kpis']['total']);
        $this->assertSame(7, $data['kpis']['available']);
        $this->assertSame(4, $data['kpis']['assigned']);
        $this->assertSame(2, $data['kpis']['maintenance']);
        $this->assertSame(53.8, $data['kpis']['availability_rate']);
        $this->assertSame(30.8, $data['kpis']['assignment_rate']);
        $this->assertSame('Parc actif · temps réel', $data['kpis']['source']);

        // Distribution par état
        $distribution = collect($data['asset_distribution'])->keyBy('key');
        $this->assertSame(7, $distribution['available']['value']);
        $this->assertSame(4, $distribution['assigned']['value']);
        $this->assertSame(2, $distribution['maintenance']['value']);

        // Alias de compatibilité
        $this->assertSame(13, $data['stock']['total']);
        $this->assertSame(7, $data['stock']['en_stock']);
        $this->assertSame(4, $data['stock']['affecte']);
        $this->assertSame(2, $data['stock']['en_reparation']);
        $this->assertSame(1, $data['stock']['reforme']);
        $this->assertSame(1, $data['stock']['perdu']);
    }

    public function test_distributions_by_category_and_department_use_active_units(): void
    {
        $this->login();

        $this->makeItem(['quantity' => 5]);
        $item = $this->makeItem(['quantity' => 0, 'status' => 'affecte']);
        $this->assign($item, 3);
        $this->makeItem([
            'category_id' => $this->category2->id,
            'location_id' => $this->location2->id,
            'quantity' => 2,
        ]);

        $data = $this->getJson('/api/dashboard/stats')->assertOk()->json('data');

        $categories = collect($data['category_distribution'])->keyBy('category_id');
        $this->assertSame(8, $categories[$this->category->id]['value']);
        $this->assertSame(5, $categories[$this->category->id]['available']);
        $this->assertSame(3, $categories[$this->category->id]['assigned']);
        $this->assertSame(2, $categories[$this->category2->id]['value']);

        $departments = collect($data['department_distribution'])->keyBy('location_id');
        $this->assertSame(8, $departments[$this->location->id]['value']);
        $this->assertSame(2, $departments[$this->location2->id]['value']);
    }

    public function test_filters_restrict_instant_kpis(): void
    {
        $this->login();

        $this->makeItem(['quantity' => 5]);
        $item2 = $this->makeItem([
            'category_id' => $this->category2->id,
            'location_id' => $this->location2->id,
            'quantity' => 0,
            'status' => 'affecte',
        ]);
        $this->assign($item2, 3);
        $item3 = $this->makeItem([
            'category_id' => $this->category2->id,
            'location_id' => $this->location2->id,
            'quantity' => 0,
            'status' => 'en_reparation',
        ]);
        $this->move($item3, 'reparation', 2, now());

        $byDepartment = $this->getJson('/api/dashboard/stats?department_id=' . $this->location2->id)
            ->assertOk()->json('data');
        $this->assertSame(5, $byDepartment['kpis']['total']);
        $this->assertSame(3, $byDepartment['kpis']['assigned']);
        $this->assertSame(2, $byDepartment['kpis']['maintenance']);

        $byCategory = $this->getJson('/api/dashboard/stats?category_id=' . $this->category2->id)
            ->assertOk()->json('data');
        $this->assertSame(5, $byCategory['kpis']['total']);

        $byStatus = $this->getJson('/api/dashboard/stats?status=en_reparation')
            ->assertOk()->json('data');
        $this->assertSame(2, $byStatus['kpis']['total']);
        $this->assertSame(2, $byStatus['kpis']['maintenance']);
    }

    public function test_instant_kpis_are_not_recalculated_from_the_selected_period(): void
    {
        $this->login();
        $this->makeItem(['quantity' => 3]);

        $data = $this->getJson('/api/dashboard/stats?from_date=2020-01-01&to_date=2020-01-31')
            ->assertOk()->json('data');

        $this->assertSame(3, $data['kpis']['available']);
        $this->assertSame(0, $data['change_activity']['total']);
        $this->assertSame('2020-01-01', $data['meta']['period']['from_date']);
    }

    public function test_movement_evolution_respects_dates_and_filters(): void
    {
        $this->login();

        $item1 = $this->makeItem(['quantity' => 10]);
        $item2 = $this->makeItem([
            'location_id' => $this->location2->id,
            'category_id' => $this->category2->id,
            'quantity' => 10,
        ]);

        $this->move($item1, 'entree', 4, '2026-01-10 10:00:00');
        $this->move($item1, 'sortie', 2, '2026-01-20 10:00:00');
        $this->move($item2, 'entree', 3, '2026-02-05 10:00:00');
        $this->move($item1, 'entree', 9, '2026-03-01 10:00:00');

        $data = $this->getJson('/api/dashboard/stats?from_date=2026-01-01&to_date=2026-02-28')
            ->assertOk()->json('data');

        $evolution = $data['movement_evolution'];
        $this->assertSame('month', $evolution['granularity']);
        $this->assertSame(['2026-01', '2026-02'], $evolution['keys']);
        $this->assertSame([4, 3], $evolution['datasets']['entree']);
        $this->assertSame([2, 0], $evolution['datasets']['sortie']);
        $this->assertSame([0, 0], $evolution['datasets']['retour']);
        $this->assertSame([0, 0], $evolution['datasets']['transfert']);
        $this->assertSame(7, $evolution['totals']['entree']);
        $this->assertSame(2, $evolution['totals']['sortie']);

        $filtered = $this->getJson('/api/dashboard/stats?from_date=2026-01-01&to_date=2026-02-28&department_id=' . $this->location2->id)
            ->assertOk()->json('data');
        $this->assertSame([0, 3], $filtered['movement_evolution']['datasets']['entree']);
    }

    public function test_change_activity_and_legacy_contract_keys(): void
    {
        $this->login();

        EquipmentChange::create([
            'equipment_type' => 'clavier', 'equipment_name' => 'Clavier A', 'replacement_reason' => 'défaut',
            'change_date' => '2026-02-10 09:00:00', 'changed_by' => 'Tech', 'status' => 'approved',
        ]);
        EquipmentChange::create([
            'equipment_type' => 'souris', 'equipment_name' => 'Souris B', 'replacement_reason' => 'usure',
            'change_date' => '2026-02-15 09:00:00', 'changed_by' => 'Tech', 'status' => 'pending',
        ]);
        EquipmentChange::create([
            'equipment_type' => 'clavier', 'equipment_name' => 'Clavier C', 'replacement_reason' => 'usure',
            'change_date' => '2026-01-10 09:00:00', 'changed_by' => 'Tech', 'status' => 'rejected',
        ]);

        $data = $this->getJson('/api/dashboard/stats?from_date=2026-02-01&to_date=2026-02-28&prev_from_date=2026-01-01&prev_to_date=2026-01-31')
            ->assertOk()->json('data');

        $this->assertSame(2, $data['change_activity']['total']);
        $this->assertSame(1, $data['change_activity']['approved']);
        $this->assertSame(1, $data['change_activity']['pending_in_period']);
        $this->assertSame(1, $data['change_activity']['pending_total']);
        $this->assertSame(1, $data['change_activity']['prev_total']);
        $this->assertSame(0, $data['change_activity']['rejected']);
        $this->assertSame(1, $data['change_activity']['most_replaced']['count']);

        // Alias historiques toujours présents
        $this->assertSame(2, $data['total']);
        $this->assertSame(1, $data['approved']);
        $this->assertSame(1, $data['pending']);
        $this->assertSame(1, $data['prev_total']);
        $this->assertSame($data['change_activity']['labels'], $data['chart_labels']);
        $this->assertSame($data['change_activity']['values'], $data['chart_values']);
        $this->assertSame($data['change_activity']['most_replaced'], $data['most_replaced']);
        $this->assertNotEmpty($data['recent_changes']);
    }

    public function test_alerts_and_activity_feeds_are_based_on_real_records(): void
    {
        $this->login();

        $low = $this->makeItem(['name' => 'Souris bas stock', 'quantity' => 1, 'status' => 'en_stock']);
        $expiring = $this->makeItem([
            'name' => 'PC garantie proche', 'quantity' => 5,
            'warranty_expiry' => Carbon::today()->addDays(10)->toDateString(),
        ]);
        $expired = $this->makeItem([
            'name' => 'PC garantie expirée', 'quantity' => 5,
            'warranty_expiry' => Carbon::today()->subDays(5)->toDateString(),
        ]);
        $repair = $this->makeItem(['name' => 'Écran SAV', 'quantity' => 0, 'status' => 'en_reparation']);

        EquipmentChange::create([
            'equipment_type' => 'clavier', 'equipment_name' => 'Clavier en attente', 'replacement_reason' => 'défaut',
            'change_date' => now(), 'changed_by' => 'Tech', 'status' => 'pending',
        ]);
        $this->move($low, 'sortie', 1, now());
        AuditLog::log($low, 'created', null, ['name' => $low->name], 'Testeur');

        $data = $this->getJson('/api/dashboard/stats')->assertOk()->json('data');

        $this->assertSame(1, $data['alerts']['low_stock']);
        $this->assertSame(1, $data['alerts']['warranty_expiring']);
        $this->assertSame(1, $data['alerts']['warranty_expired']);
        $this->assertSame(1, $data['alerts']['in_repair']);
        $this->assertSame(1, $data['alerts']['pending_changes']);
        $this->assertSame(0, $data['alerts']['overdue_interventions']);

        $this->assertSame($low->id, $data['alerts']['items']['low_stock'][0]['id']);
        $this->assertSame($expiring->id, $data['alerts']['items']['warranty_expiring'][0]['id']);
        $this->assertSame($expired->id, $data['alerts']['items']['warranty_expired'][0]['id']);
        $this->assertSame($repair->id, $data['alerts']['items']['in_repair'][0]['id']);
        $this->assertCount(1, $data['pending_approvals']);
        $this->assertCount(1, $data['recent_movements']);
        $this->assertNotEmpty($data['recent_activities']);
        $this->assertSame('/stock/items', $data['recent_activities'][0]['target']);
    }

    public function test_dashboard_cache_is_invalidated_after_a_business_mutation(): void
    {
        $this->login();
        $this->makeItem(['quantity' => 2]);

        $first = $this->getJson('/api/dashboard/stats')->assertOk()->json('data');
        $this->assertSame(2, $first['kpis']['total']);

        // Le cache doit servir la même valeur sans nouvelle écriture.
        $cached = $this->getJson('/api/dashboard/stats')->assertOk()->json('data');
        $this->assertSame(2, $cached['kpis']['total']);

        // Création d'un équipement => invalidation de la version du cache.
        $this->makeItem(['quantity' => 4]);

        $fresh = $this->getJson('/api/dashboard/stats')->assertOk()->json('data');
        $this->assertSame(6, $fresh['kpis']['total']);
        $this->assertGreaterThan($first['meta']['cache_version'], $fresh['meta']['cache_version']);
    }

    public function test_invalid_dashboard_filters_are_rejected(): void
    {
        $this->login();

        $this->getJson('/api/dashboard/stats?status=invalide')
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->getJson('/api/dashboard/stats?department_id=9999')
            ->assertStatus(422)
            ->assertJsonValidationErrors('department_id');

        $this->getJson('/api/dashboard/stats?from_date=2026-02-01&to_date=2026-01-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors('to_date');
    }
}
