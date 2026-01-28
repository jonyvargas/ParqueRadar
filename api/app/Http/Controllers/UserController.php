<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = User::query();

        // Busca avançada - suporta múltiplos filtros
        // Formato esperado: filters[] = [{field: 'name', operation: 'containing', value: 'João'}]
        if ($request->has('filters') && is_array($request->filters)) {
            foreach ($request->filters as $filter) {
                if (!isset($filter['field']) || !isset($filter['value']) || empty($filter['value'])) {
                    continue;
                }

                $field = $filter['field'];
                $value = $filter['value'];
                $operation = $filter['operation'] ?? 'containing';

                // Validar campo
                $allowedFields = ['name', 'email', 'id'];
                if (!in_array($field, $allowedFields)) {
                    continue;
                }

                // Aplicar operação de busca (case-insensitive)
                switch ($operation) {
                    case 'starts_with':
                        if ($field === 'id') {
                            // Para ID, busca exata
                            $query->where($field, $value);
                        } else {
                            // Busca case-insensitive usando LOWER()
                            $query->whereRaw('LOWER(' . $field . ') LIKE LOWER(?)', ["{$value}%"]);
                        }
                        break;
                    case 'containing':
                    default:
                        if ($field === 'id') {
                            // Para ID, busca exata
                            $query->where($field, $value);
                        } else {
                            // Busca case-insensitive usando LOWER()
                            $query->whereRaw('LOWER(' . $field . ') LIKE LOWER(?)', ["%{$value}%"]);
                        }
                        break;
                }
            }
        }
        // Compatibilidade com formato antigo (um único filtro)
        elseif ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $field = $request->get('search_field', 'name');
            $operation = $request->get('search_operation', 'containing');

            // Validar campo
            $allowedFields = ['name', 'email', 'id'];
            if (!in_array($field, $allowedFields)) {
                $field = 'name';
            }

            // Aplicar operação de busca (case-insensitive)
            switch ($operation) {
                case 'starts_with':
                    if ($field === 'id') {
                        // Para ID, busca exata
                        $query->where($field, $search);
                    } else {
                        // Busca case-insensitive usando LOWER()
                        $query->whereRaw('LOWER(' . $field . ') LIKE LOWER(?)', ["{$search}%"]);
                    }
                    break;
                case 'containing':
                default:
                    if ($field === 'id') {
                        // Para ID, busca exata
                        $query->where($field, $search);
                    } else {
                        // Busca case-insensitive usando LOWER()
                        $query->whereRaw('LOWER(' . $field . ') LIKE LOWER(?)', ["%{$search}%"]);
                    }
                    break;
            }
        }

        // Paginação
        $perPage = $request->get('per_page', 15);
        $users = $query->paginate($perPage);

        return response()->json($users);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'is_admin' => 'sometimes|boolean',
            'data_nascimento' => 'sometimes|nullable|date',
            'sexo' => 'sometimes|nullable|in:M,F,Outro',
            'telefone' => 'sometimes|nullable|string|max:20',
            'perfil_id' => 'sometimes|nullable|exists:perfils,id',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_admin' => $validated['is_admin'] ?? false,
            'data_nascimento' => $validated['data_nascimento'] ?? null,
            'sexo' => $validated['sexo'] ?? null,
            'telefone' => $validated['telefone'] ?? null,
            'perfil_id' => $validated['perfil_id'] ?? null,
        ]);

        return response()->json([
            'message' => 'Usuário criado com sucesso',
            'user' => $user,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $user = User::with('perfil')->findOrFail($id);
        return response()->json($user);
    }

    /**
     * Obter assinatura ativa de um usuário específico
     */
    public function subscription(string $id)
    {
        $user = User::findOrFail($id);

        $subscription = Subscription::with('plan')
            ->where('user_id', $user->id)
            ->where('status', 'ATIVA')
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            })
            ->latest()
            ->first();

        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'Nenhuma assinatura ativa encontrada',
                'data' => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $subscription->id,
                'status' => $subscription->status,
                'started_at' => $subscription->started_at?->toIso8601String(),
                'ends_at' => $subscription->ends_at?->toIso8601String(),
                'plan' => [
                    'id' => $subscription->plan->id,
                    'nome' => $subscription->plan->nome,
                    'titulo_exibicao' => $subscription->plan->titulo_exibicao,
                    'descricao' => $subscription->plan->descricao,
                    'preco_centavos' => $subscription->plan->preco_centavos,
                ],
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            'password' => 'sometimes|nullable|string|min:8',
            'is_admin' => 'sometimes|boolean',
            'data_nascimento' => 'sometimes|nullable|date',
            'sexo' => 'sometimes|nullable|in:M,F,Outro',
            'telefone' => 'sometimes|nullable|string|max:20',
            'perfil_id' => 'sometimes|nullable|exists:perfils,id',
        ]);

        if (isset($validated['name'])) {
            $user->name = $validated['name'];
        }
        if (isset($validated['email'])) {
            $user->email = $validated['email'];
        }
        if (isset($validated['is_admin'])) {
            $user->is_admin = (bool) $validated['is_admin'];
        }
        if (isset($validated['data_nascimento'])) {
            $user->data_nascimento = $validated['data_nascimento'];
        }
        if (isset($validated['sexo'])) {
            $user->sexo = $validated['sexo'];
        }
        if (isset($validated['telefone'])) {
            $user->telefone = $validated['telefone'];
        }
        if (isset($validated['perfil_id'])) {
            $user->perfil_id = $validated['perfil_id'];
        }

        if (isset($validated['password']) && !empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return response()->json([
            'message' => 'Usuário atualizado com sucesso',
            'user' => $user,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return response()->json([
            'message' => 'Usuário deletado com sucesso',
        ]);
    }
}
