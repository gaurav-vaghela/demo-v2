# Sample controller security review

The supplied assessment did not include a controller, so this example is intentionally insecure and is NOT registered as an API route.

```php
public function update(Request $request, $id)
{
    $product = Product::find($id);
    $product->update($request->all());
    return response()->json($product);
}
```

| Issue | Risk | Fix in this repository |
|---|---|---|
| Missing object authorization | Cross-account reads and writes | Sanctum + ProductPolicy + owner-scoped list |
| Missing validation | Invalid data, storage failures | SaveProductRequest and ListProductsRequest |
| Unrestricted request assignment | Unexpected fields or ownership change | validated input, fillable allowlist, prohibited user_id |
| Missing record handling | Null dereference and 500 | Implicit route-model binding returns 404 |
| Excessive data exposure | Internal attributes exposed | Explicit response field selection |

Highest priority: broken object-level authorization, because an authenticated attacker could modify or delete another user's records. Authentication alone is not authorization.

The corrected update endpoint is implemented in ProductController and SaveProductRequest. The Form Request authorizes the bound product before validation; the policy compares owner IDs. Validation accepts only supported fields. Feature tests exercise cross-owner attempts, invalid input and CRUD. This example returns 403 for a known inaccessible record and 404 for missing IDs; for applications requiring existence concealment, scope route binding to the owner or deny as not found consistently.
