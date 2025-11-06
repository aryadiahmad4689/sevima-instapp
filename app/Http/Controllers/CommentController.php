<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{
    // Aksi komentar dikawal via route middleware

    public function store(Request $request, Post $post)
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $comment = Comment::create([
            'user_id' => Auth::id(),
            'post_id' => $post->id,
            'body' => $validated['body'],
        ]);
        if ($request->wantsJson()) {
            $comment->load('user');
            return response()->json([
                'id' => (int) $comment->id,
                'user_name' => $comment->user?->name ?? 'Pengguna',
                'body' => $comment->body,
                'created_human' => $comment->created_at->diffForHumans(),
            ]);
        }
        return back();
    }

    public function destroy(Comment $comment)
    {
        $this->authorize('delete', $comment);
        $comment->delete();
        return back();
    }
}