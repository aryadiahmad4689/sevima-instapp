<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Feed</h2>
    </x-slot>

    <div class="max-w-2xl mx-auto py-6">
        <x-auth-session-status class="mb-4" :status="session('status')" />

        @auth
            <div class="bg-white shadow rounded p-4 mb-6">
                <h2 class="text-lg font-semibold mb-3">Buat Postingan</h2>
                <form action="{{ route('posts.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <x-input-label for="image" value="Gambar" />
                        <x-text-input id="image" name="image" type="file" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('image')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="caption" value="Caption (opsional)" />
                        <textarea id="caption" name="caption" class="mt-1 block w-full border-gray-300 rounded" rows="3">{{ old('caption') }}</textarea>
                        <x-input-error :messages="$errors->get('caption')" class="mt-2" />
                    </div>
                    <x-primary-button>Posting</x-primary-button>
                </form>
            </div>
        @endauth

        @foreach($posts as $post)
            <div class="bg-white shadow rounded mb-6">
                <div class="p-4 flex items-center justify-between">
                    <div>
                        <span class="font-semibold">{{ $post->user?->name ?? 'Pengguna' }}</span>
                        <span class="text-gray-500 text-sm">• {{ $post->created_at->diffForHumans() }}</span>
                    </div>
                    @can('delete', $post)
                        <form action="{{ route('posts.destroy', $post) }}" method="POST" onsubmit="return confirm('Hapus postingan?')">
                            @csrf
                            @method('DELETE')
                            <x-secondary-button type="submit">Hapus</x-secondary-button>
                        </form>
                    @endcan
                </div>

                <img src="{{ asset('storage/'.$post->image_path) }}" alt="Post image" class="w-full">
                @if($post->caption)
                    <div class="p-4">
                        <p>{{ $post->caption }}</p>
                    </div>
                @endif

                <div class="p-4 border-t">
                    <div class="flex items-center gap-3 mb-3" data-post-id="{{ $post->id }}">
                        @auth
                            @php $liked = $post->likes->contains('user_id', Auth::id()); @endphp
                            <div class="js-like-toggle">
                                <!-- Like form (visible jika belum like) -->
                                <form action="{{ route('posts.like', $post) }}" method="POST" class="js-like-form" style="{{ $liked ? 'display:none;' : '' }}">
                                    @csrf
                                    <x-primary-button type="submit">Like</x-primary-button>
                                </form>
                                <!-- Unlike form (visible jika sudah like) -->
                                <form action="{{ route('posts.unlike', $post) }}" method="POST" class="js-unlike-form" style="{{ $liked ? '' : 'display:none;' }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-secondary-button type="submit">Unlike</x-secondary-button>
                                </form>
                            </div>
                        @else
                            <span class="text-sm text-gray-500">Login untuk like/unlike</span>
                        @endauth
                        <span class="text-gray-600"><span class="js-likes-count">{{ $post->likes->count() }}</span> likes</span>
                    </div>

                    <div class="space-y-2 mb-3 js-comments" data-post-id="{{ $post->id }}">
                        @foreach($post->comments as $comment)
                            <div class="flex items-start justify-between">
                                <p>
                                    <span class="font-semibold">{{ $comment->user?->name ?? 'Pengguna' }}</span>
                                    <span class="text-gray-500 text-sm"> • {{ $comment->created_at->diffForHumans() }}</span>
                                    <br>
                                    {{ $comment->body }}
                                </p>
                                @can('delete', $comment)
                                    <form action="{{ route('comments.destroy', $comment) }}" method="POST" onsubmit="return confirm('Hapus komentar?')">
                                        @csrf
                                        @method('DELETE')
                                        <x-secondary-button type="submit">hapus</x-secondary-button>
                                    </form>
                                @endcan
                            </div>
                        @endforeach
                    </div>

                    @auth
                        <form action="{{ route('comments.store', $post) }}" method="POST" class="flex items-center gap-2 js-comment-form" data-post-id="{{ $post->id }}">
                            @csrf
                            <input name="body" class="flex-1 border-gray-300 rounded" placeholder="Tulis komentar..." />
                            <x-primary-button>Komentar</x-primary-button>
                        </form>
                    @else
                        <p class="text-sm text-gray-500">Login untuk mengomentari</p>
                    @endauth
                </div>
            </div>
        @endforeach

        <div class="mt-4">
            {{ $posts->links() }}
        </div>
    </div>
    <!-- Inline script untuk AJAX like/unlike & komentar -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const csrf = document.querySelector('meta[name="csrf-token"]').content;

        document.addEventListener('submit', async (e) => {
            const form = e.target;
            if (form.classList.contains('js-like-form') || form.classList.contains('js-unlike-form')) {
                e.preventDefault();
                const postWrapper = form.closest('[data-post-id]');
                const likeToggle = postWrapper.querySelector('.js-like-toggle');
                const likesCountEl = postWrapper.querySelector('.js-likes-count');
                const method = form.classList.contains('js-unlike-form') ? 'DELETE' : 'POST';
                try {
                    const res = await fetch(form.action, {
                        method,
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) throw new Error('HTTP '+res.status);
                    const data = await res.json();
                    if (typeof data.likes_count !== 'undefined') {
                        likesCountEl.textContent = data.likes_count;
                    }
                    // Toggle tampilan form
                    const likeForm = likeToggle.querySelector('.js-like-form');
                    const unlikeForm = likeToggle.querySelector('.js-unlike-form');
                    if (data.liked) {
                        likeForm.style.display = 'none';
                        unlikeForm.style.display = '';
                    } else {
                        unlikeForm.style.display = 'none';
                        likeForm.style.display = '';
                    }
                } catch (err) {
                    console.error('Like/Unlike gagal:', err);
                }
            }

            if (form.classList.contains('js-comment-form')) {
                e.preventDefault();
                const bodyInput = form.querySelector('input[name="body"]');
                // Ambil postId dari form atau ancestor/sibling yang memiliki data-post-id
                const postId = form.getAttribute('data-post-id')
                    || form.closest('[data-post-id]')?.getAttribute('data-post-id')
                    || (() => {
                        // fallback: cari di section container terdekat
                        const container = form.closest('.p-4');
                        const target = container?.querySelector('.js-comments[data-post-id]');
                        return target?.getAttribute('data-post-id');
                    })();
                const commentsBox = document.querySelector(`.js-comments[data-post-id="${postId}"]`);
                const fd = new FormData(form);
                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json'
                        },
                        body: fd
                    });
                    if (!res.ok) throw new Error('HTTP '+res.status);
                    const data = await res.json();
                    // Tambahkan komentar ke UI
                    const wrap = document.createElement('div');
                    wrap.className = 'flex items-start justify-between';
                    wrap.innerHTML = `
                        <p>
                            <span class="font-semibold">${data.user_name || 'Pengguna'}</span>
                            <span class="text-gray-500 text-sm"> • ${data.created_human || 'baru saja'}</span><br>
                            ${data.body}
                        </p>
                        <form action="/comments/${data.id}" method="POST" onsubmit="return confirm('Hapus komentar?')">
                            <input type="hidden" name="_token" value="${csrf}">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">Hapus</button>
                        </form>
                    `;
                    if (commentsBox) commentsBox.prepend(wrap);
                    bodyInput.value = '';
                } catch (err) {
                    console.error('Komentar gagal:', err);
                }
            }
        });
    });
    </script>
</x-app-layout>