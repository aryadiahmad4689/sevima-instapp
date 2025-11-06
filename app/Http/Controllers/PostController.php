<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $posts = Post::with(['user', 'comments.user', 'likes'])
            ->latest()
            ->paginate(10);

        return view('posts.index', compact('posts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'image' => ['required', 'image', 'max:4096'],
            'caption' => ['nullable', 'string', 'max:1000'],
        ]);

        $path = $request->file('image')->store('posts/'.Auth::id(), 'public');

        $post = Post::create([
            'user_id' => Auth::id(),
            'image_path' => $path,
            'caption' => $validated['caption'] ?? null,
        ]);

        return redirect()->route('posts.index')->with('status', 'Postingan dibuat.');
    }

    public function destroy(Post $post)
    {
        $this->authorize('delete', $post);
        Storage::disk('public')->delete($post->image_path);
        $post->delete();
        return back()->with('status', 'Postingan dihapus.');
    }
}