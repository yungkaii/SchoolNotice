<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\News;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminNewsController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('q');
        $categoryId = $request->input('category');

        $news = News::with('category', 'author')
            ->search($search)
            ->category($categoryId)
            ->latest('published_at')
            ->paginate(10)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('admin.news.index', compact('news', 'categories', 'search', 'categoryId'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.news.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255', 'unique:news,title'],
            'category_id' => ['required', 'exists:categories,id'],
            'content' => ['required', 'string'],
            'published_at' => ['required', 'date'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:3072'],
        ], [
            'title.required' => 'Judul berita wajib diisi.',
            'title.max' => 'Judul berita maksimal 255 karakter.',
            'title.unique' => 'Judul berita sudah digunakan, silakan gunakan judul lain.',
            'category_id.required' => 'Kategori berita wajib dipilih.',
            'content.required' => 'Isi berita wajib diisi.',
            'published_at.required' => 'Tanggal publikasi berita wajib diisi.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar harus jpeg, png, jpg, webp, atau svg.',
            'image.max' => 'Ukuran gambar maksimal 3MB.',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('news', 'public');
        }

        $validated['author_id'] = Auth::id() ?? 1;
        $validated['slug'] = News::generateUniqueSlug($validated['title']);

        News::create($validated);

        return redirect()->route('admin.berita.index')
            ->with('success', 'Berita sekolah berhasil dipublikasikan!');
    }

    public function edit(News $beritum): View
    {
        $news = $beritum;
        $categories = Category::orderBy('name')->get();

        return view('admin.news.edit', compact('news', 'categories'));
    }

    public function update(Request $request, News $beritum): RedirectResponse
    {
        $news = $beritum;

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255', Rule::unique('news', 'title')->ignore($news->id)],
            'category_id' => ['required', 'exists:categories,id'],
            'content' => ['required', 'string'],
            'published_at' => ['required', 'date'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:3072'],
        ], [
            'title.required' => 'Judul berita wajib diisi.',
            'title.max' => 'Judul berita maksimal 255 karakter.',
            'title.unique' => 'Judul berita sudah digunakan, silakan gunakan judul lain.',
            'category_id.required' => 'Kategori berita wajib dipilih.',
            'content.required' => 'Isi berita wajib diisi.',
            'published_at.required' => 'Tanggal publikasi berita wajib diisi.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar harus jpeg, png, jpg, webp, atau svg.',
            'image.max' => 'Ukuran gambar maksimal 3MB.',
        ]);

        if ($request->hasFile('image')) {
            if ($news->image && Storage::disk('public')->exists($news->image)) {
                Storage::disk('public')->delete($news->image);
            }
            $validated['image'] = $request->file('image')->store('news', 'public');
        }

        // Pertahankan slug lama agar tautan yang sudah dibagikan tidak rusak ketika judul diubah
        if (empty($news->slug)) {
            $validated['slug'] = News::generateUniqueSlug($validated['title'], $news->id);
        }

        $news->update($validated);

        return redirect()->route('admin.berita.index')
            ->with('success', 'Berita berhasil diperbarui!');
    }

    public function destroy(News $beritum): RedirectResponse
    {
        $news = $beritum;

        if ($news->image && Storage::disk('public')->exists($news->image)) {
            Storage::disk('public')->delete($news->image);
        }

        $news->delete();

        return redirect()->route('admin.berita.index')
            ->with('success', 'Berita berhasil dihapus!');
    }
}
