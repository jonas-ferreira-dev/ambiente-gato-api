<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    public function index(): JsonResponse
    {
        $posts = Post::with(['images', 'user:id,name'])
            ->latest()
            ->paginate(15);

        return response()->json($posts);
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $post = DB::transaction(function () use ($request, $validated) {
            $post = Post::create([
                'user_id' => $request->user()->id,
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'excerpt' => $validated['excerpt'] ?? null,
                'content' => $validated['content'],
                'status' => $validated['status'],
                'published_at' => $this->resolvePublishedAt($validated),
            ]);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('posts', 'public');

                    $post->images()->create([
                        'path' => $path,
                        'alt_text' => $post->title,
                        'is_cover' => (int) ($validated['cover_index'] ?? 0) === $index,
                        'sort_order' => $index,
                    ]);
                }
            }

            return $post->load('images', 'user:id,name');
        });

        return response()->json([
            'message' => 'Post criado com sucesso.',
            'post' => $post,
        ], 201);
    }

    public function show(Post $post): JsonResponse
    {
        $post->load(['images', 'user:id,name']);

        return response()->json([
            'post' => $post,
        ]);
    }

    public function update(UpdatePostRequest $request, Post $post): JsonResponse
    {
        $validated = $request->validated();

        $post = DB::transaction(function () use ($request, $validated, $post) {
            $post->update([
                'title' => $validated['title'] ?? $post->title,
                'slug' => $validated['slug'] ?? $post->slug,
                'excerpt' => array_key_exists('excerpt', $validated) ? $validated['excerpt'] : $post->excerpt,
                'content' => $validated['content'] ?? $post->content,
                'status' => $validated['status'] ?? $post->status,
                'published_at' => $this->resolvePublishedAt($validated, $post),
            ]);

            if (! empty($validated['delete_image_ids'])) {
                $imagesToDelete = $post->images()
                    ->whereIn('id', $validated['delete_image_ids'])
                    ->get();

                foreach ($imagesToDelete as $image) {
                    Storage::disk('public')->delete($image->path);
                    $image->delete();
                }
            }

            if ($request->hasFile('images')) {
                $currentCount = $post->images()->count();

                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('posts', 'public');

                    $post->images()->create([
                        'path' => $path,
                        'alt_text' => $post->title,
                        'is_cover' => false,
                        'sort_order' => $currentCount + $index,
                    ]);
                }
            }

            if ($post->images()->exists()) {
                $post->images()->update(['is_cover' => false]);

                $coverIndex = $validated['cover_index'] ?? 0;
                $coverImage = $post->images()->orderBy('sort_order')->get()->values()->get($coverIndex);

                if ($coverImage) {
                    $coverImage->update(['is_cover' => true]);
                }
            }

            return $post->load('images', 'user:id,name');
        });

        return response()->json([
            'message' => 'Post atualizado com sucesso.',
            'post' => $post,
        ]);
    }

    public function destroy(Post $post): JsonResponse
    {
        foreach ($post->images as $image) {
            Storage::disk('public')->delete($image->path);
        }

        $post->delete();

        return response()->json([
            'message' => 'Post removido com sucesso.',
        ]);
    }

    private function resolvePublishedAt(array $validated, ?Post $post = null): ?string
    {
        if (($validated['status'] ?? $post?->status) !== 'published') {
            return null;
        }

        return $validated['published_at']
            ?? $post?->published_at?->toDateTimeString()
            ?? now()->toDateTimeString();
    }
}