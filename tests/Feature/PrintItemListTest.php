<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrintItemListTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_print_page()
    {
        $response = $this->get(route('items.print'));
        $response->assertRedirect(route('login'));
    }

    public function test_admin_can_access_print_page()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($admin)->get(route('items.print'));
        $response->assertOk();
        $response->assertViewIs('supervisor.items.print');
    }

    public function test_supervisor_can_access_print_page()
    {
        $supervisor = User::factory()->create(['role' => 'supervisor']);
        $response = $this->actingAs($supervisor)->get(route('items.print'));
        $response->assertOk();
        $response->assertViewIs('supervisor.items.print');
    }

    public function test_logger_can_access_print_page()
    {
        $logger = User::factory()->create(['role' => 'logger']);
        $response = $this->actingAs($logger)->get(route('items.print'));
        $response->assertOk();
        $response->assertViewIs('supervisor.items.print');
    }

    public function test_items_are_ordered_alphabetically()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $itemType = \App\Models\ItemType::create([
            'name' => 'General Supply',
            'base_behavior' => 'BULK',
        ]);

        Item::create(['name' => 'Zebra Pen', 'unit' => 'pcs', 'item_type_id' => $itemType->id, 'is_approved' => true]);
        Item::create(['name' => 'Apple Laptop', 'unit' => 'pcs', 'item_type_id' => $itemType->id, 'is_approved' => true]);
        Item::create(['name' => 'Banana Box', 'unit' => 'box', 'item_type_id' => $itemType->id, 'is_approved' => true]);
        Item::create(['name' => 'Unapproved Item', 'unit' => 'pcs', 'item_type_id' => $itemType->id, 'is_approved' => false]);

        $response = $this->actingAs($admin)->get(route('items.print'));

        $response->assertOk();
        $response->assertSeeInOrder(['Apple Laptop', 'Banana Box', 'Zebra Pen']);
        $response->assertDontSee('Unapproved Item');
    }
}
