<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->input('q');

        $documents = Document::query()
            ->when($q, function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('titre', 'like', "%{$q}%")
                        ->orWhere('auteur', 'like', "%{$q}%");
                });
            })
            ->orderBy('titre')
            ->get();

        return view('documents.index', compact('documents', 'q'));
    }

    public function show(Document $document)
    {
        return view('documents.show', compact('document'));
    }
}