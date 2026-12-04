<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
class ProductApiTest extends TestCase
{
    use RefreshDatabase;
    private function user(string $email): User
    { return User::create(['name'=>'Tester','email'=>$email,'password'=>'local-test-password']); }
    public function test_guest_is_rejected(): void { $this->getJson('/api/products')->assertUnauthorized(); }
    public function test_search_and_pagination_are_owner_scoped(): void
    {
        $a = $this->user('a@example.test'); $b = $this->user('b@example.test');
        $a->products()->create(['name'=>'Laptop','price'=>10]);
        $a->products()->create(['name'=>'Laptop Pro','price'=>20]);
        $a->products()->create(['name'=>'Mouse','price'=>5]);
        $b->products()->create(['name'=>'Laptop','price'=>30]);
        Sanctum::actingAs($a);
        $this->getJson('/api/products?search=Laptop&per_page=1&page=2')->assertOk()->assertJsonPath('total',2)->assertJsonPath('current_page',2)->assertJsonCount(1,'data');
    }
    public function test_invalid_input_is_rejected(): void
    {
        Sanctum::actingAs($this->user('a@example.test'));
        $this->getJson('/api/products?per_page=101&page=0')->assertUnprocessable()->assertJsonValidationErrors(['per_page','page']);
        $this->postJson('/api/products',['name'=>'','price'=>-5])->assertUnprocessable()->assertJsonValidationErrors(['name','price']);
    }
    public function test_cross_owner_access_is_forbidden(): void
    {
        $a=$this->user('a@example.test'); $b=$this->user('b@example.test');
        $product=$b->products()->create(['name'=>'Private','price'=>10]);
        Sanctum::actingAs($a);
        $url='/api/products/'.$product->id;
        $this->getJson($url)->assertForbidden();
        $this->putJson($url,['name'=>'Changed','price'=>1])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();
        $this->assertDatabaseHas('products',['id'=>$product->id,'name'=>'Private']);
    }
    public function test_crud_and_owner_assignment(): void
    {
        $user=$this->user('a@example.test'); Sanctum::actingAs($user);
        $this->postJson('/api/products',['name'=>'Item','price'=>10,'user_id'=>999])->assertUnprocessable();
        $id=$this->postJson('/api/products',['name'=>'Item','price'=>10])->assertCreated()->json('id');
        $this->assertDatabaseHas('products',['id'=>$id,'user_id'=>$user->id]);
        $this->getJson('/api/products/'.$id)->assertOk();
        $this->patchJson('/api/products/'.$id,['price'=>20])->assertOk()->assertJsonPath('price','20.00');
        $this->deleteJson('/api/products/'.$id)->assertNoContent();
        $this->getJson('/api/products/'.$id)->assertNotFound();
    }
}
