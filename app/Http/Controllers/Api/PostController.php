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
        $perPage = $request->integer('per_page', 10);

        $perPage = min(max($perPage, 1), 30);

        $posts = Post::query()
            ->with(['images'])
            ->published()
            ->latest('published_at')
            ->paginate($perPage);

        return response()->json($posts);
    }

    public function show(Post $post): JsonResponse
    {
        abort_if($post->status !== 'published', 404);

        $post->load([
            'images',
            'user:id,name,role,avatar_path',
            'comments.user:id,name,role,avatar_path',
            'comments.replies.user:id,name,role,avatar_path',
        ]);

        return response()->json([
            'post' => $post,
        ]);
    }
}