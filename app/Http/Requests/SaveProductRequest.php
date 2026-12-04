<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\Product;
class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('product')
            ? $this->user()->can('update', $this->route('product'))
            : $this->user()->can('create', Product::class);
    }
    public function rules(): array
    {
        $presence = $this->isMethod('PATCH') ? 'sometimes' : 'required';
        return [
            'name' => [$presence,'required','string','max:255'],
            'description' => ['sometimes','nullable','string','max:2000'],
            'price' => [$presence,'required','numeric','min:0','max:99999999.99','decimal:0,2'],
            'user_id' => ['prohibited'],
        ];
    }
}
