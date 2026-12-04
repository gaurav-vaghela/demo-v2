<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\Product;
class ListProductsRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->can('viewAny', Product::class); }
    public function rules(): array { return [
        'search' => ['nullable','string','max:100'],
        'page' => ['sometimes','integer','min:1','max:10000'],
        'per_page' => ['sometimes','integer','min:1','max:100'],
    ]; }
}
