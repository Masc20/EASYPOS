<?php

namespace Tests\Feature;

use App\Domains\Identity\Models\User;
use App\Domains\Kitchen\Actions\ClaimKitchenTicketAction;
use App\Domains\Kitchen\Actions\RecallKitchenTicketAction;
use App\Domains\Kitchen\Actions\ToggleKitchenItemStatusAction;
use App\Domains\Kitchen\Actions\ToggleKitchenTicketPriorityAction;
use App\Domains\Kitchen\Actions\UpdateKitchenTicketStatusAction;
use App\Domains\Kitchen\Livewire\KitchenDisplay;
use App\Domains\Kitchen\Models\KitchenTicket;
use App\Domains\Menu\Models\Meal;
use App\Domains\PointOfSale\Actions\CreateOrderAction;
use App\Domains\PointOfSale\Actions\ProcessPaymentAction;
use App\Support\Enums\KitchenTicketItemStatus;
use App\Support\Enums\KitchenTicketStatus;
use App\Support\Enums\StaffRole;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class KitchenTest extends TestCase
{
    use RefreshDatabase;

    protected User $cook;

    protected User $cashier;

    protected User $chef;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(MenuSeeder::class);

        $this->cook = User::where('emp_id', 'B01-COK-001')->firstOrFail();
        $this->cashier = User::where('emp_id', 'B01-CSH-001')->firstOrFail();
        $this->chef = User::where('emp_id', 'B01-CHF-001')->firstOrFail();
    }

    protected function createPaidOrderWithKitchenTicket(string $orderType = 'dine_in', string $tableNumber = '5'): KitchenTicket
    {
        $meal = Meal::firstOrFail();

        $createOrderAction = app(CreateOrderAction::class);
        $order = $createOrderAction->execute([
            'cashier_id' => $this->cashier->id,
            'branch_id' => $this->cashier->branch_id ?? 1,
            'order_type' => $orderType,
            'table_number' => $tableNumber,
            'items' => [
                [
                    'meal_id' => $meal->id,
                    'quantity' => 2,
                    'unit_price' => (float) $meal->price,
                    'special_instructions' => 'Extra crispy',
                ],
            ],
        ]);

        $processPaymentAction = app(ProcessPaymentAction::class);
        $processPaymentAction->execute($order, [
            'payment_method' => 'cash',
            'amount_tendered' => (float) $order->total_amount + 50.00,
            'cashier_id' => $this->cashier->id,
        ]);

        return KitchenTicket::where('order_id', $order->id)->firstOrFail();
    }

    public function test_cook_can_view_kitchen_display(): void
    {
        $response = $this->actingAs($this->cook)->get('/kitchen');

        $response->assertStatus(200);
        $response->assertSee('Kitchen Display System (KDS)');
        $response->assertSee('Live Queue');
    }

    public function test_cashier_is_forbidden_from_accessing_kitchen(): void
    {
        $response = $this->actingAs($this->cashier)->get('/kitchen');

        $response->assertStatus(403);
    }

    public function test_incoming_pos_ticket_appears_in_new_orders(): void
    {
        $ticket = $this->createPaidOrderWithKitchenTicket();

        Livewire::actingAs($this->cook)
            ->test(KitchenDisplay::class)
            ->assertSee($ticket->ticket_number)
            ->assertSee('Table 5')
            ->assertSee('Extra crispy')
            ->assertSee('Start Cooking');
    }

    public function test_cook_can_claim_ticket_and_transition_to_in_prep(): void
    {
        $ticket = $this->createPaidOrderWithKitchenTicket();

        Livewire::actingAs($this->cook)
            ->test(KitchenDisplay::class)
            ->call('claimTicket', $ticket->id)
            ->assertSee('Tap each dish when done')
            ->assertDontSee('Mark Ready');

        $ticket->refresh();
        $this->assertEquals('in_prep', $ticket->status);
        $this->assertEquals($this->cook->id, $ticket->cook_id);
        $this->assertNotNull($ticket->started_at);
        $this->assertEquals('cooking', $ticket->items->first()->status);
    }

    public function test_cook_can_toggle_individual_item_status(): void
    {
        $ticket = $this->createPaidOrderWithKitchenTicket();
        $this->actingAs($this->cook);
        app(ClaimKitchenTicketAction::class)->execute($ticket, $this->cook);

        $item = $ticket->items->first();
        $this->assertEquals('cooking', $item->status);

        Livewire::actingAs($this->cook)
            ->test(KitchenDisplay::class)
            ->call('toggleItem', $item->id);

        $item->refresh();
        $this->assertEquals('done', $item->status);
        $this->assertNotNull($item->completed_at);

        // When all items are done, ticket auto advances to ready
        $ticket->refresh();
        $this->assertEquals('ready', $ticket->status);
    }

    public function test_kitchen_display_does_not_expose_mark_ready_button_or_action(): void
    {
        $ticket = $this->createPaidOrderWithKitchenTicket();
        $this->actingAs($this->cook);
        app(ClaimKitchenTicketAction::class)->execute($ticket, $this->cook);

        $component = Livewire::actingAs($this->cook)
            ->test(KitchenDisplay::class)
            ->assertDontSee('Mark Ready')
            ->assertDontSeeHtml('wire:click="markReady(');

        try {
            $component->call('markReady', $ticket->id);
            $this->fail('Expected MethodNotFoundException when calling removed markReady action');
        } catch (\Livewire\Exceptions\MethodNotFoundException) {
            $this->assertTrue(true);
        }

        $ticket->refresh();
        $this->assertEquals('in_prep', $ticket->status);
        $this->assertNull($ticket->ready_at);
    }

    public function test_cook_or_runner_can_mark_ticket_served_and_completes_order(): void
    {
        $ticket = $this->createPaidOrderWithKitchenTicket();
        $this->actingAs($this->cook);
        app(UpdateKitchenTicketStatusAction::class)->execute($ticket, 'ready');

        Livewire::actingAs($this->cook)
            ->test(KitchenDisplay::class)
            ->call('markServed', $ticket->id);

        $ticket->refresh();
        $this->assertEquals('served', $ticket->status);
        $this->assertNotNull($ticket->served_at);

        // Associated order is completed
        $this->assertEquals('completed', $ticket->order->status);
        $this->assertNotNull($ticket->order->completed_at);
    }

    public function test_cook_can_recall_a_served_ticket(): void
    {
        $ticket = $this->createPaidOrderWithKitchenTicket();
        $this->actingAs($this->cook);
        app(UpdateKitchenTicketStatusAction::class)->execute($ticket, 'served');
        $this->assertEquals('completed', $ticket->order->status);

        Livewire::actingAs($this->cook)
            ->test(KitchenDisplay::class)
            ->call('recallTicket', $ticket->id);

        $ticket->refresh();
        $this->assertEquals('ready', $ticket->status);
        $this->assertNull($ticket->served_at);
        $this->assertEquals('in_kitchen', $ticket->order->status);
    }

    public function test_cook_can_toggle_priority_to_rush(): void
    {
        $ticket = $this->createPaidOrderWithKitchenTicket();
        $this->assertEquals('normal', $ticket->priority);

        Livewire::actingAs($this->cook)
            ->test(KitchenDisplay::class)
            ->call('togglePriority', $ticket->id);

        $ticket->refresh();
        $this->assertEquals('rush', $ticket->priority);

        Livewire::actingAs($this->cook)
            ->test(KitchenDisplay::class)
            ->call('togglePriority', $ticket->id);

        $ticket->refresh();
        $this->assertEquals('normal', $ticket->priority);
    }

    public function test_filters_by_dining_type(): void
    {
        $dineInTicket = $this->createPaidOrderWithKitchenTicket('dine_in', 'Table 10');
        $takeoutTicket = $this->createPaidOrderWithKitchenTicket('takeout');

        Livewire::actingAs($this->cook)
            ->test(KitchenDisplay::class)
            ->set('diningFilter', 'takeout')
            ->assertSee($takeoutTicket->ticket_number)
            ->assertDontSee('Table 10')
            ->set('diningFilter', 'dine_in')
            ->assertSee($dineInTicket->ticket_number)
            ->assertSee('Table 10');
    }

    public function test_branch_1_orders_are_visible_to_branch_1_cook_and_chef_but_isolated_from_branch_2(): void
    {
        $ticket = $this->createPaidOrderWithKitchenTicket('dine_in', 'Table 88');
        $cookB2 = User::where('emp_id', 'B02-COK-001')->firstOrFail();

        // Both Branch 1 Cook and Branch 1 Chef see Branch 1's ticket
        Livewire::actingAs($this->cook)
            ->test(KitchenDisplay::class)
            ->assertSee($ticket->ticket_number)
            ->assertSee('Table 88');

        Livewire::actingAs($this->chef)
            ->test(KitchenDisplay::class)
            ->assertSee($ticket->ticket_number)
            ->assertSee('Table 88');

        // Branch 2 Cook CANNOT see Branch 1's ticket
        Livewire::actingAs($cookB2)
            ->test(KitchenDisplay::class)
            ->assertDontSee('Table 88');
    }

    public function test_historical_tickets_served_before_today_are_excluded_from_signature(): void
    {
        $branchId = $this->cook->branch_id ?? 1;
        $component = new KitchenDisplay;
        $initialSig = $component->getTicketSignatureVersion($branchId);

        // Ticket served yesterday should not affect signature
        $yesterdayTicket = $this->createPaidOrderWithKitchenTicket();
        $yesterdayTicket->update([
            'status' => 'served',
            'served_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        $sigWithYesterday = $component->getTicketSignatureVersion($branchId);
        $this->assertEquals($initialSig, $sigWithYesterday);

        // Ticket served today MUST affect signature
        $todayServedTicket = $this->createPaidOrderWithKitchenTicket();
        $todayServedTicket->update([
            'status' => 'served',
            'served_at' => now(),
        ]);

        $sigWithToday = $component->getTicketSignatureVersion($branchId);
        $this->assertNotEquals($initialSig, $sigWithToday);
    }

    public function test_toggling_item_status_touches_parent_ticket_via_model_touches(): void
    {
        $ticket = $this->createPaidOrderWithKitchenTicket();
        $item = $ticket->items->first();

        // Roll back updated_at to 1 hour ago
        $ticket->update(['updated_at' => now()->subHour()]);
        $oldUpdatedAt = $ticket->fresh()->updated_at;

        $action = app(ToggleKitchenItemStatusAction::class);
        $this->actingAs($this->cook);
        $action->execute($item);

        $this->assertTrue($ticket->fresh()->updated_at->gt($oldUpdatedAt));
    }

    public function test_unauthenticated_calls_to_all_five_kitchen_actions_and_display_fail_closed(): void
    {
        $ticket = $this->createPaidOrderWithKitchenTicket();
        $item = $ticket->items()->firstOrFail();

        auth()->logout();

        $calls = [
            fn () => app(ClaimKitchenTicketAction::class)->execute($ticket, $this->cook),
            fn () => app(UpdateKitchenTicketStatusAction::class)->execute($ticket, KitchenTicketStatus::READY->value),
            fn () => app(ToggleKitchenItemStatusAction::class)->execute($item),
            fn () => app(ToggleKitchenTicketPriorityAction::class)->execute($ticket),
            fn () => app(RecallKitchenTicketAction::class)->execute($ticket),
        ];

        foreach ($calls as $call) {
            try {
                $call();
                $this->fail('Expected 403 HttpException for unauthenticated Kitchen action call.');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }

        Livewire::test(KitchenDisplay::class)->assertForbidden();

        $this->assertSame(KitchenTicketStatus::NEW->value, $ticket->fresh()->status);
        $this->assertSame(KitchenTicketItemStatus::PENDING->value, $item->fresh()->status);
        $this->assertSame('normal', $ticket->fresh()->priority);
    }

    public function test_cross_branch_cook_is_denied_across_all_five_kitchen_actions_and_display(): void
    {
        $ticket = $this->createPaidOrderWithKitchenTicket();
        $item = $ticket->items()->firstOrFail();
        $cookB2 = User::where('emp_id', 'B02-COK-001')->firstOrFail();

        $this->actingAs($cookB2);

        $calls = [
            fn () => app(ClaimKitchenTicketAction::class)->execute($ticket, $cookB2),
            fn () => app(UpdateKitchenTicketStatusAction::class)->execute($ticket, KitchenTicketStatus::READY->value),
            fn () => app(ToggleKitchenItemStatusAction::class)->execute($item),
            fn () => app(ToggleKitchenTicketPriorityAction::class)->execute($ticket),
            fn () => app(RecallKitchenTicketAction::class)->execute($ticket),
        ];

        foreach ($calls as $call) {
            try {
                $call();
                $this->fail('Expected 403 HttpException for cross-branch Kitchen action call.');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }

        $displayB2 = Livewire::actingAs($cookB2)->test(KitchenDisplay::class);
        foreach (['markServed', 'togglePriority', 'recallTicket'] as $method) {
            try {
                $displayB2->call($method, $ticket->id);
                $this->fail("Expected ModelNotFoundException for cross-branch KitchenDisplay::{$method}().");
            } catch (ModelNotFoundException) {
                $this->assertTrue(true);
            }
        }

        $this->assertSame(KitchenTicketStatus::NEW->value, $ticket->fresh()->status);
        $this->assertSame(KitchenTicketItemStatus::PENDING->value, $item->fresh()->status);
    }

    public function test_null_branch_cook_and_non_kitchen_roles_are_denied_403_without_branch_1_fallback(): void
    {
        $ticket = $this->createPaidOrderWithKitchenTicket();
        $item = $ticket->items()->firstOrFail();

        $nullBranchCook = User::create([
            'name' => 'Unassigned Cook',
            'email' => 'unassigned_cook@easypos.test',
            'password' => Hash::make('password'),
            'emp_id' => 'HQ-COK-NULL',
            'branch_id' => null,
            'is_active' => true,
        ]);
        $nullBranchCook->assignRole(StaffRole::COOK->value);

        $this->actingAs($nullBranchCook);
        try {
            app(ClaimKitchenTicketAction::class)->execute($ticket, $nullBranchCook);
            $this->fail('Expected 403 for null-branch cook calling ClaimKitchenTicketAction.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        Livewire::actingAs($nullBranchCook)
            ->test(KitchenDisplay::class)
            ->assertForbidden();

        // Owner without kitchen.view/kitchen.prepare and Cashier are denied
        $owner = User::where('email', 'owner@easypos.com')->firstOrFail();
        foreach ([$this->cashier, $owner] as $nonKitchenUser) {
            Livewire::actingAs($nonKitchenUser)
                ->test(KitchenDisplay::class)
                ->assertForbidden();
        }

        $this->assertSame(KitchenTicketStatus::NEW->value, $ticket->fresh()->status);
        $this->assertSame(KitchenTicketItemStatus::PENDING->value, $item->fresh()->status);
    }

    public function test_toggle_kitchen_item_status_rejects_invalid_force_status(): void
    {
        $ticket = $this->createPaidOrderWithKitchenTicket();
        $item = $ticket->items()->firstOrFail();

        $this->actingAs($this->cook);
        $this->expectException(\InvalidArgumentException::class);
        app(ToggleKitchenItemStatusAction::class)->execute($item, 'bogus_status');
    }

    public function test_cook_cannot_recall_served_ticket_after_grace_window_expires(): void
    {
        config(['pos.kitchen.recall_window_minutes' => 5]);

        $ticket = $this->createPaidOrderWithKitchenTicket();
        $this->actingAs($this->cook);
        app(UpdateKitchenTicketStatusAction::class)->execute($ticket, KitchenTicketStatus::SERVED->value);

        $servedAt = now()->subMinutes(6);
        $ticket->update(['served_at' => $servedAt]);

        Livewire::actingAs($this->cook)
            ->test(KitchenDisplay::class)
            ->call('recallTicket', $ticket->id)
            ->assertSet('recallError', 'The recall window has expired for this served order.');

        $ticket->refresh();
        $this->assertSame(KitchenTicketStatus::SERVED->value, $ticket->status);
        $this->assertNotNull($ticket->served_at);
        $this->assertSame('completed', $ticket->order->status);
        $this->assertNotNull($ticket->order->completed_at);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The recall window has expired for this served order.');
        app(RecallKitchenTicketAction::class)->execute($ticket);
    }

    public function test_recall_rejects_non_served_ticket(): void
    {
        $ticket = $this->createPaidOrderWithKitchenTicket();
        $this->actingAs($this->cook);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Only served tickets can be recalled.');

        try {
            app(RecallKitchenTicketAction::class)->execute($ticket);
        } finally {
            $this->assertSame(KitchenTicketStatus::NEW->value, $ticket->fresh()->status);
        }
    }

    public function test_recall_drawer_shows_recall_button_only_within_grace_window(): void
    {
        config(['pos.kitchen.recall_window_minutes' => 5]);

        $recentTicket = $this->createPaidOrderWithKitchenTicket();
        $expiredTicket = $this->createPaidOrderWithKitchenTicket();

        $this->actingAs($this->cook);
        app(UpdateKitchenTicketStatusAction::class)->execute($recentTicket, KitchenTicketStatus::SERVED->value);
        app(UpdateKitchenTicketStatusAction::class)->execute($expiredTicket, KitchenTicketStatus::SERVED->value);

        $recentTicket->update(['served_at' => now()->subMinute()]);
        $expiredTicket->update(['served_at' => now()->subMinutes(10)]);

        $this->assertTrue($recentTicket->fresh()->isRecallable());
        $this->assertFalse($expiredTicket->fresh()->isRecallable());

        Livewire::actingAs($this->cook)
            ->test(KitchenDisplay::class)
            ->assertSee('wire:click="recallTicket('.$recentTicket->id.')"', false)
            ->assertDontSee('wire:click="recallTicket('.$expiredTicket->id.')"', false)
            ->assertSee('Completed');
    }
}
