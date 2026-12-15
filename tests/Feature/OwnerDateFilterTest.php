<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ReportingService;
use App\Support\DateRange;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OwnerDateFilterTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected Supplier $supplier;

    protected Batch $batch;

    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTo('2026-12-15 10:00:00');

        $this->owner = User::create([
            'name' => 'Owner',
            'email' => 'owner-range@test.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->supplier = Supplier::create([
            'name' => 'Cebu Port Imports',
            'contact_number' => '09171112233',
        ]);

        // 24 pairs for 18000 -> average cost is 750 per pair.
        $this->batch = Batch::create([
            'supplier_id' => $this->supplier->id,
            'batch_code' => 'B04',
            'date_acquired' => '2026-11-01',
            'total_sacks' => 1,
            'total_pairs' => 24,
            'total_cost' => 18000.00,
        ]);

        $this->customer = Customer::create([
            'name' => 'Adrian Sole',
            'messenger_contact' => '@adrian_sole',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function freezeTo(string $datetime): void
    {
        $now = Carbon::parse($datetime, 'Asia/Manila');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow(CarbonImmutable::instance($now));
    }

    private function makeItem(string $sku, string $status = 'sold', string $triage = 'available'): Item
    {
        return Item::create([
            'batch_id' => $this->batch->id,
            'sku' => $sku,
            'brand' => 'Li-Ning',
            'model' => 'Way of Wade 10',
            'listed_price' => 4500.00,
            'condition' => 'Pristine',
            'size' => 'US 10.5',
            'status' => $status,
            'triage_status' => $triage,
            'repair_cost' => 0.00,
        ]);
    }

    private function soldOrder(string $number, string $awardedAt, float $price, string $method, ?string $paidAt = null): Order
    {
        $item = $this->makeItem($number.'-IT');

        $order = Order::create([
            'order_number' => $number,
            'customer_id' => $this->customer->id,
            'staff_id' => $this->owner->id,
            'awarded_price' => $price,
            'status' => 'paid',
            'order_type' => 'walkin_pos',
            'date_awarded' => Carbon::parse($awardedAt, 'Asia/Manila'),
        ]);

        $order->items()->attach($item->id, ['awarded_price' => $price]);

        Payment::create([
            'order_id' => $order->id,
            'amount' => $price,
            'method' => $method,
            'reference_no' => $method === 'gcash' ? 'REF-'.$number : null,
            'verified_by' => $this->owner->id,
            'date_paid' => Carbon::parse($paidAt ?? $awardedAt, 'Asia/Manila'),
        ]);

        return $order;
    }

    private function makeExpense(float $amount, string $date): Expense
    {
        return Expense::create([
            'batch_id' => null,
            'category' => 'Supplies',
            'description' => 'Shop supplies',
            'amount' => $amount,
            'date' => $date,
        ]);
    }

    private function range(array $query): DateRange
    {
        return DateRange::fromRequest(Request::create('/', 'GET', $query));
    }

    public function test_presets_resolve_to_expected_inclusive_bounds(): void
    {
        $expected = [
            'today' => ['2026-12-15', '2026-12-15'],
            'last7' => ['2026-12-09', '2026-12-15'],
            'last14' => ['2026-12-02', '2026-12-15'],
            'last28' => ['2026-11-18', '2026-12-15'],
            'last30' => ['2026-11-16', '2026-12-15'],
            'this_week' => ['2026-12-14', '2026-12-15'],
            'last_week' => ['2026-12-07', '2026-12-13'],
            'this_month' => ['2026-12-01', '2026-12-15'],
            'last_month' => ['2026-11-01', '2026-11-30'],
            'this_quarter' => ['2026-10-01', '2026-12-15'],
            'last_quarter' => ['2026-07-01', '2026-09-30'],
            'this_year' => ['2026-01-01', '2026-12-15'],
            'last_year' => ['2025-01-01', '2025-12-31'],
            'last12_months' => ['2026-01-01', '2026-12-15'],
        ];

        foreach ($expected as $preset => [$start, $end]) {
            $range = $this->range(['preset' => $preset]);
            $this->assertSame($start, $range->startDate(), $preset.' start');
            $this->assertSame($end, $range->endDate(), $preset.' end');
            $this->assertFalse($range->isAll(), $preset);
        }

        $all = $this->range(['preset' => 'all']);
        $this->assertTrue($all->isAll());
        $this->assertNull($all->startDate());
        $this->assertNull($all->endDate());
        $this->assertSame('all dates', $all->rangeLabel());

        $default = $this->range([]);
        $this->assertSame('all', $default->preset);

        $this->assertSame('Nov 16 – Dec 15, 2026', $this->range(['preset' => 'last30'])->rangeLabel());
        $this->assertSame('Dec 15, 2026', $this->range(['preset' => 'today'])->rangeLabel());
        $this->assertSame('Jan 1 – Dec 15, 2026', $this->range(['preset' => 'last12_months'])->rangeLabel());
    }

    public function test_legacy_export_preset_keys_map_to_new_presets(): void
    {
        $this->assertSame('this_week', $this->range(['preset' => 'week'])->preset);
        $this->assertSame('this_month', $this->range(['preset' => 'month'])->preset);
        $this->assertSame('this_year', $this->range(['preset' => 'year'])->preset);
        $this->assertSame('last30', $this->range(['preset' => 'last30'])->preset);
    }

    public function test_custom_range_accepts_one_or_both_dates_and_rejects_invalid_input(): void
    {
        $both = $this->range(['preset' => 'custom', 'start_date' => '2026-11-20', 'end_date' => '2026-12-05']);
        $this->assertSame('2026-11-20', $both->startDate());
        $this->assertSame('2026-12-05', $both->endDate());
        $this->assertSame('2026-11-20 00:00:00', $both->start->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-05 23:59:59', $both->end->format('Y-m-d H:i:s'));

        // Legacy reports form posts dates without a preset.
        $datesOnly = $this->range(['start_date' => '2026-11-20', 'end_date' => '2026-12-05']);
        $this->assertSame('custom', $datesOnly->preset);
        $this->assertSame('2026-11-20', $datesOnly->startDate());

        $openEnded = $this->range(['preset' => 'custom', 'start_date' => '2026-11-20']);
        $this->assertSame('2026-11-20', $openEnded->startDate());
        $this->assertNull($openEnded->endDate());
        $this->assertSame('from Nov 20, 2026', $openEnded->rangeLabel());

        $openStart = $this->range(['preset' => 'custom', 'end_date' => '2026-12-05']);
        $this->assertNull($openStart->startDate());
        $this->assertSame('2026-12-05', $openStart->endDate());
        $this->assertSame('until Dec 5, 2026', $openStart->rangeLabel());

        foreach ([
            [['preset' => 'custom', 'start_date' => '2026-12-10', 'end_date' => '2026-12-01'], 'end_date'],
            [['preset' => 'custom', 'start_date' => '2026-02-31'], 'start_date'],
            [['preset' => 'custom'], 'start_date'],
            [['preset' => 'nonsense'], 'preset'],
        ] as [$query, $field]) {
            try {
                $this->range($query);
                $this->fail('Expected validation failure for '.json_encode($query));
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($field, $e->errors());
            }
        }
    }

    public function test_owner_dashboard_metrics_and_recent_sales_respect_selected_range(): void
    {
        $this->soldOrder('ORD-IN', '2026-12-12 14:00:00', 2000.00, 'cash');
        $this->soldOrder('ORD-OUT', '2026-10-01 09:00:00', 1500.00, 'gcash');
        $this->makeExpense(200.00, '2026-12-10');
        $this->makeExpense(300.00, '2026-09-01');

        $service = app(ReportingService::class);

        $all = $service->getOverallFinancialMetrics();
        $this->assertEquals(3500.0, $all['total_revenue']);
        $this->assertEquals(1500.0, $all['total_cogs']);
        $this->assertEquals(2000.0, $all['gross_profit']);
        $this->assertEquals(500.0, $all['total_expenses']);
        $this->assertEquals(1500.0, $all['net_operating_balance']);
        $this->assertEquals(2000.0, $all['cash_total']);
        $this->assertEquals(1500.0, $all['gcash_total']);

        $range = $this->range(['preset' => 'last30']);
        $scoped = $service->getOverallFinancialMetrics($range->start, $range->end);
        $this->assertEquals(2000.0, $scoped['total_revenue']);
        $this->assertEquals(750.0, $scoped['total_cogs']);
        $this->assertEquals(1250.0, $scoped['gross_profit']);
        $this->assertEquals(200.0, $scoped['total_expenses']);
        $this->assertEquals(1050.0, $scoped['net_operating_balance']);
        $this->assertEquals(2000.0, $scoped['cash_total']);
        $this->assertEquals(0.0, $scoped['gcash_total']);

        $response = $this->actingAs($this->owner)->get('/?preset=last30');
        $response->assertOk();
        $response->assertSee('Last 30 days');
        $response->assertSee('Nov 16 – Dec 15, 2026');

        $metrics = $response->viewData('metrics');
        $this->assertEquals(1050.0, $metrics['net_operating_balance']);
        $this->assertEquals(0.0, $metrics['gcash_total']);

        $recent = $response->viewData('recentTransactions');
        $this->assertCount(1, $recent);
        $this->assertSame('ORD-IN', $recent->first()->order_number);

        $allResponse = $this->actingAs($this->owner)->get('/');
        $this->assertEquals(1500.0, $allResponse->viewData('metrics')['net_operating_balance']);
        $this->assertCount(2, $allResponse->viewData('recentTransactions'));
        $this->assertSame('all', $allResponse->viewData('range')->preset);
    }

    public function test_payments_are_scoped_by_payment_date_not_order_date(): void
    {
        // Awarded before the window, but collected inside it.
        $this->soldOrder('ORD-LATE', '2026-10-01 09:00:00', 900.00, 'gcash', '2026-12-10 11:00:00');

        $range = $this->range(['preset' => 'last30']);
        $metrics = app(ReportingService::class)->getOverallFinancialMetrics($range->start, $range->end);

        $this->assertEquals(0.0, $metrics['total_revenue']);
        $this->assertEquals(0.0, $metrics['total_cogs']);
        $this->assertEquals(900.0, $metrics['gcash_total']);
        $this->assertEquals(0.0, $metrics['cash_total']);
    }

    public function test_operational_inventory_counts_are_not_affected_by_range(): void
    {
        $this->soldOrder('ORD-1', '2026-12-12 14:00:00', 2000.00, 'cash');
        $this->makeItem('AVAIL-1', 'available', 'available');
        $this->makeItem('RES-1', 'reserved', 'available');
        $this->makeItem('WASH-1', 'available', 'washing');

        $service = app(ReportingService::class);
        $all = $service->getOverallFinancialMetrics();
        $range = $this->range(['preset' => 'today']);
        $scoped = $service->getOverallFinancialMetrics($range->start, $range->end);

        foreach (['total_inventory', 'available_inventory', 'reserved_inventory', 'sold_inventory'] as $key) {
            $this->assertSame($all[$key], $scoped[$key], $key);
        }

        $this->assertSame(4, $scoped['total_inventory']);
        $this->assertSame(1, $scoped['sold_inventory']);
        $this->assertSame(1, $scoped['reserved_inventory']);
    }

    public function test_invalid_range_returns_validation_error_from_dashboard(): void
    {
        $response = $this->actingAs($this->owner)
            ->from('/')
            ->get('/?preset=custom&start_date=2026-12-10&end_date=2026-12-01');

        $response->assertRedirect('/');
        $response->assertSessionHasErrors('end_date');
    }

    public function test_reports_page_metrics_and_ledgers_follow_the_same_range(): void
    {
        $this->soldOrder('ORD-IN', '2026-12-12 14:00:00', 2000.00, 'cash');
        $this->soldOrder('ORD-OUT', '2026-10-01 09:00:00', 1500.00, 'gcash');

        $response = $this->actingAs($this->owner)->get('/reports?preset=last30');
        $response->assertOk();
        $response->assertSee('Last 30 days');

        $metrics = $response->viewData('metrics');
        $this->assertEquals(2000.0, $metrics['total_revenue']);
        $this->assertEquals(0.0, $metrics['gcash_total']);

        $ledger = $response->viewData('salesLedger');
        $this->assertCount(1, $ledger);
        $this->assertSame('ORD-IN', $ledger[0]['order_number']);

        // Legacy custom date query still works without a preset parameter.
        $custom = $this->actingAs($this->owner)->get('/reports?start_date=2026-09-01&end_date=2026-10-31');
        $custom->assertOk();
        $this->assertEquals(1500.0, $custom->viewData('metrics')['total_revenue']);
        $this->assertSame('ORD-OUT', $custom->viewData('salesLedger')[0]['order_number']);
    }

    public function test_export_accepts_new_and_legacy_presets(): void
    {
        $this->soldOrder('ORD-IN', '2026-12-12 14:00:00', 2000.00, 'cash');

        $this->actingAs($this->owner)
            ->get('/reports/export?preset=last30&sections[]=summary')
            ->assertOk();

        $this->actingAs($this->owner)
            ->get('/reports/export?preset=week&sections[]=summary')
            ->assertOk();
    }

    public function test_browse_presets_snap_to_periods_and_step_by_one_period(): void
    {
        $day = $this->range(['preset' => 'by_day']);
        $this->assertTrue($day->isBrowse());
        $this->assertSame('2026-12-15', $day->startDate());
        $this->assertSame('2026-12-15', $day->endDate());
        $this->assertSame('Dec 15, 2026', $day->periodLabel());
        $this->assertSame('2026-12-14', $day->previousBrowseAnchor());
        $this->assertNull($day->nextBrowseAnchor());

        $pastDay = $this->range(['preset' => 'by_day', 'anchor' => '2026-12-10']);
        $this->assertSame('Dec 10, 2026', $pastDay->periodLabel());
        $this->assertSame('2026-12-09', $pastDay->previousBrowseAnchor());
        $this->assertSame('2026-12-11', $pastDay->nextBrowseAnchor());

        $week = $this->range(['preset' => 'by_week']);
        $this->assertSame('2026-12-14', $week->startDate());
        $this->assertSame('2026-12-15', $week->endDate());
        $this->assertSame('Dec 14 – 15, 2026', $week->periodLabel());
        $this->assertNull($week->nextBrowseAnchor());

        $pastWeek = $this->range(['preset' => 'by_week', 'anchor' => '2026-12-09']);
        $this->assertSame('2026-12-07', $pastWeek->startDate());
        $this->assertSame('2026-12-13', $pastWeek->endDate());
        $this->assertSame('Dec 7 – 13, 2026', $pastWeek->periodLabel());
        $this->assertSame('2026-12-06', $pastWeek->previousBrowseAnchor());
        $this->assertSame('2026-12-14', $pastWeek->nextBrowseAnchor());

        $month = $this->range(['preset' => 'by_month']);
        $this->assertSame('2026-12-01', $month->startDate());
        $this->assertSame('2026-12-15', $month->endDate());
        $this->assertSame('December 2026', $month->periodLabel());
        $this->assertSame('2026-11-30', $month->previousBrowseAnchor());
        $this->assertNull($month->nextBrowseAnchor());

        $november = $this->range(['preset' => 'by_month', 'anchor' => '2026-11-18']);
        $this->assertSame('2026-11-01', $november->startDate());
        $this->assertSame('2026-11-30', $november->endDate());
        $this->assertSame('November 2026', $november->periodLabel());
        $this->assertSame('2026-10-31', $november->previousBrowseAnchor());
        $this->assertSame('2026-12-01', $november->nextBrowseAnchor());

        $year = $this->range(['preset' => 'by_year']);
        $this->assertSame('2026-01-01', $year->startDate());
        $this->assertSame('2026-12-15', $year->endDate());
        $this->assertSame('2026', $year->periodLabel());
        $this->assertSame('2025-12-31', $year->previousBrowseAnchor());
        $this->assertNull($year->nextBrowseAnchor());

        $lastYear = $this->range(['preset' => 'by_year', 'anchor' => '2025-06-01']);
        $this->assertSame('2025-01-01', $lastYear->startDate());
        $this->assertSame('2025-12-31', $lastYear->endDate());
        $this->assertSame('2025', $lastYear->periodLabel());
        $this->assertSame('2024-12-31', $lastYear->previousBrowseAnchor());
        $this->assertSame('2026-01-01', $lastYear->nextBrowseAnchor());

        // Non-browse ranges do not expose stepper anchors.
        $this->assertNull($this->range(['preset' => 'last30'])->previousBrowseAnchor());
        $this->assertNull($this->range(['preset' => 'last30'])->nextBrowseAnchor());
    }

    public function test_browse_anchor_validation_rejects_bad_and_future_dates(): void
    {
        foreach ([
            [['preset' => 'by_month', 'anchor' => 'not-a-date'], 'anchor'],
            [['preset' => 'by_month', 'anchor' => '2027-01-05'], 'anchor'],
            [['preset' => 'by_day', 'anchor' => '2026-12-16'], 'anchor'],
        ] as [$query, $field]) {
            try {
                $this->range($query);
                $this->fail('Expected validation failure for '.json_encode($query));
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($field, $e->errors());
            }
        }
    }

    public function test_owner_dashboard_stepper_navigates_browse_periods(): void
    {
        $this->soldOrder('ORD-NOV', '2026-11-10 10:00:00', 1200.00, 'cash');
        $this->soldOrder('ORD-DEC', '2026-12-10 10:00:00', 2000.00, 'cash');

        $november = $this->actingAs($this->owner)->get('/?preset=by_month&anchor=2026-11-18');
        $november->assertOk();
        $november->assertSee('November 2026');
        $november->assertSee('anchor=2026-10-31', false);
        $november->assertSee('anchor=2026-12-01', false);
        $this->assertEquals(1200.0, $november->viewData('metrics')['total_revenue']);
        $this->assertSame('by_month', $november->viewData('range')->preset);

        $december = $this->actingAs($this->owner)->get('/?preset=by_month&anchor=2026-12-01');
        $december->assertOk();
        $december->assertSee('December 2026');
        $december->assertSee('anchor=2026-11-30', false);
        $december->assertDontSee('anchor=2027-01-01', false);
        $this->assertEquals(2000.0, $december->viewData('metrics')['total_revenue']);
    }

    public function test_zero_net_balance_renders_neutral_state(): void
    {
        $owner = $this->actingAs($this->owner)->get('/');
        $owner->assertOk();
        $owner->assertSee('Break-even');
        $owner->assertDontSee('Positive balance');

        $reports = $this->actingAs($this->owner)->get('/reports');
        $reports->assertOk();
        $reports->assertSee('Net Operating Balance');
    }
}
