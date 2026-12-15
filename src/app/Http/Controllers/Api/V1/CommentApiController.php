<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\SecurityLog;
use Illuminate\Http\Request;

class CommentApiController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $perPage = max(1, min(50, (int) $request->query('per_page', 20)));

        $comments = Comment::with('post')
            ->when(in_array($status, ['pending', 'approved', 'spam'], true), fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'ok' => true,
            'data' => $comments->getCollection()->map(fn (Comment $c) => [
                'id' => $c->id,
                'post_id' => $c->post_id,
                'post_title' => $c->post?->title,
                'post_type' => $c->post?->type,
                'author_name' => $c->author_name,
                'author_email' => $c->author_email,
                'body' => $c->body,
                'status' => $c->status,
                'ip_address' => $c->ip_address,
                'created_at' => $c->created_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $comments->currentPage(),
                'last_page' => $comments->lastPage(),
                'total' => $comments->total(),
            ],
        ]);
    }

    public function update(Request $request, Comment $comment)
    {
        $token = $request->attributes->get('api_token');
        $data = $request->validate([
            'status' => ['required', 'in:pending,approved,spam'],
        ]);

        $comment->update(['status' => $data['status']]);
        SecurityLog::record('api_comment_status', 'info', [
            'token_id' => $token->id,
            'comment_id' => $comment->id,
            'status' => $data['status'],
        ]);

        return response()->json([
            'ok' => true,
            'data' => ['id' => $comment->id, 'status' => $comment->status],
        ]);
    }

    public function destroy(Request $request, Comment $comment)
    {
        $token = $request->attributes->get('api_token');
        $id = $comment->id;
        $comment->delete();

        SecurityLog::record('api_comment_delete', 'warning', [
            'token_id' => $token->id,
            'comment_id' => $id,
        ]);

        return response()->json(['ok' => true, 'deleted_id' => $id]);
    }
}
