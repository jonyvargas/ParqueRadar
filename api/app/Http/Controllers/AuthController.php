<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\User;

class AuthController extends Controller
{
    /**
     * Handle a login request to the application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::with('perfil')->where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Autenticar o usuário para criar a sessão
        Auth::login($user);

        // Criar token para API (opcional, se quiser usar tokens também)
        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
            'message' => 'Login successful',
        ], 200);
    }

    /**
     * Log the user out of the application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        // Revogar todos os tokens do usuário
        $request->user()->tokens()->delete();

        // Fazer logout da sessão
        Auth::logout();

        // Invalidar a sessão
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Logged out successfully',
        ], 200);
    }

    /**
     * Get the authenticated user.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function user(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $user->load('perfil');
        }
        return response()->json([
            'user' => $user,
        ], 200);
    }

    /**
     * Public user registration that creates a user in the users table and automatically logs them in.
     */
    public function register(Request $request)
    {
        // Verificar se email já existe
        $request->validate([
            'nome_completo' => 'required|string|max:255',
            'data_nascimento' => 'required|date',
            'sexo' => 'required|string|max:1',
            'email' => 'required|email|max:255|unique:users,email',
            'celular' => 'required|string|max:50',
            'password' => 'required|string|min:8',
            'password_confirmation' => 'required|string|same:password',
            'aceito_termos' => 'accepted',
        ]);

        $data = $request->all();

        // Criar usuário na tabela users (nunca será administrador quando criado pelo registro público)
        $user = User::create([
            'name' => $data['nome_completo'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'is_admin' => false, // Sempre false para registro público
            'data_nascimento' => $data['data_nascimento'] ?? null,
            'sexo' => $data['sexo'] ?? null,
            'telefone' => $data['celular'] ?? null,
        ]);

        // Carregar relacionamento de perfil
        $user->load('perfil');

        // Fazer login automático do usuário
        Auth::login($user);

        // Criar token para API
        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Cadastro realizado com sucesso!',
            'user' => $user,
            'token' => $token,
        ], 201);
    }
}
