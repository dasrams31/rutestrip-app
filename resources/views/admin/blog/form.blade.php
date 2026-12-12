@extends('layouts.app')

{{-- Write or edit one blog article (Admin\AdminBlogController). The body is Markdown. --}}
@section('title', ($post->exists ? __('Ubah tulisan') : __('Tulis tulisan baru')) . ' | ' . __('Panel admin'))

@section('content')
@include('partials.rs-kit')
@php
    $field = fn (string $key, $default = '') => old($key, $post->{$key} ?? $default);
@endphp
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'back' => ['href' => route('admin.blog'), 'label' => __('Semua tulisan')],
        'eyebrow' => __('Panel admin') . ' · ' . __('Blog'),
        'title' => $post->exists ? __('Ubah tulisan.') : __('Tulis tulisan baru.'),
        'lead' => $post->exists
            ? ($post->isPublic() ? __('Tulisan ini sudah terbit. Perubahan langsung tampil di portal.') : __('Tulisan ini belum terbit.'))
            : __('Simpan sebagai draf dulu kalau belum selesai. Draf tidak tampil di portal.'),
        'width' => 'max-w-5xl',
        'seed' => 71,
        'actions' => $post->exists ? [['href' => route('blog.show', $post), 'label' => $post->isPublic() ? __('Lihat di portal') : __('Pratinjau draf')]] : [],
    ])

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="POST" action="{{ $post->exists ? route('admin.blog.update', $post->id) : route('admin.blog.store') }}" enctype="multipart/form-data" class="mt-8 space-y-6">
            @csrf
            @if($post->exists) @method('PUT') @endif

            <section class="rs-card p-5 sm:p-7 space-y-5" aria-labelledby="content-title">
                <h2 id="content-title" class="rs-display uppercase text-3xl leading-none text-[#053b30]">{{ __('Isi tulisan') }}</h2>

                <div>
                    <label for="title" class="rs-label">{{ __('Judul') }}</label>
                    <input type="text" name="title" id="title" value="{{ $field('title') }}" required maxlength="160" class="rs-input"
                           aria-describedby="title-hint @error('title') title-error @enderror" @error('title') aria-invalid="true" @enderror>
                    <p id="title-hint" class="mt-1 text-sm rs-muted">{{ __('Judul yang menyebut gunung atau topiknya lebih mudah ditemukan di pencarian. Idealnya di bawah 60 huruf.') }}</p>
                    @error('title')<p id="title-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>@enderror
                </div>

                <div>
                    <label for="excerpt" class="rs-label">{{ __('Ringkasan') }} <span class="font-normal rs-muted">({{ __('opsional') }})</span></label>
                    <textarea name="excerpt" id="excerpt" rows="2" maxlength="300" class="rs-input" aria-describedby="excerpt-hint @error('excerpt') excerpt-error @enderror" @error('excerpt') aria-invalid="true" @enderror>{{ $field('excerpt') }}</textarea>
                    <p id="excerpt-hint" class="mt-1 text-sm rs-muted">{{ __('Satu atau dua kalimat. Tampil di daftar blog dan sebagai deskripsi di hasil pencarian. Kosong: diambil dari awal tulisan.') }}</p>
                    @error('excerpt')<p id="excerpt-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>@enderror
                </div>

                <div>
                    <label for="body" class="rs-label">{{ __('Isi') }}</label>
                    <textarea name="body" id="body" rows="22" required class="rs-input font-mono text-[0.9375rem] leading-relaxed"
                              aria-describedby="body-hint @error('body') body-error @enderror" @error('body') aria-invalid="true" @enderror>{{ $field('body') }}</textarea>
                    @error('body')<p id="body-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>@enderror
                    <div id="body-hint" class="mt-2 text-sm rs-muted leading-relaxed">
                        <p>{{ __('Ditulis dengan Markdown:') }}</p>
                        <ul class="mt-1 list-disc pl-5 space-y-0.5">
                            <li><code>## {{ __('Subjudul') }}</code>, <code>### {{ __('Subjudul kecil') }}</code></li>
                            <li><code>**{{ __('tebal') }}**</code>, <code>*{{ __('miring') }}*</code>, <code>[{{ __('teks tautan') }}](https://...)</code></li>
                            <li><code>- {{ __('butir daftar') }}</code>, <code>1. {{ __('daftar bernomor') }}</code>, <code>&gt; {{ __('kutipan') }}</code></li>
                        </ul>
                    </div>

                    {{-- Picture for the body: uploaded now, the Markdown line is put at the cursor. --}}
                    <div class="mt-4 p-4 rounded-lg bg-[#faf9f4] border rs-rule">
                        <label for="body-image" class="rs-label">{{ __('Sisipkan gambar ke isi') }}</label>
                        <div class="flex flex-wrap items-center gap-3">
                            <input type="file" id="body-image" accept="image/jpeg,image/png,image/webp"
                                   class="block min-w-0 text-sm file:mr-3 file:min-h-[44px] file:px-4 file:rounded-lg file:border-0 file:bg-[#e7efe9] file:font-semibold file:text-[#053b30]">
                            <button type="button" id="body-image-btn" class="rs-btn-ghost rs-btn-sm" data-url="{{ route('admin.blog.image') }}">{{ __('Unggah dan sisipkan') }}</button>
                        </div>
                        <p id="body-image-status" class="mt-2 text-sm rs-muted" role="status">{{ __('Setelah disisipkan, ganti teks di dalam kurung siku dengan keterangan gambar.') }}</p>
                    </div>
                </div>
            </section>

            <section class="rs-card p-5 sm:p-7 space-y-5" aria-labelledby="meta-title">
                <h2 id="meta-title" class="rs-display uppercase text-3xl leading-none text-[#053b30]">{{ __('Sampul dan alamat') }}</h2>

                <div>
                    <label for="cover" class="rs-label">{{ __('Gambar sampul') }} <span class="font-normal rs-muted">({{ __('opsional') }})</span></label>
                    @if($post->coverUrl())
                    <img src="{{ $post->coverUrl() }}" alt="" class="mb-3 max-h-48 rounded-lg border rs-rule">
                    <label class="mb-3 inline-flex items-center gap-2 min-h-[44px]"><input type="checkbox" name="remove_cover" value="1" class="w-5 h-5"> <span>{{ __('Hapus sampul ini') }}</span></label>
                    @endif
                    <input type="file" name="cover" id="cover" accept="image/jpeg,image/png,image/webp" aria-describedby="cover-hint @error('cover') cover-error @enderror"
                           class="block w-full text-sm file:mr-3 file:min-h-[44px] file:px-4 file:rounded-lg file:border-0 file:bg-[#e7efe9] file:font-semibold file:text-[#053b30]">
                    <p id="cover-hint" class="mt-1 text-sm rs-muted">{{ __('JPG, PNG, atau WebP, maks. :mb MB. Paling pas gambar mendatar (16:9). Pakai foto milikmu sendiri atau yang boleh dipakai.', ['mb' => \App\Services\SocialService::PHOTO_MAX_KB / 1024]) }}</p>
                    @error('cover')<p id="cover-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>@enderror
                </div>

                <div>
                    <label for="cover_alt" class="rs-label">{{ __('Keterangan sampul') }} <span class="font-normal rs-muted">({{ __('opsional') }})</span></label>
                    <input type="text" name="cover_alt" id="cover_alt" value="{{ $field('cover_alt') }}" maxlength="160" class="rs-input" aria-describedby="cover-alt-hint">
                    <p id="cover-alt-hint" class="mt-1 text-sm rs-muted">{{ __('Apa yang terlihat di gambar. Dibacakan pembaca layar dan dipakai mesin pencari.') }}</p>
                </div>

                <div>
                    <label for="tags" class="rs-label">{{ __('Topik') }} <span class="font-normal rs-muted">({{ __('opsional') }})</span></label>
                    <input type="text" name="tags" id="tags" value="{{ $field('tags') }}" maxlength="200" class="rs-input" aria-describedby="tags-hint" placeholder="{{ __('Merbabu, panduan, pemula') }}">
                    <p id="tags-hint" class="mt-1 text-sm rs-muted">{{ __('Pisahkan dengan koma, paling banyak 8.') }}</p>
                </div>

                <div>
                    <label for="slug" class="rs-label">{{ __('Alamat tulisan') }} <span class="font-normal rs-muted">({{ __('opsional') }})</span></label>
                    <div class="flex items-center gap-2">
                        <span class="rs-muted shrink-0">/blog/</span>
                        <input type="text" name="slug" id="slug" value="{{ $field('slug') }}" maxlength="150" pattern="[a-z0-9]+(-[a-z0-9]+)*" class="rs-input"
                               aria-describedby="slug-hint @error('slug') slug-error @enderror" @error('slug') aria-invalid="true" @enderror>
                    </div>
                    <p id="slug-hint" class="mt-1 text-sm rs-muted">{{ __('Huruf kecil, angka, dan tanda hubung. Kosong: dibuat dari judul. Jangan diubah setelah terbit, karena tautan lama akan mati.') }}</p>
                    @error('slug')<p id="slug-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>@enderror
                </div>
            </section>

            <section class="rs-card p-5 sm:p-7 space-y-5" aria-labelledby="publish-title">
                <h2 id="publish-title" class="rs-display uppercase text-3xl leading-none text-[#053b30]">{{ __('Terbitkan') }}</h2>

                <fieldset>
                    <legend class="rs-label">{{ __('Status') }}</legend>
                    <div class="flex flex-wrap gap-x-6 gap-y-1">
                        <label class="inline-flex items-center gap-2 min-h-[44px]"><input type="radio" name="status" value="draft" class="w-5 h-5" @checked($field('status', 'draft') === 'draft')> <span>{{ __('Draf (belum tampil)') }}</span></label>
                        <label class="inline-flex items-center gap-2 min-h-[44px]"><input type="radio" name="status" value="published" class="w-5 h-5" @checked($field('status', 'draft') === 'published')> <span>{{ __('Terbit') }}</span></label>
                    </div>
                    @error('status')<p class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>@enderror
                </fieldset>

                <div>
                    <label for="published_at" class="rs-label">{{ __('Waktu terbit') }} <span class="font-normal rs-muted">({{ __('opsional') }})</span></label>
                    <input type="datetime-local" name="published_at" id="published_at" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}" class="rs-input max-w-xs" aria-describedby="published-hint @error('published_at') published-error @enderror">
                    <p id="published-hint" class="mt-1 text-sm rs-muted">{{ __('Kosong: terbit saat disimpan. Waktu di masa depan: tulisan muncul sendiri pada waktu itu.') }}</p>
                    @error('published_at')<p id="published-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>@enderror
                </div>

                <div class="flex flex-wrap gap-3 pt-2">
                    <button type="submit" class="rs-btn">{{ __('Simpan tulisan') }}</button>
                    <a href="{{ route('admin.blog') }}" class="rs-btn-ghost">{{ __('Batal') }}</a>
                </div>
            </section>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var btn = document.getElementById('body-image-btn');
    var file = document.getElementById('body-image');
    var body = document.getElementById('body');
    var status = document.getElementById('body-image-status');
    if (!btn || !file || !body) return;
    btn.addEventListener('click', function () {
        if (!file.files.length) { status.textContent = @js(__('Pilih gambar dulu.')); return; }
        var data = new FormData();
        data.append('image', file.files[0]);
        data.append('_token', document.querySelector('meta[name="csrf-token"]').content);
        btn.disabled = true;
        status.textContent = @js(__('Mengunggah...'));
        fetch(btn.getAttribute('data-url'), { method: 'POST', body: data, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, json: j }; }); })
            .then(function (res) {
                if (!res.ok) { status.textContent = res.json.message || @js(__('Gambar gagal diunggah. Coba lagi.')); return; }
                var at = body.selectionStart || body.value.length;
                var line = '\n\n' + res.json.markdown + '\n\n';
                body.value = body.value.slice(0, at) + line + body.value.slice(at);
                body.focus();
                file.value = '';
                status.textContent = @js(__('Gambar disisipkan. Ganti teks di dalam kurung siku dengan keterangan gambar.'));
            })
            .catch(function () { status.textContent = @js(__('Gambar gagal diunggah. Coba lagi.')); })
            .finally(function () { btn.disabled = false; });
    });
})();
</script>
@endpush
