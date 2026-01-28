<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class FavoriteController extends Controller
{
    /**
     * Listar favoritos do usuário autenticado
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        $query = $user->favorites()->orderBy('created_at', 'desc');

        // Filtro por tipo de entidade
        if ($request->has('entity_type')) {
            $query->where('entity_type', $request->entity_type);
        }

        // Busca por nome
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('entity_name', 'LIKE', "%{$search}%")
                  ->orWhere('entity_slug', 'LIKE', "%{$search}%");
            });
        }

        $favorites = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $favorites,
        ]);
    }

    /**
     * Adicionar favorito
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'entity_id' => 'required|string',
            'entity_type' => 'required|string|in:DESTINATION,PARK,ATTRACTION,RESTAURANT,HOTEL,SHOW,AREA',
            'entity_name' => 'required|string|max:255',
            'entity_slug' => 'nullable|string|max:255',
            'metadata' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Erro de validação',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = Auth::user();

        // Verificar se já é favorito
        $existing = Favorite::where('user_id', $user->id)
            ->where('entity_id', $request->entity_id)
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'Este item já está nos seus favoritos',
            ], 409);
        }

        $favorite = Favorite::create([
            'user_id' => $user->id,
            'entity_id' => $request->entity_id,
            'entity_type' => $request->entity_type,
            'entity_name' => $request->entity_name,
            'entity_slug' => $request->entity_slug,
            'metadata' => $request->metadata,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Favorito adicionado com sucesso',
            'data' => $favorite,
        ], 201);
    }

    /**
     * Remover favorito
     */
    public function destroy(string $id): JsonResponse
    {
        $user = Auth::user();
        $favorite = $user->favorites()->findOrFail($id);

        $favorite->delete();

        return response()->json([
            'success' => true,
            'message' => 'Favorito removido com sucesso',
        ]);
    }

    /**
     * Verificar se uma entidade é favorita
     */
    public function check(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'entity_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'entity_id é obrigatório',
            ], 422);
        }

        $user = Auth::user();
        $isFavorite = Favorite::where('user_id', $user->id)
            ->where('entity_id', $request->entity_id)
            ->exists();

        return response()->json([
            'success' => true,
            'is_favorite' => $isFavorite,
        ]);
    }

    /**
     * Remover favorito por entity_id
     */
    public function removeByEntityId(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'entity_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'entity_id é obrigatório',
            ], 422);
        }

        $user = Auth::user();
        $favorite = Favorite::where('user_id', $user->id)
            ->where('entity_id', $request->entity_id)
            ->first();

        if (!$favorite) {
            return response()->json([
                'success' => false,
                'message' => 'Favorito não encontrado',
            ], 404);
        }

        $favorite->delete();

        return response()->json([
            'success' => true,
            'message' => 'Favorito removido com sucesso',
        ]);
    }
}
