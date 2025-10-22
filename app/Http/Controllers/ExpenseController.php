<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ExpenseController extends Controller
{
    // All Expenses (Admin)
    public function index()
    {
        $user = Auth::user();

        $query = Expense::with('category', 'user')->latest();

        if ($user->role !== 'Admin') {
            $query->where('user_id', $user->id);
        }

        $expenses = $query->get();

        return Inertia::render('expenses/index', [
            'expenses' => $expenses,
            'isAdmin' => $user->role === 'Admin',
        ]);
    }

    // Add Expense form
    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return Inertia::render('expenses/add', [
            'categories' => $categories,
        ]);
    }

    // Save new expense
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'nullable|string|max:150',
            'description' => 'nullable|string',
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:0',
            'receipt_path' => 'nullable|string',
            'reimbursable' => 'boolean',
        ]);

        $validated['user_id'] = Auth::id();

        Expense::create($validated);

        return redirect()->route('expenses.index')->with('success', 'Expense added successfully.');
    }

    // Edit/Update expense
    public function update(Request $request, Expense $expense)
    {
        $this->authorize('update', $expense);

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'nullable|string|max:150',
            'description' => 'nullable|string',
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:0',
            'reimbursable' => 'boolean',
        ]);

        $expense->update($validated);

        return redirect()->back()->with('success', 'Expense updated successfully.');
    }

    public function destroy(Expense $expense)
    {
        $this->authorize('delete', $expense);

        $expense->delete();

        return redirect()->back()->with('success', 'Expense deleted successfully.');
    }
}
