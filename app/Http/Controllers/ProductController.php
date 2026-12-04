<?php
namespace App\Http\Controllers;
use App\Http\Requests\ListProductsRequest;
use App\Http\Requests\SaveProductRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
class ProductController
{
    public function index(ListProductsRequest $request): JsonResponse
    {
        $data = $request->validated();
        $query = $request->user()->products()->select(['id','name','description','price','created_at','updated_at']);
        if (isset($data['search']) && $data['search'] !== '') {
            $term = $data['search'];
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', '%'.$term.'%')->orWhere('description', 'like', '%'.$term.'%');
            });
        }
        return response()->json($query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($data['per_page'] ?? 15, ['*'], 'page', $data['page'] ?? 1)
            ->appends(array_intersect_key($data, array_flip(['search','per_page']))));
    }
    public function store(SaveProductRequest $request): JsonResponse
    {
        return response()->json($this->fields($request->user()->products()->create($request->validated())), 201);
    }
    public function show(Product $product): JsonResponse
    {
        Gate::authorize('view', $product);
        return response()->json($this->fields($product));
    }
    public function update(SaveProductRequest $request, Product $product): JsonResponse
    {
        $product->update($request->validated());
        return response()->json($this->fields($product->refresh()));
    }
    public function destroy(Product $product): JsonResponse
    {
        Gate::authorize('delete', $product);
        $product->delete();
        return response()->json(null, 204);
    }
    private function fields(Product $product): array
    {
        return $product->only(['id','name','description','price','created_at','updated_at']);
    }
}
