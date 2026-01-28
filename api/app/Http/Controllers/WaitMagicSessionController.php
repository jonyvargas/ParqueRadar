<?php

namespace App\Http\Controllers;

use App\Models\LlReservation;
use App\Models\WaitMagicAttempt;
use App\Models\WaitMagicSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WaitMagicSessionController extends Controller
{
    /**
     * Lista sessões do usuário.
     */
    public function index()
    {
        $sessions = WaitMagicSession::where('user_id', Auth::id())
            ->with('rules')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('waitmagic.index', compact('sessions'));
    }

    /**
     * Mostra formulário de criação.
     */
    public function create()
    {
        return view('waitmagic.sessions.create');
    }

    /**
     * Mostra detalhes de uma sessão.
     */
    public function show(string $id)
    {
        $session = WaitMagicSession::where('user_id', Auth::id())
            ->where('id', $id)
            ->with(['rules', 'attempts' => function ($query) {
                $query->orderBy('executed_at', 'desc')->limit(50);
            }])
            ->firstOrFail();

        $reservations = LlReservation::where('user_id', Auth::id())
            ->whereDate('reservation_time', $session->visit_date)
            ->orderBy('reservation_time', 'asc')
            ->get();

        return view('waitmagic.sessions.show', compact('session', 'reservations'));
    }
}
