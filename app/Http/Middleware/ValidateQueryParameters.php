<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class ValidateQueryParameters
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET')) {
            $rules = [
                'q' => ['nullable', 'string', 'max:255'],
                'keyword' => ['nullable', 'string', 'max:255'],
                'category' => ['nullable', 'string', 'max:255'],
                'tag' => ['nullable', 'string', 'max:255'],
                'sort' => ['nullable', 'string', 'max:50'],
                'role' => ['nullable', 'string', 'max:50'],
                'status' => ['nullable', 'string', 'max:50'],
                'payment_status' => ['nullable', 'string', 'max:50'],
                'supplier' => ['nullable', 'integer', 'min:1'],
                'supplier_id' => ['nullable', 'integer', 'min:1'],
                'category_id' => ['nullable', 'integer', 'min:1'],
                'book_id' => ['nullable', 'integer', 'min:1'],
                'rating' => ['nullable', 'integer', 'between:1,5'],
                'page' => ['nullable', 'integer', 'min:1'],
                'min_price' => ['nullable', 'numeric', 'min:0'],
                'max_price' => ['nullable', 'numeric', 'min:0'],
                'sale' => ['nullable', 'boolean'],
                'from_date' => ['nullable', 'date_format:Y-m-d'],
                'to_date' => ['nullable', 'date_format:Y-m-d'],
            ];

            if ($request->filled('from_date') && $request->filled('to_date')) {
                $rules['to_date'][] = 'after_or_equal:from_date';
            }

            if ($request->filled('min_price') && $request->filled('max_price')) {
                $rules['max_price'][] = 'gte:min_price';
            }

            Validator::make($request->query(), $rules)->validate();
        }

        return $next($request);
    }
}
