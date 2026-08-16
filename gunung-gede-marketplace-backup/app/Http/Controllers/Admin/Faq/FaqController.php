<?php

namespace App\Http\Controllers\Admin\Faq;

use App\Http\Controllers\Controller;
use App\Domain\FAQ\Models\FAQ as Faq;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    public function faqs()
    {
        return redirect()->route('admin.info-center', ['tab' => 'faqs']);
    }

    public function createFaq()
    {
        return view('dashboard.admin.faqs.form', [
            'faq' => new Faq(),
        ]);
    }

    public function storeFaq(Request $request)
    {
        $request->validate([
            'question' => 'required|string|max:500',
            'answer' => 'required|string',
            'category' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer',
        ]);

        Faq::create([
            'question' => $request->question,
            'answer' => $request->answer,
            'category' => $request->category ?? 'Umum',
            'sort_order' => $request->sort_order ?? 0,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('admin.info-center', ['tab' => 'faqs'])->with('success', 'FAQ berhasil ditambahkan.');
    }

    public function editFaq($id)
    {
        $faq = Faq::findOrFail($id);
        return view('dashboard.admin.faqs.form', compact('faq'));
    }

    public function updateFaq(Request $request, $id)
    {
        $faq = Faq::findOrFail($id);

        $request->validate([
            'question' => 'required|string|max:500',
            'answer' => 'required|string',
            'category' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer',
        ]);

        $faq->update([
            'question' => $request->question,
            'answer' => $request->answer,
            'category' => $request->category ?? 'Umum',
            'sort_order' => $request->sort_order ?? 0,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('admin.info-center', ['tab' => 'faqs'])->with('success', 'FAQ berhasil diperbarui.');
    }

    public function deleteFaq($id)
    {
        $faq = Faq::findOrFail($id);
        $faq->delete();
        return redirect()->route('admin.info-center', ['tab' => 'faqs'])->with('success', 'FAQ berhasil dihapus.');
    }
}
