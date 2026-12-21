<?php

namespace App\Http\Controllers;

use App\Models\CustomerFee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EarningsController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'customer' => ['nullable', 'string', 'max:255'],
            'method' => ['nullable', Rule::in(['online', 'cash', 'cheque'])],
        ]);

        $query = CustomerFee::query()->whereRaw('LOWER(purpose) NOT LIKE ?', ['%refund%']);
        if (!empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }
        if (!empty($filters['method'])) {
            $query->where('payment_method', $filters['method']);
        }
        if (!empty($filters['customer'])) {
            $term = $filters['customer'];
            $query->whereHas('customer', function ($customerQuery) use ($term) {
                $customerQuery->where(function ($match) use ($term) {
                    $match->where('name', 'like', '%' . $term . '%')
                        ->orWhere('pid', 'like', '%' . $term . '%');
                });
            });
        }

        $total = (clone $query)->sum('amount');
        $entries = $query->with(['customer', 'proofDocument'])
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->appends($request->query());

        return view('earnings.index', compact('entries', 'total', 'filters'));
    }
}
