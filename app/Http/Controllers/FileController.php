<?php

namespace App\Http\Controllers;

use App\Enums\FileType;
use App\Models\File;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FileController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $sortableColumns = ['created_at', 'size', 'filename', 'original_name', 'ext', 'type'];

        $request->validate([
            'search' => 'nullable|string|min:3|max:50',
            'paginate' => 'nullable|int|min:4|max:50',
            'type' => ['nullable', Rule::enum(FileType::class)],
            'extension' => 'nullable|array',
            'extension.*' => 'string|min:2|max:4',
            'sort_by' => ['string', Rule::in($sortableColumns)],
            'sort' => ['string', Rule::in(['asc', 'desc'])]
            // 'directory' => 'nullable|string|min:1'
        ]);

        $paginate = intval($request->query('paginate')) ?: 10;

        $query = File::query()
            ->when($request->has('search'), fn($q) => $q->where(function ($q1) use($request) {
                $q1->where('filename', 'like', "%{$request->search}%")
                    ->orWhere('original_name', 'like', "%{$request->search}%");
            }))
            // ->when($request->has('directory'), fn($q) => $q->where('type', $request->query('type')))
            ->when($request->has('type'), fn($q) => $q->where('type', $request->query('type')))
            ->when($request->has('extension'), fn($q) => $q->whereIn('extension', $request->query('extension')))
            ->when($request->has('sort_by'), fn($q) => $q->orderBy($request->query('sort_by'), $request->query('sort', 'asc')));

        return $query->simplePaginate($paginate)->withQueryString();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'file' => ['file', 'mimetypes:image/*,video/*', 'max:' . 50 * 1024]
        ]);

        $file = $request->file('file');

        $filename = $file->hashName();
        $dirname = now()->format('Y/m');
        $fileType = FileType::from(explode('/', $file->getMimeType())[0]);

        $newFile = new File([
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'directory' => 'storage/uploads/' . $dirname,
            'type' => $fileType,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize()
        ]);

        $path = 'uploads/' . $dirname . '/' . $filename;
        
        $file->storePubliclyAs($path);

        if ($fileType === FileType::Image) {
            $newFile->thumbnail = $newFile->generateThumbnail();
        }

        $newFile->save();

        return $newFile;
    }

    /**
     * Display the specified resource.
     */
    public function show(File $file)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, File $file)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(File $file)
    {
        //
    }
}
