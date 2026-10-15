<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = $validated['from'] ?? null;
        $to = $validated['to'] ?? null;
        if ($from && $to && $to < $from) {
            [$from, $to] = [$to, $from];
        }

        $query = Expense::with('user');

        if ($from) {
            $query->whereDate('expense_date', '>=', $from);
        }
        if ($to) {
            $query->whereDate('expense_date', '<=', $to);
        }

        $total = (clone $query)->sum('amount');
        $expenses = $query->orderByDesc('expense_date')->orderByDesc('id')
            ->paginate(20)
            ->appends($request->query());

        return view('expenses.index', [
            'expenses' => $expenses,
            'total' => (float) $total,
            'from' => $from,
            'to' => $to,
            'categories' => config('crm.expense_categories', []),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'category' => ['required', 'string', Rule::in(config('crm.expense_categories', []))],
            'remarks' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,png,heic,webp,jpg,jpeg', 'max:20480'],
        ]);

        $file = $request->file('attachment');
        $attachmentPath = null;
        if ($file) {
            $attachmentPath = $file->store('expenses', 'local');
        }

        try {
            DB::transaction(function () use ($validated, $file, $attachmentPath) {
                Expense::create([
                    'expense_date' => $validated['expense_date'],
                    'amount' => $validated['amount'],
                    'category' => $validated['category'],
                    'remarks' => $validated['remarks'] ?? null,
                    'attachment_path' => $attachmentPath,
                    'attachment_name' => $file ? $file->getClientOriginalName() : null,
                    'created_by' => Auth::id(),
                ]);
            });
        } catch (\Throwable $exception) {
            if ($attachmentPath) {
                Storage::disk('local')->delete($attachmentPath);
            }

            throw $exception;
        }

        return redirect()->route('expenses.index')->with('success', 'Expense recorded.');
    }

    public function attachment(Expense $expense)
    {
        if (!$expense->attachment_path || !Storage::disk('local')->exists($expense->attachment_path)) {
            abort(404);
        }

        return Storage::disk('local')->response(
            $expense->attachment_path,
            $expense->attachment_name,
            ['X-Content-Type-Options' => 'nosniff'],
            'inline'
        );
    }
}
