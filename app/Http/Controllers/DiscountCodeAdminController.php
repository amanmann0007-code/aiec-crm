<?php

namespace App\Http\Controllers;

use App\Models\DiscountCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DiscountCodeAdminController extends Controller
{
    public function index()
    {
        $codes = DiscountCode::with(['customer:id,pid,name', 'generatedBy:id,name'])
            ->latest('id')
            ->paginate(30);

        return view('discount-codes.index', [
            'codes' => $codes,
            'availableCount' => DiscountCode::available()->count(),
            'usedCount' => DiscountCode::whereNotNull('customer_id')->count(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'discount_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'quantity' => ['required', 'integer', 'between:1,1000'],
        ]);

        $quantity = (int) $validated['quantity'];
        $amount = number_format((float) $validated['discount_amount'], 2, '.', '');

        DB::transaction(function () use ($quantity, $amount) {
            for ($i = 0; $i < $quantity; $i++) {
                do {
                    $code = 'MMSEI-' . Str::upper(Str::random(10));
                } while (DiscountCode::where('code', $code)->exists());

                DiscountCode::create([
                    'code' => $code,
                    'discount_amount' => $amount,
                    'generated_by' => Auth::id(),
                ]);
            }
        });

        return redirect()->route('discount-codes.index')
            ->with('success', $quantity . ' discount code' . ($quantity === 1 ? '' : 's') . ' generated.');
    }

    public function destroy(DiscountCode $discountCode)
    {
        if ($discountCode->customer_id !== null) {
            return back()->withErrors(['discount_code' => 'A used discount code cannot be removed.']);
        }

        $discountCode->delete();

        return redirect()->route('discount-codes.index')->with('success', 'Discount code removed.');
    }
}
