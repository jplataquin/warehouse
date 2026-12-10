<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\ItemType;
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

    public function test_admin_and_supervisor_do_not_see_print_items_in_navbar()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $responseAdmin = $this->actingAs($admin)->get(route('home'));
        $responseAdmin->assertOk();
        $responseAdmin->assertDontSee('Print Items');

        $supervisor = User::factory()->create(['role' => 'supervisor']);
        $responseSupervisor = $this->actingAs($supervisor)->get(route('home'));
        $responseSupervisor->assertOk();
        $responseSupervisor->assertDontSee('Print Items');
    }

    public function test_logger_and_viewer_see_print_items_in_navbar()
    {
        $logger = User::factory()->create(['role' => 'logger']);
        $responseLogger = $this->actingAs($logger)->get(route('home'));
        $responseLogger->assertOk();
        $responseLogger->assertSee('Print Items');

        $viewer = User::factory()->create(['role' => 'viewer']);
        $responseViewer = $this->actingAs($viewer)->get(route('home'));
        $responseViewer->assertOk();
        $responseViewer->assertSee('Print Items');
    }

    public function test_items_are_grouped_by_type_and_ordered_alphabetically()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $typeTools = ItemType::create([
            'name' => 'Tools',
            'base_behavior' => 'ASSET',
        ]);

        $typeBulk = ItemType::create([
            'name' => 'Bulk Material',
            'base_behavior' => 'BULK',
        ]);

        Item::create(['name' => 'Wrench', 'unit' => 'pcs', 'item_type_id' => $typeTools->id, 'is_approved' => true]);
        Item::create(['name' => 'Hammer', 'unit' => 'pcs', 'item_type_id' => $typeTools->id, 'is_approved' => true]);
        Item::create(['name' => 'Sand', 'unit' => 'bag', 'item_type_id' => $typeBulk->id, 'is_approved' => true]);
        Item::create(['name' => 'Cement', 'unit' => 'bag', 'item_type_id' => $typeBulk->id, 'is_approved' => true]);
        Item::create(['name' => 'Unapproved Item', 'unit' => 'pcs', 'item_type_id' => $typeTools->id, 'is_approved' => false]);

        $response = $this->actingAs($admin)->get(route('items.print'));

        $response->assertOk();

        // Check Type headers exist
        $response->assertSee('Type: Bulk Material');
        $response->assertSee('Type: Tools');

        // Check that within 'Bulk Material' table, items are ordered alphabetically (Cement before Sand)
        // And 'Tools' table (Hammer before Unapproved Item before Wrench)
        $response->assertSeeInOrder([
            'Type: Bulk Material',
            'Cement',
            'Sand',
            'Type: Tools',
            'Hammer',
            'Unapproved Item',
            'Wrench',
        ]);

        // Ensure Type column header was removed from the table headers
        $response->assertDontSee('<th>Type</th>', false);

        // Ensure page break rules exist so subsequent types start on a new page while first table does not break
        $response->assertSee('.type-section + .type-section', false);
        $response->assertSee('first-section', false);
        $response->assertDontSee('.type-section:not(:first-of-type)', false);
        $response->assertSee('page-break-before: always;', false);
        $response->assertSee('break-before: page;', false);

        // Ensure unapproved/pending items are included seamlessly without a Pending tag
        $response->assertSee('Unapproved Item');
        $response->assertDontSee('badge-pending');
        $response->assertDontSee('>Pending<', false);
    }
}
