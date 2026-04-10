<?php

namespace App\Notifications;

use App\Models\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewReplyNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Comment $reply
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_reply',
            'message' => 'Uma resposta a comentário foi publicada.',
            'post_id' => $this->reply->post_id,
            'post_title' => $this->reply->post->title,
            'comment_id' => $this->reply->parent_id,
            'reply_id' => $this->reply->id,
            'reply_content' => $this->reply->content,
            'user_id' => $this->reply->user_id,
            'user_name' => $this->reply->user->name,
        ];
    }
}