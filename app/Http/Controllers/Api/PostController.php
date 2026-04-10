<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $posts = Post::query()
            ->with(['images'])
            ->published()
            ->latest('published_at')
            ->paginate($request->integer('per_page', 10));

        return response()->json($posts);
    }

    public function show(Post $post): JsonResponse
    {
        abort_if($post->status !== 'published', 404);

        $post->load([
            'images',
            'user:id,name',
            'comments.user:id,name',
            'comments.replies.user:id,name',
        ]);

        return response()->json([
            'post' => $post,
        ]);
    }
}