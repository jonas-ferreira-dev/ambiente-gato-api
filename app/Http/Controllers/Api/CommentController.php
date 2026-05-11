<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comment\StoreCommentRequest;
use App\Http\Requests\Comment\UpdateCommentRequest;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\NewCommentNotification;
use App\Notifications\NewReplyNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Post $post): JsonResponse
    {
        abort_if($post->status !== 'published', 404);

        $comment = DB::transaction(function () use ($request, $post) {
            $comment = Comment::create([
                'post_id' => $post->id,
                'user_id' => $request->user()->id,
                'parent_id' => null,
                'content' => $request->validated('content'),
                'is_approved' => true,
            ]);

            $comment->load(['post', 'user']);

            $admins = User::query()
                ->where('role', 'admin')
                ->get();

            if ($admins->isNotEmpty()) {
                Notification::send($admins, new NewCommentNotification($comment));
            }

            return $comment;
        });

        return response()->json([
            'message' => 'Comentário criado com sucesso.',
            'comment' => $comment->load([
                'user:id,name,role,avatar_path',
                'replies.user:id,name,role,avatar_path',
            ]),
        ], 201);
    }

    public function reply(StoreCommentRequest $request, Comment $comment): JsonResponse
    {
        abort_if($comment->post->status !== 'published', 404);

        $reply = DB::transaction(function () use ($request, $comment) {
            $reply = Comment::create([
                'post_id' => $comment->post_id,
                'user_id' => $request->user()->id,
                'parent_id' => $comment->id,
                'content' => $request->validated('content'),
                'is_approved' => true,
            ]);

            $reply->load(['post', 'user', 'parent']);

            $admins = User::query()
                ->where('role', 'admin')
                ->get();

            if ($admins->isNotEmpty()) {
                Notification::send($admins, new NewReplyNotification($reply));
            }

            return $reply;
        });

        return response()->json([
            'message' => 'Resposta criada com sucesso.',
            'comment' => $reply->load([
                'user:id,name,role,avatar_path',
                'parent.user:id,name,role,avatar_path',
            ]),
        ], 201);
    }

    public function update(UpdateCommentRequest $request, Comment $comment): JsonResponse
    {
        $this->authorizeCommentAction($request->user(), $comment);

        $comment->update([
            'content' => $request->validated('content'),
        ]);

        return response()->json([
            'message' => 'Comentário atualizado com sucesso.',
            'comment' => $comment->fresh()->load(['user:id,name,role,avatar_path', 'replies.user:id,name,role,avatar_path', 'parent.user:id,name,role,avatar_path']),
        ]);
    }

    public function destroy(Comment $comment): JsonResponse
    {
        $this->authorizeCommentAction(request()->user(), $comment);

        $comment->delete();

        return response()->json([
            'message' => 'Comentário removido com sucesso.',
        ]);
    }

    private function authorizeCommentAction(User $user, Comment $comment): void
    {
        abort_unless(
            $user->id === $comment->user_id || $user->role === 'admin',
            403,
            'Você não tem permissão para alterar este comentário.'
        );
    }
}