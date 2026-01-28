<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppApiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $whatsappApi = WhatsAppApi::where('ativo', true)->first();
        
        if (!$whatsappApi) {
            // Retornar um registro padrão se não existir
            return response()->json([
                'id' => null,
                'nome' => 'EDialoga',
                'endpoint' => '',
                'token' => '',
                'email' => '',
                'connection' => '',
                'ativo' => false,
            ]);
        }

        return response()->json($whatsappApi);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'endpoint' => 'required|url|max:500',
            'token' => 'required|string',
            'email' => 'required|email|max:255',
            'connection' => 'nullable|string|max:50',
            'ativo' => 'boolean',
            'celular_destino' => 'nullable|string|max:20',
            'mensagem' => 'nullable|string',
        ]);

        // Desativar outras APIs antes de criar/ativar uma nova
        if ($validated['ativo'] ?? true) {
            WhatsAppApi::where('ativo', true)->update(['ativo' => false]);
        }

        $whatsappApi = WhatsAppApi::create($validated);

        return response()->json([
            'message' => 'API de WhatsApp criada com sucesso',
            'whatsapp_api' => $whatsappApi,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $whatsappApi = WhatsAppApi::findOrFail($id);
        return response()->json($whatsappApi);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $whatsappApi = WhatsAppApi::findOrFail($id);

        $validated = $request->validate([
            'nome' => 'sometimes|required|string|max:255',
            'endpoint' => 'sometimes|required|url|max:500',
            'token' => 'sometimes|required|string',
            'email' => 'sometimes|required|email|max:255',
            'connection' => 'nullable|string|max:50',
            'ativo' => 'boolean',
            'celular_destino' => 'nullable|string|max:20',
            'mensagem' => 'nullable|string',
        ]);

        // Se estiver ativando, desativar outras
        if (isset($validated['ativo']) && $validated['ativo']) {
            WhatsAppApi::where('ativo', true)
                ->where('id', '!=', $id)
                ->update(['ativo' => false]);
        }

        $whatsappApi->update($validated);

        return response()->json([
            'message' => 'API de WhatsApp atualizada com sucesso',
            'whatsapp_api' => $whatsappApi->fresh(),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $whatsappApi = WhatsAppApi::findOrFail($id);
        $whatsappApi->delete();

        return response()->json([
            'message' => 'API de WhatsApp deletada com sucesso',
        ]);
    }

    /**
     * Testa o envio de mensagem via WhatsApp
     */
    public function testMessage(Request $request)
    {
        $validated = $request->validate([
            'celular_destino' => 'required|string|max:20',
            'mensagem' => 'required|string',
        ]);

        $whatsappApi = WhatsAppApi::where('ativo', true)->first();

        if (!$whatsappApi) {
            return response()->json([
                'success' => false,
                'message' => 'Nenhuma API de WhatsApp ativa encontrada',
            ], 404);
        }

        try {
            // Preparar o número do celular (garantir que comece com 55)
            $celular = $validated['celular_destino'];
            if (!str_starts_with($celular, '55')) {
                $celular = '55' . $celular;
            }

            // Log da configuração antes de tentar
            Log::info('Iniciando envio de mensagem WhatsApp', [
                'endpoint' => $whatsappApi->endpoint,
                'celular' => $celular,
                'email' => $whatsappApi->email,
            ]);

            // A API EDialoga usa multipart/form-data com os campos: connection, body, number, email
            // Baseado no código Delphi que funciona
            $httpClient = Http::withoutVerifying()
                ->timeout(30)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $whatsappApi->token,
                ])
                ->asMultipart()
                ->attach('body', $validated['mensagem'])
                ->attach('number', $celular)
                ->attach('email', $whatsappApi->email);
            
            // Adicionar connection se estiver configurado
            if ($whatsappApi->connection) {
                $httpClient = $httpClient->attach('connection', $whatsappApi->connection);
            }
            
            $response = $httpClient->post($whatsappApi->endpoint);

            Log::debug("Resposta recebida", [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            if ($response && $response->successful()) {
                // Salvar os dados de teste no banco de dados
                $whatsappApi->update([
                    'celular_destino' => $celular,
                    'mensagem' => $validated['mensagem'],
                ]);

                Log::info('Mensagem WhatsApp enviada com sucesso', [
                    'celular' => $celular,
                    'api_id' => $whatsappApi->id,
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Mensagem enviada com sucesso',
                    'response' => $response->json(),
                ]);
            } else {
                $status = $response ? $response->status() : 500;
                $body = $response ? $response->body() : 'Erro desconhecido';
                $jsonResponse = $response ? $response->json() : null;

                Log::error('Erro ao enviar mensagem WhatsApp', [
                    'status' => $status,
                    'response' => $body,
                    'celular' => $celular,
                    'endpoint' => $whatsappApi->endpoint,
                ]);

                $errorMessage = 'Erro ao enviar mensagem';
                if ($jsonResponse && isset($jsonResponse['error'])) {
                    $errorMessage .= ': ' . $jsonResponse['error'];
                } elseif ($jsonResponse && isset($jsonResponse['message'])) {
                    $errorMessage .= ': ' . $jsonResponse['message'];
                } elseif (is_string($body) && !empty($body)) {
                    $errorMessage .= ': ' . $body;
                } else {
                    $errorMessage .= ' (Status: ' . $status . ')';
                }

                // Adicionar sugestão de verificação
                if ($status === 500) {
                    $errorMessage .= '. Verifique se o endpoint, token e email estão corretos na configuração da API.';
                }

                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                    'error' => $jsonResponse ?? $body,
                    'status' => $status,
                ], $status);
            }
        } catch (\Exception $e) {
            Log::error('Exceção ao enviar mensagem WhatsApp', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao enviar mensagem: ' . $e->getMessage(),
            ], 500);
        }
    }
}
