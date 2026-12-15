<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'login' => 'admin',
            'name' => 'Administrateur',
            'email' => 'admin@parc.local',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $this->category = Category::create([
            'name' => 'Ordinateurs',
            'slug' => 'ordinateurs',
        ]);

        $this->post('/login', [
            'login' => 'admin',
            'password' => 'secret123',
        ]);
    }

    private function makeItem(int $quantity = 3): Item
    {
        return Item::create([
            'name' => 'Ordinateur portable',
            'category_id' => $this->category->id,
            'quantity' => $quantity,
            'status' => 'en_stock',
        ]);
    }

    public function test_assigning_then_releasing_restores_the_stock(): void
    {
        $item = $this->makeItem(3);

        $this->postJson("/api/items/{$item->id}/assign", [
            'assigned_to_type' => 'user',
            'assigned_to_name' => 'Alice',
            'quantity' => 2,
        ])->assertCreated();

        $item->refresh();
        $this->assertSame(1, $item->quantity);
        $this->assertSame('en_stock', $item->status);
        $this->assertSame(1, ItemAssignment::where('item_id', $item->id)->whereNull('returned_at')->count());

        $this->postJson("/api/items/{$item->id}/release")->assertOk();

        $item->refresh();
        $this->assertSame(3, $item->quantity);
        $this->assertSame('en_stock', $item->status);
        $this->assertSame(
            0,
            ItemAssignment::where('item_id', $item->id)->whereNull('returned_at')->count()
        );
    }

    public function test_a_partial_repair_can_be_returned(): void
    {
        $item = $this->makeItem(2);

        $this->postJson("/api/items/{$item->id}/movement", [
            'movement_type' => 'reparation',
            'reason' => 'Écran cassé',
            'movement_date' => now()->toDateTimeString(),
            'origin' => 'stock',
            'quantity' => 1,
        ])->assertCreated();

        $item->refresh();
        $this->assertSame(1, $item->quantity);
        // Une unité reste en stock : la ligne ne doit pas être marquée
        // entièrement « en réparation ».
        $this->assertSame('en_stock', $item->status);

        $this->postJson("/api/items/{$item->id}/movement", [
            'movement_type' => 'retour_reparation',
            'reason' => 'Réparation terminée',
            'movement_date' => now()->toDateTimeString(),
            'origin' => 'stock',
            'quantity' => 1,
        ])->assertCreated();

        $this->assertSame(2, $item->fresh()->quantity);
    }

    public function test_a_movement_cannot_exceed_available_stock(): void
    {
        $item = $this->makeItem(1);

        $this->postJson("/api/items/{$item->id}/movement", [
            'movement_type' => 'sortie',
            'reason' => 'Test',
            'movement_date' => now()->toDateTimeString(),
            'origin' => 'stock',
            'quantity' => 5,
        ])->assertStatus(422);

        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_assigning_cannot_exceed_available_stock(): void
    {
        $item = $this->makeItem(1);

        $this->postJson("/api/items/{$item->id}/assign", [
            'assigned_to_type' => 'user',
            'assigned_to_name' => 'Bob',
            'quantity' => 2,
        ])->assertStatus(422);

        $this->assertSame(1, $item->fresh()->quantity);
    }
}
