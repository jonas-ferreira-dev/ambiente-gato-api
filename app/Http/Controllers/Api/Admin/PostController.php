<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->integer('per_page', 15);
        $perPage = min(max($perPage, 1), 50);

        $posts = Post::with(['images', 'user:id,name'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();

                $query->where(function ($query) use ($search) {
                    $query
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status')->toString());
            })
            ->latest()
            ->paginate($perPage);

        return response()->json($posts);
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $post = DB::transaction(function () use ($request, $validated) {
            $coverPath = $request->file('cover')->store('posts/covers', 'public');

            $post = Post::create([
                'user_id' => $request->user()->id,
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'cover' => $coverPath,
                'excerpt' => $validated['excerpt'] ?? null,
                'content' => $validated['content'],
                'status' => $validated['status'],
                'published_at' => $this->resolvePublishedAt($validated),
            ]);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('posts/gallery', 'public');

                    $post->images()->create([
                        'path' => $path,
                        'alt_text' => $post->title,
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
            if (($validated['remove_cover'] ?? false) && $post->cover) {
                Storage::disk('public')->delete($post->cover);
                $post->cover = null;
            }

            if ($request->hasFile('cover')) {
                if ($post->cover) {
                    Storage::disk('public')->delete($post->cover);
                }

                $post->cover = $request->file('cover')->store('posts/covers', 'public');
            }

            $post->fill([
                'title' => $validated['title'] ?? $post->title,
                'slug' => $validated['slug'] ?? $post->slug,
                'excerpt' => array_key_exists('excerpt', $validated) ? $validated['excerpt'] : $post->excerpt,
                'content' => $validated['content'] ?? $post->content,
                'status' => $validated['status'] ?? $post->status,
                'published_at' => $this->resolvePublishedAt($validated, $post),
            ]);

            $post->save();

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
                    $path = $image->store('posts/gallery', 'public');

                    $post->images()->create([
                        'path' => $path,
                        'alt_text' => $post->title,
                        'sort_order' => $currentCount + $index,
                    ]);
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
        if ($post->cover) {
            Storage::disk('public')->delete($post->cover);
        }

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