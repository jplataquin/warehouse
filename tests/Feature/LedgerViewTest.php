<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Ledger;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LedgerViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_item_shows_up_in_create_ledger_view()
    {
        $user = User::factory()->create(['role' => 'logger']);
        $item = Item::create([
            'name' => 'Bulk Item Test',
            'type' => 'BULK',
            'unit' => 'Units',
        ]);
        $warehouse = Warehouse::create(['name' => 'Test WH', 'type' => 'CENTRAL', 'status' => 'ACTIVE']);
        $user->warehouses()->attach($warehouse);

        $response = $this->actingAs($user)->get(route('ledgers.create', ['warehouse_id' => $warehouse->id]));

        $response->assertStatus(200);
        $response->assertSee('Bulk Item Test Units (BULK)');
    }

    public function test_admin_can_search_items_in_ledger_after_selecting_warehouse()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $warehouse = Warehouse::create(['name' => 'Main Warehouse', 'type' => 'CENTRAL', 'status' => 'ACTIVE']);

        $item1 = Item::create([
            'name' => 'Heavy Excavator',
            'type' => 'ASSET',
            'unit' => 'UNIT',
        ]);

        $item2 = Item::create([
            'name' => 'Safety Gloves',
            'type' => 'BULK',
            'unit' => 'PAIR',
        ]);

        // Put both items in the warehouse using ledger entries
        Ledger::create([
            'type' => 'IN',
            'action' => 'DELIVERY',
            'item_id' => $item1->id,
            'quantity' => 1,
            'warehouse_id' => $warehouse->id,
            'status' => 'APPROVED',
            'po_number' => 'PO1',
            'delivery_receipt' => 'DR1',
        ]);

        Ledger::create([
            'type' => 'IN',
            'action' => 'DELIVERY',
            'item_id' => $item2->id,
            'quantity' => 10,
            'warehouse_id' => $warehouse->id,
            'status' => 'APPROVED',
            'po_number' => 'PO2',
            'delivery_receipt' => 'DR2',
        ]);

        // 1. Visit without search
        $response = $this->actingAs($admin)->get(route('ledgers.index', ['warehouse_id' => $warehouse->id]));
        $response->assertStatus(200);
        $response->assertSee('Heavy Excavator');
        $response->assertSee('Safety Gloves');
        $response->assertSee('Search Item');

        // 2. Visit with search for 'Excavator'
        $response = $this->actingAs($admin)->get(route('ledgers.index', [
            'warehouse_id' => $warehouse->id,
            'item_search' => 'Excavator',
        ]));
        $response->assertStatus(200);
        $response->assertSee('Heavy Excavator');
        $response->assertDontSee('Safety Gloves');

        // 3. Visit with search for 'Gloves'
        $response = $this->actingAs($admin)->get(route('ledgers.index', [
            'warehouse_id' => $warehouse->id,
            'item_search' => 'Gloves',
        ]));
        $response->assertStatus(200);
        $response->assertDontSee('Heavy Excavator');
        $response->assertSee('Safety Gloves');
    }

    public function test_sub_warehouse_text_format_in_ledger_warehouse_select()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $parent = Warehouse::create(['name' => 'Parent Warehouse', 'type' => 'CENTRAL', 'status' => 'ACTIVE']);
        $sub = Warehouse::create([
            'name' => 'Sub Warehouse',
            'type' => 'SITE',
            'status' => 'ACTIVE',
            'parent_id' => $parent->id,
        ]);

        $response = $this->actingAs($admin)->get(route('ledgers.index'));

        $response->assertStatus(200);
        // It should display Parent Warehouse > Sub Warehouse for the sub warehouse
        $response->assertSee('Parent Warehouse &gt; Sub Warehouse', false);
    }

    public function test_logger_ledger_index_view_shows_id_column_after_date()
    {
        $logger = User::factory()->create(['role' => 'logger']);
        $warehouse = Warehouse::create(['name' => 'Logger WH', 'type' => 'CENTRAL', 'status' => 'ACTIVE']);
        $logger->warehouses()->attach($warehouse);

        $item = Item::create([
            'name' => 'Test Item',
            'type' => 'BULK',
            'unit' => 'Units',
        ]);

        $ledger = Ledger::create([
            'entry_date' => now(),
            'type' => 'IN',
            'action' => 'DELIVERY',
            'item_id' => $item->id,
            'quantity' => 25,
            'warehouse_id' => $warehouse->id,
            'status' => 'APPROVED',
            'remarks' => 'Test delivery entry',
        ]);

        $response = $this->actingAs($logger)->get(route('ledgers.index', [
            'warehouse_id' => $warehouse->id,
            'item_id' => $item->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('<th class="ps-4">Date</th>', false);
        $response->assertSee('<th>ID</th>', false);
        $response->assertSee("#{$ledger->id}");
    }

    public function test_admin_item_history_view_has_quick_ledger_modal_and_hotkey_listener()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $warehouse = Warehouse::create(['name' => 'Main WH', 'type' => 'CENTRAL', 'status' => 'ACTIVE']);
        $item = Item::create([
            'name' => 'Drill Bit',
            'type' => 'BULK',
            'unit' => 'pcs',
        ]);

        $ledger = Ledger::create([
            'entry_date' => now(),
            'type' => 'IN',
            'action' => 'DELIVERY',
            'item_id' => $item->id,
            'quantity' => 50,
            'warehouse_id' => $warehouse->id,
            'status' => 'APPROVED',
            'remarks' => 'Drill bits delivery',
        ]);

        $response = $this->actingAs($admin)->get(route('ledgers.item_history', [
            'warehouse' => $warehouse->id,
            'item' => $item->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('id="quickLedgerModal"', false);
        $response->assertSee('id="quick-ledger-form"', false);
        $response->assertSee('id="quick-ledger-id-input"', false);
        $response->assertSee('Shift+Alt+F');
        $response->assertSee('e.shiftKey && e.altKey', false);
        $response->assertSee('/ledgers/${encodeURIComponent(ledgerId)}', false);

        // Verify the target ledger display page exists and is accessible
        $showResponse = $this->actingAs($admin)->get(route('ledgers.show', $ledger));
        $showResponse->assertStatus(200);
        $showResponse->assertSee("#{$ledger->id}");
    }

    public function test_logger_view_item_ledger_shows_error_banner_when_negative_balance_discrepancy_exists()
    {
        $logger = User::factory()->create(['role' => 'logger']);
        $warehouse = Warehouse::create(['name' => 'Logger Central', 'type' => 'CENTRAL', 'status' => 'ACTIVE']);
        $logger->warehouses()->attach($warehouse);

        $item = Item::create([
            'name' => 'Generators',
            'type' => 'ASSET',
            'unit' => 'unit',
        ]);

        // Out movement with no prior in movement => negative balance
        $negativeLedger = Ledger::create([
            'entry_date' => now(),
            'type' => 'OUT',
            'action' => 'ALLOCATE',
            'item_id' => $item->id,
            'quantity' => 1,
            'warehouse_id' => $warehouse->id,
            'status' => 'APPROVED',
        ]);

        $response = $this->actingAs($logger)->get(route('ledgers.index', [
            'warehouse_id' => $warehouse->id,
            'item_id' => $item->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Item Ledger');
        $response->assertSee('Negative Balance Anomaly Detected');
        $response->assertSee("Entry <strong>#{$negativeLedger->id}</strong>", false);
        $response->assertSee(route('ledgers.show', $negativeLedger->id));
        $response->assertDontSee('No discrepancy was found');
    }

    public function test_logger_view_item_ledger_shows_green_banner_when_no_discrepancy_exists()
    {
        $logger = User::factory()->create(['role' => 'logger']);
        $warehouse = Warehouse::create(['name' => 'Logger Central 2', 'type' => 'CENTRAL', 'status' => 'ACTIVE']);
        $logger->warehouses()->attach($warehouse);

        $item = Item::create([
            'name' => 'Safety Boots',
            'type' => 'BULK',
            'unit' => 'pairs',
        ]);

        // In movement followed by partial out movement => balance stays positive
        Ledger::create([
            'entry_date' => now()->subDay(),
            'type' => 'IN',
            'action' => 'DELIVERY',
            'item_id' => $item->id,
            'quantity' => 10,
            'warehouse_id' => $warehouse->id,
            'status' => 'APPROVED',
        ]);

        Ledger::create([
            'entry_date' => now(),
            'type' => 'OUT',
            'action' => 'ALLOCATE',
            'item_id' => $item->id,
            'quantity' => 4,
            'warehouse_id' => $warehouse->id,
            'status' => 'APPROVED',
        ]);

        $response = $this->actingAs($logger)->get(route('ledgers.index', [
            'warehouse_id' => $warehouse->id,
            'item_id' => $item->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Item Ledger');
        $response->assertDontSee('Negative Balance Anomaly Detected');
        $response->assertSee('Diagnostic Check Passed');
        $response->assertSee('No discrepancy was found');
    }

    public function test_negative_running_balance_has_red_text_in_item_history()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $warehouse = Warehouse::create(['name' => 'Balance WH', 'type' => 'CENTRAL', 'status' => 'ACTIVE']);
        $item = Item::create(['name' => 'Deficit Item', 'type' => 'BULK', 'unit' => 'kg']);

        // Create an OUT entry without prior stock causing a negative balance
        $ledger = Ledger::create([
            'entry_date' => now(),
            'type' => 'OUT',
            'action' => 'ALLOCATE',
            'item_id' => $item->id,
            'quantity' => 15,
            'warehouse_id' => $warehouse->id,
            'status' => 'APPROVED',
        ]);

        $response = $this->actingAs($admin)->get(route('ledgers.item_history', [
            'warehouse' => $warehouse->id,
            'item' => $item->id,
        ]));

        $response->assertStatus(200);
        // Verify that the negative balance renders with the text-danger class
        $response->assertSee('text-danger');
        $response->assertSee('-15.00');
        $response->assertSee('Stock on Hand');
    }

    public function test_print_ledger_report_separates_qty_into_in_and_out_columns_with_totals()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $supervisor = User::factory()->create(['role' => 'supervisor']);
        $logger = User::factory()->create(['role' => 'logger']);

        $warehouse = Warehouse::create(['name' => 'Report WH', 'type' => 'CENTRAL', 'status' => 'ACTIVE']);
        $logger->warehouses()->attach($warehouse);

        $item = Item::create(['name' => 'Cement Bags', 'type' => 'BULK', 'unit' => 'bags']);

        // In 50
        Ledger::create([
            'entry_date' => '2026-01-01',
            'type' => 'IN',
            'action' => 'DELIVERY',
            'item_id' => $item->id,
            'quantity' => 50,
            'warehouse_id' => $warehouse->id,
            'status' => 'APPROVED',
        ]);

        // In 25
        Ledger::create([
            'entry_date' => '2026-01-02',
            'type' => 'IN',
            'action' => 'DELIVERY',
            'item_id' => $item->id,
            'quantity' => 25,
            'warehouse_id' => $warehouse->id,
            'status' => 'APPROVED',
        ]);

        // Out 15
        Ledger::create([
            'entry_date' => '2026-01-03',
            'type' => 'OUT',
            'action' => 'ALLOCATE',
            'item_id' => $item->id,
            'quantity' => 15,
            'warehouse_id' => $warehouse->id,
            'status' => 'APPROVED',
        ]);

        foreach ([$admin, $supervisor, $logger] as $user) {
            $response = $this->actingAs($user)->get(route('ledgers.item_history.print', [
                'warehouse' => $warehouse->id,
                'item' => $item->id,
            ]));

            $response->assertStatus(200);
            $response->assertSee('>IN</th>', false);
            $response->assertSee('>OUT</th>', false);
            $response->assertDontSee('>Qty</th>', false);

            $this->assertEquals(75, $response->viewData('totalIn'));
            $this->assertEquals(15, $response->viewData('totalOut'));

            // Verify sum total row values
            $response->assertSee('Total:');
            $response->assertSee('75.00');
            $response->assertSee('15.00');
        }
    }

    public function test_item_history_view_separates_qty_into_in_and_out_columns_with_totals()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $supervisor = User::factory()->create(['role' => 'supervisor']);
        $logger = User::factory()->create(['role' => 'logger']);

        $warehouse = Warehouse::create(['name' => 'History WH', 'type' => 'CENTRAL', 'status' => 'ACTIVE']);
        $logger->warehouses()->attach($warehouse);

        $item = Item::create(['name' => 'Steel Rods', 'type' => 'BULK', 'unit' => 'pcs']);

        Ledger::create([
            'entry_date' => '2026-02-01',
            'type' => 'IN',
            'action' => 'DELIVERY',
            'item_id' => $item->id,
            'quantity' => 100,
            'warehouse_id' => $warehouse->id,
            'status' => 'APPROVED',
        ]);

        Ledger::create([
            'entry_date' => '2026-02-02',
            'type' => 'OUT',
            'action' => 'ALLOCATE',
            'item_id' => $item->id,
            'quantity' => 40,
            'warehouse_id' => $warehouse->id,
            'status' => 'APPROVED',
        ]);

        foreach ([$admin, $supervisor, $logger] as $user) {
            $response = $this->actingAs($user)->get(route('ledgers.item_history', [
                'warehouse' => $warehouse->id,
                'item' => $item->id,
            ]));

            $response->assertStatus(200);
            $response->assertSee('>IN</th>', false);
            $response->assertSee('>OUT</th>', false);
            $response->assertDontSee('<th>Qty</th>', false);

            $this->assertEquals(100, $response->viewData('totalIn'));
            $this->assertEquals(40, $response->viewData('totalOut'));

            // Verify sum total row values in footer
            $response->assertSee('Total:');
            $response->assertSee('100.00');
            $response->assertSee('40.00');
        }
    }

    public function test_print_ledger_report_displays_from_and_to_period_filters()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $warehouse = Warehouse::create(['name' => 'Period WH', 'type' => 'CENTRAL', 'status' => 'ACTIVE']);
        $item = Item::create(['name' => 'Paint Can', 'type' => 'BULK', 'unit' => 'can']);

        // 1. With start_date and end_date query parameters
        $responseFiltered = $this->actingAs($admin)->get(route('ledgers.item_history.print', [
            'warehouse' => $warehouse->id,
            'item' => $item->id,
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-31',
        ]));

        $responseFiltered->assertStatus(200);
        $responseFiltered->assertSee('Period Filter');
        $responseFiltered->assertSee('FROM:');
        $responseFiltered->assertSee('Mar 01, 2026');
        $responseFiltered->assertSee('TO:');
        $responseFiltered->assertSee('Mar 31, 2026');

        // 2. Without dates (defaults to Beginning and Present)
        $responseUnfiltered = $this->actingAs($admin)->get(route('ledgers.item_history.print', [
            'warehouse' => $warehouse->id,
            'item' => $item->id,
        ]));

        $responseUnfiltered->assertStatus(200);
        $responseUnfiltered->assertSee('Period Filter');
        $responseUnfiltered->assertSee('FROM:');
        $responseUnfiltered->assertSee('Beginning');
        $responseUnfiltered->assertSee('TO:');
        $responseUnfiltered->assertSee('Present');
    }
}
