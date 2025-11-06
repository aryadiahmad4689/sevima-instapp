@extends('layouts.app')

@section('content')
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
                        <span class="font-semibold">{{ $post->user->name }}</span>
                        <span class="text-gray-500 text-sm">• {{ $post->created_at->diffForHumans() }}</span>
                    </div>
                    @can('delete', $post)
                        <form action="{{ route('posts.destroy', $post) }}" method="POST" onsubmit="return confirm('Hapus postingan?')">
                            @csrf
                            @method('DELETE')
                            <x-secondary-button>Hapus</x-secondary-button>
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
                    <div class="flex items-center gap-3 mb-3">
                        @auth
                            <form action="{{ route('posts.like', $post) }}" method="POST">
                                @csrf
                                <x-primary-button>Like</x-primary-button>
                            </form>
                            <form action="{{ route('posts.unlike', $post) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <x-secondary-button>Unlike</x-secondary-button>
                            </form>
                        @else
                            <span class="text-sm text-gray-500">Login untuk like/unlike</span>
                        @endauth
                        <span class="text-gray-600">{{ $post->likes->count() }} likes</span>
                    </div>

                    <div class="space-y-2 mb-3">
                        @foreach($post->comments as $comment)
                            <div class="flex items-start justify-between">
                                <p>
                                    <span class="font-semibold">{{ $comment->user->name }}</span>
                                    <span class="text-gray-500 text-sm"> • {{ $comment->created_at->diffForHumans() }}</span>
                                    <br>
                                    {{ $comment->body }}
                                </p>
                                @can('delete', $comment)
                                    <form action="{{ route('comments.destroy', $comment) }}" method="POST" onsubmit="return confirm('Hapus komentar?')">
                                        @csrf
                                        @method('DELETE')
                                        <x-secondary-button>Khapus</x-secondary-button>
                                    </form>
                                @endcan
                            </div>
                        @endforeach
                    </div>

                    @auth
                        <form action="{{ route('comments.store', $post) }}" method="POST" class="flex items-center gap-2">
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
@endsection