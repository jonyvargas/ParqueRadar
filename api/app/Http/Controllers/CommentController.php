<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\CommentLike;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CommentController extends Controller
{
    /**
     * Listar comentários de uma entidade
     */
    public function index(Request $request)
    {
        $request->validate([
            'entity_id' => 'required|string',
        ]);

        $comments = Comment::where('entity_id', $request->entity_id)
            ->whereNull('parent_id') // Apenas comentários principais
            ->with(['user', 'replies.user', 'likes'])
            ->withCount('replies')
            ->orderBy('created_at', 'desc')
            ->get();

        // Adicionar informação se o usuário curtiu cada comentário
        if (Auth::check()) {
            $userId = Auth::id();
            $comments->each(function ($comment) use ($userId) {
                $comment->is_liked = $comment->isLikedBy($userId);
                $comment->replies->each(function ($reply) use ($userId) {
                    $reply->is_liked = $reply->isLikedBy($userId);
                });
            });
        }

        return response()->json([
            'success' => true,
            'data' => $comments,
        ]);
    }

    /**
     * Criar um novo comentário
     */
    public function store(Request $request)
    {
        $request->validate([
            'entity_id' => 'required|string',
            'entity_name' => 'nullable|string',
            'content' => 'nullable|string|max:1000',
            'rating' => 'nullable|integer|min:1|max:5',
            'parent_id' => 'nullable|exists:comments,id',
        ]);

        // Validar que pelo menos content ou rating seja fornecido (e não pode ter rating em respostas)
        if (empty($request->content) && empty($request->rating)) {
            return response()->json([
                'success' => false,
                'message' => 'É necessário fornecer um comentário ou uma avaliação',
            ], 422);
        }

        if ($request->parent_id && $request->rating) {
            return response()->json([
                'success' => false,
                'message' => 'Respostas não podem ter avaliação',
            ], 422);
        }

        $user = Auth::user();

        $comment = Comment::create([
            'user_id' => $user->id,
            'entity_id' => $request->entity_id,
            'entity_name' => $request->entity_name,
            'parent_id' => $request->parent_id,
            'content' => $request->content ?? null,
            'rating' => $request->rating ?? null,
        ]);

        $comment->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Comentário publicado com sucesso!',
            'data' => $comment,
        ], 201);
    }

    /**
     * Curtir/descurtir um comentário
     */
    public function toggleLike(Request $request, $id)
    {
        $user = Auth::user();
        $comment = Comment::findOrFail($id);

        $like = CommentLike::where('comment_id', $id)
            ->where('user_id', $user->id)
            ->first();

        DB::transaction(function () use ($like, $comment, $user, $id) {
            if ($like) {
                // Descurtir
                $like->delete();
                $comment->decrement('likes_count');
                $liked = false;
            } else {
                // Curtir
                CommentLike::create([
                    'comment_id' => $id,
                    'user_id' => $user->id,
                ]);
                $comment->increment('likes_count');
                $liked = true;
            }
        });

        $comment->refresh();

        return response()->json([
            'success' => true,
            'liked' => !$like,
            'likes_count' => $comment->likes_count,
        ]);
    }

    /**
     * Deletar um comentário
     */
    public function destroy($id)
    {
        $user = Auth::user();
        $comment = Comment::findOrFail($id);

        // Apenas o autor ou admin pode deletar
        if ($comment->user_id !== $user->id && !$user->is_admin) {
            return response()->json([
                'success' => false,
                'message' => 'Você não tem permissão para deletar este comentário',
            ], 403);
        }

        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Comentário deletado com sucesso',
        ]);
    }
}
