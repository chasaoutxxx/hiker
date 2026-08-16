<?php

namespace App\Http\Controllers\Admin\Expense;

use App\Http\Controllers\Controller;
use App\Domain\Finance\Models\Expense;
use App\Domain\Basecamp\Models\Basecamp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    public function expenses()
    {
        $expenses = Expense::with('basecamp')->orderBy('expense_date', 'desc')->orderBy('created_at', 'desc')->get();
        return view('dashboard.admin.expenses.index', compact('expenses'));
    }

    public function createExpense()
    {
        $basecamps = Basecamp::where('status', 'active')->orderBy('name')->get();
        return view('dashboard.admin.expenses.create', compact('basecamps'));
    }

    public function storeExpense(Request $request)
    {
        $data = $request->validate([
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'expense_date' => 'required|date',
            'category' => 'required|string|max:50',
            'basecamp_id' => 'nullable|exists:basecamps,id',
            'notes' => 'nullable|string',
        ]);
        $data['created_by'] = Auth::id();
        Expense::create($data);
        return redirect()->route('admin.expenses')->with('success', 'Pengeluaran berhasil dicatat.');
    }

    public function editExpense($id)
    {
        $expense = Expense::findOrFail($id);
        $basecamps = Basecamp::where('status', 'active')->orderBy('name')->get();
        return view('dashboard.admin.expenses.edit', compact('expense', 'basecamps'));
    }

    public function updateExpense($id, Request $request)
    {
        $expense = Expense::findOrFail($id);
        $data = $request->validate([
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'expense_date' => 'required|date',
            'category' => 'required|string|max:50',
            'basecamp_id' => 'nullable|exists:basecamps,id',
            'notes' => 'nullable|string',
        ]);
        $expense->update($data);
        return redirect()->route('admin.expenses')->with('success', 'Pengeluaran berhasil diupdate.');
    }

    public function deleteExpense($id)
    {
        Expense::findOrFail($id)->delete();
        return redirect()->route('admin.expenses')->with('success', 'Pengeluaran berhasil dihapus.');
    }

    public function printExpenses()
    {
        $query = Expense::orderBy('expense_date', 'desc')->orderBy('created_at', 'desc');

        if ($start = request('start_date')) {
            $query->where('expense_date', '>=', $start);
        }
        if ($end = request('end_date')) {
            $query->where('expense_date', '<=', $end);
        }
        if ($category = request('category')) {
            $query->where('category', $category);
        }

        $expenses = $query->get();
        $total = $expenses->sum('amount');
        $categories = Expense::select('category')->distinct()->pluck('category');

        return view('dashboard.admin.expenses.report', compact('expenses', 'total', 'categories'));
    }
}
