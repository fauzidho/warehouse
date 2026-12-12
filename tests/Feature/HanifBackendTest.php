<?php

namespace Tests\Feature;

use App\Models\{Category, Item, Location, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HanifBackendTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $outlet;
    private Item $source;
    private Item $target;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->admin = User::where('username', 'admin_gudang')->firstOrFail();
        $this->outlet = User::where('username', 'outlet_cibeber')->firstOrFail();
        $cat = Category::create(['name'=>'KH14 Test', 'slug'=>'kh14-test']);
        $fields = ['name'=>'Kopi KH14', 'category_id'=>$cat->id, 'cost_price'=>100,
            'unit'=>'kg', 'minimum_stock'=>1];
        $this->source = Item::create($fields + ['location_id'=>Location::mainId(), 'current_stock'=>10]);
        $this->target = Item::create($fields + ['location_id'=>$this->outlet->location_id, 'current_stock'=>2]);
    }

    private function payload(): array
    {
        return ['outlet_id'=>$this->target->location_id, 'reference'=>'TEST01',
            'items'=>[['item_id'=>$this->source->id,'quantity'=>'1.25']]];
    }

    public function test_transfer_and_duplicate(): void
    {
        $this->actingAs($this->admin)->postJson('/wms/transfers',$this->payload())->assertCreated();
        $this->postJson('/wms/transfers',$this->payload())->assertUnprocessable();
        $this->assertEquals(8.75,$this->source->fresh()->current_stock);
        $this->assertEquals(3.25,$this->target->fresh()->current_stock);
        foreach (['in'=>$this->target, 'out'=>$this->source] as $type=>$item) {
            $this->assertDatabaseHas('stock_transactions', ['location_id'=>$item->location_id,
                'reference_number'=>'TR-'.$this->target->location_id.'-TEST01','type'=>$type,'total_cost'=>125]);
        }
    }

    public function test_invalid_transfer_does_not_move_stock(): void
    {
        $p = $this->payload();
        $this->actingAs($this->outlet)->postJson('/wms/transfers',$p)->assertForbidden();
        $p['items'][0]['quantity']=11;
        $this->actingAs($this->admin)->postJson('/wms/transfers',$p)->assertUnprocessable();
        $this->assertEquals(10,$this->source->fresh()->current_stock);
        $this->assertEquals(2,$this->target->fresh()->current_stock);
    }

    public function test_daily_report_access_and_filters(): void
    {
        $this->actingAs($this->admin)->postJson('/wms/transfers',$this->payload())->assertCreated();
        $this->actingAs($this->outlet)->getJson('/wms/daily?location_id='.$this->source->location_id)->assertForbidden();
        $url='/wms/daily?item_id='.$this->target->id;
        $this->getJson($url.'&type=in')->assertOk()->assertJsonPath('rows.total',1)
            ->assertJsonPath('totals.0.unit','kg');
        $this->getJson($url.'&type=out')->assertJsonPath('rows.total',0);
        $this->getJson($url.'&date='.today()->subDay()->toDateString())->assertJsonPath('rows.total',0);
    }

    public function test_monthly_zero_difference_and_repeat(): void
    {
        $p=['monthly'=>1,'date'=>today()->toDateString(),
            'adjustments'=>[['item_id'=>$this->target->id,'physical_stock'=>2,'system_stock'=>2]]];
        $this->actingAs($this->outlet)->postJson('/adjustments',$p)->assertCreated();
        $this->getJson('/wms/monthly')->assertOk()->assertJsonFragment(['item_id'=>$this->target->id,'counted'=>true]);
        $this->postJson('/adjustments',$p)->assertUnprocessable();
    }

    public function test_stale_monthly_count_is_rejected(): void
    {
        $this->actingAs($this->admin)->postJson('/adjustments',['monthly'=>1,'date'=>today()->toDateString(),
            'adjustments'=>[['item_id'=>$this->source->id,'physical_stock'=>5,'system_stock'=>7]]])
            ->assertUnprocessable();
        $this->assertEquals(10,$this->source->fresh()->current_stock);
    }

    public function test_duplicate_and_mixed_location_stock_out_are_rejected(): void
    {
        $row=['item_id'=>$this->target->id,'quantity'=>1];
        $p=['date'=>today()->toDateString(),'destination_or_reason'=>'Test','items'=>[$row,$row]];
        $this->actingAs($this->admin)->postJson('/stock-out',$p)->assertUnprocessable();
        $p['items'][1]['item_id']=$this->source->id;
        $this->postJson('/stock-out',$p)->assertUnprocessable();
        $this->assertEquals(2,$this->target->fresh()->current_stock);
    }
}
