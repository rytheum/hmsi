<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Proker;
use App\Support\PeriodContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function index(Request $request, PeriodContext $periodContext): View
    {
        $period = $periodContext->current();
        $categories = Document::CATEGORIES;

        $prokers = Proker::query()
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->orderBy('name')
            ->get();

        $documents = Document::query()
            ->with(['proker', 'uploader'])
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('proker_id'), fn ($q) => $q->where('proker_id', $request->integer('proker_id')))
            ->orderByDesc('uploaded_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('documents.index', compact('documents', 'categories', 'prokers'));
    }

    public function store(Request $request, PeriodContext $periodContext): RedirectResponse
    {
        $period = $periodContext->current();
        if (! $period) {
            return back()->withErrors(['period' => 'Belum ada periode aktif.']);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'category' => ['required', Rule::in(array_keys(Document::CATEGORIES))],
            'proker_id' => ['nullable', 'exists:prokers,id'],
            'document_file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,zip', 'max:10240'],
        ]);

        $path = $request->file('document_file')->store('documents', 'public');

        Document::create([
            'period_id' => $period->id,
            'proker_id' => $data['proker_id'] ?? null,
            'category' => $data['category'],
            'title' => $data['title'],
            'file_url' => Storage::url($path),
            'uploaded_by' => $request->user()->id,
            'uploaded_at' => now(),
        ]);

        return back()->with('success', 'Dokumen berhasil diarsipkan.');
    }

    public function update(Request $request, Document $document): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'category' => ['required', Rule::in(array_keys(Document::CATEGORIES))],
            'proker_id' => ['nullable', 'exists:prokers,id'],
        ]);

        $document->fill($data);
        if (! $document->isDirty()) {
            return back()->with('info', 'Tidak ada perubahan data.');
        }

        $document->save();

        return back()->with('success', 'Metadata dokumen berhasil diperbarui.');
    }

    public function destroy(Document $document): RedirectResponse
    {
        $document->delete();

        return back()->with('success', 'Dokumen arsip berhasil dihapus.');
    }
}
