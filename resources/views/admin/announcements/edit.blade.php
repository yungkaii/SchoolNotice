@extends('layouts.admin')

@section('title', 'Edit Pengumuman')
@section('page_title', 'Edit Pengumuman')
@section('page_subtitle', 'Ubah data dan isi pengumuman sekolah')

@section('content')
<div class="space-y-6 max-w-4xl mx-auto font-sans">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2 text-xs font-mono text-slate-500 uppercase tracking-wider">
            <a href="{{ route('admin.pengumuman.index') }}" class="hover:text-amber-600 transition-colors">Pengumuman</a>
            <span>/</span>
            <span class="text-amber-600 font-bold">Edit</span>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('pengumuman.show', $announcement->slug) }}" target="_blank" class="px-3 py-1.5 text-xs font-mono font-semibold uppercase tracking-wider text-amber-600 hover:text-amber-700 bg-amber-50 border border-amber-200 rounded-lg transition-colors">
                Lihat di Website &rarr;
            </a>
            <a href="{{ route('admin.pengumuman.index') }}" class="px-3.5 py-1.5 text-xs font-mono font-semibold uppercase tracking-wider text-slate-600 hover:text-slate-900 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors">
                Kembali
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-mono">
            <div class="font-bold mb-1 uppercase tracking-wider">Ada data yang perlu diperbaiki:</div>
            <ul class="list-disc list-inside space-y-0.5 text-rose-700 font-sans">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.pengumuman.update', $announcement) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 shadow-sm space-y-5">
            <!-- Judul Pengumuman -->
            <div>
                <label for="title" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Judul Pengumuman <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="title" id="title" value="{{ old('title', $announcement->title) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-sans focus:outline-none focus:ring-1 focus:ring-amber-500 focus:border-amber-500 focus:bg-white transition-all">
                @error('title') <p class="text-xs font-mono text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <!-- Kategori & Status -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="category_id" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Kategori <span class="text-rose-500">*</span>
                    </label>
                    <select name="category_id" id="category_id" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-sans focus:outline-none focus:ring-1 focus:ring-amber-500 focus:border-amber-500 focus:bg-white transition-all text-slate-700">
                        <option value="">Pilih Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id', $announcement->category_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="text-xs font-mono text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="status" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Status Publikasi <span class="text-rose-500">*</span>
                    </label>
                    <select name="status" id="status" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-sans focus:outline-none focus:ring-1 focus:ring-amber-500 focus:border-amber-500 focus:bg-white transition-all text-slate-700">
                        <option value="published" {{ old('status', $announcement->is_expired ? 'expired' : $announcement->status) === 'published' ? 'selected' : '' }}>Tayang Langsung (Published)</option>
                        <option value="draft" {{ old('status', $announcement->status) === 'draft' ? 'selected' : '' }}>Simpan sebagai Draf (Draft)</option>
                        <option value="expired" {{ old('status', $announcement->is_expired ? 'expired' : $announcement->status) === 'expired' ? 'selected' : '' }}>Arsip (Expired)</option>
                    </select>
                    @error('status') <p class="text-xs font-mono text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            @if($announcement->is_expired)
                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-3 text-xs text-amber-900">
                    <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div class="space-y-1">
                        <span class="font-bold block">Status Saat Ini: Kedaluwarsa / Arsip</span>
                        <p class="text-amber-800 font-sans">
                            Batas waktu pengumuman ini sebelumnya adalah <strong>{{ $announcement->expired_at ? $announcement->expired_at->format('d M Y') : '-' }}</strong>.
                            Untuk <strong>mempublikasikan kembali</strong>, ubah Status Publikasi ke <strong>"Tayang Langsung (Published)"</strong>. Tanggal kedaluwarsa lama yang telah lewat otomatis dikosongkan (agar tayang seterusnya), atau Anda dapat menentukan tanggal kedaluwarsa baru di masa depan.
                        </p>
                    </div>
                </div>
            @endif

            <!-- Jadwal Publikasi & Kedaluwarsa Otomatis -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="published_at" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Tanggal Publikasi <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" name="published_at" id="published_at" value="{{ old('published_at', $announcement->published_at ? $announcement->published_at->format('Y-m-d') : '') }}" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-sans focus:outline-none focus:ring-1 focus:ring-amber-500 focus:border-amber-500 focus:bg-white transition-all">
                    @error('published_at') <p class="text-xs font-mono text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="expired_at" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-700">
                            Batas Waktu / Tanggal Kedaluwarsa <span class="text-slate-400 lowercase font-normal">(opsional)</span>
                        </label>
                        <button type="button" onclick="document.getElementById('expired_at').value=''" class="text-[11px] font-mono text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                            Kosongkan Tanggal
                        </button>
                    </div>
                    <input type="date" name="expired_at" id="expired_at" value="{{ old('expired_at', $announcement->expired_at ? $announcement->expired_at->format('Y-m-d') : '') }}" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-sans focus:outline-none focus:ring-1 focus:ring-amber-500 focus:border-amber-500 focus:bg-white transition-all">
                    <p class="text-[10px] font-mono text-slate-400 mt-1">Otomatis masuk ke arsip saat mencapai tanggal ini. Kosongkan jika ingin selalu aktif.</p>
                    @error('expired_at') <p class="text-xs font-mono text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <!-- Upload Banner / Gambar -->
            <div>
                <label class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Gambar / Banner Pengumuman <span class="text-slate-400 lowercase font-normal">(kosongkan jika tidak ingin mengubah)</span>
                </label>
                
                @if($announcement->image)
                    <div class="mb-3 p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center gap-4">
                        <img src="{{ $announcement->image_url }}" alt="{{ $announcement->title }}" class="w-16 h-16 object-cover rounded-lg border border-slate-200">
                        <div>
                            <span class="text-xs font-mono font-bold text-slate-700 block uppercase tracking-wide">Foto Saat Ini</span>
                            <span class="text-xs text-slate-500 block mt-0.5">Pilih foto baru di bawah jika ingin menggantinya.</span>
                        </div>
                    </div>
                @endif

                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-slate-200 border-dashed rounded-xl hover:border-amber-400 transition-colors bg-slate-50/50">
                    <div class="space-y-2 text-center">
                        <svg class="mx-auto h-10 w-10 text-slate-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div class="flex text-xs text-slate-600 justify-center">
                            <label for="image" class="relative cursor-pointer bg-white rounded-md px-3 py-1 font-mono font-semibold text-amber-600 hover:text-amber-500 focus-within:outline-none shadow-sm border border-slate-200">
                                <span>Ganti Foto / Gambar</span>
                                <input id="image" name="image" type="file" accept="image/*" data-preview-target="announcement-preview-box" class="sr-only">
                            </label>
                        </div>
                        <p class="text-[11px] font-mono text-slate-400">PNG, JPG, JPEG, WEBP hingga 3MB</p>
                    </div>
                </div>

                <!-- Preview Box -->
                <div id="announcement-preview-box" class="hidden mt-4 p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-xs font-mono font-semibold text-slate-500 mb-2">Pratinjau Foto Baru:</div>
                    <img src="" alt="Pratinjau" class="w-full max-h-64 object-cover rounded-lg border border-slate-200">
                </div>
                @error('image') <p class="text-xs font-mono text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <!-- Isi Pengumuman -->
            <div>
                <label for="content" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Isi Pengumuman Lengkap <span class="text-rose-500">*</span>
                </label>
                <textarea name="content" id="content" rows="10" required class="w-full px-3.5 py-3 bg-slate-50 border border-slate-200 rounded-lg text-xs font-sans focus:outline-none focus:ring-1 focus:ring-amber-500 focus:border-amber-500 focus:bg-white transition-all leading-relaxed">{{ old('content', $announcement->content) }}</textarea>
                @error('content') <p class="text-xs font-mono text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('admin.pengumuman.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-mono font-semibold uppercase tracking-wider text-slate-600 hover:bg-slate-50 transition-colors">
                Batal
            </a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-tech-950 text-xs font-mono font-bold uppercase tracking-wider shadow-sm transition-all">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const statusSelect = document.getElementById('status');
    const expiredInput = document.getElementById('expired_at');
    if (statusSelect && expiredInput) {
        statusSelect.addEventListener('change', function () {
            if (this.value === 'published' && expiredInput.value) {
                const today = new Date().toISOString().split('T')[0];
                if (expiredInput.value <= today) {
                    expiredInput.value = '';
                }
            }
        });
    }
});
</script>
@endpush
