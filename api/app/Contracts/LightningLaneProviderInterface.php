<?php

namespace App\Contracts;

use App\Models\User;
use Carbon\Carbon;

interface LightningLaneProviderInterface
{
    /**
     * Obtém disponibilidade de slots para uma atração em uma data específica.
     * 
     * @param User $user Usuário autenticado
     * @param string $entityId ID da atração
     * @param Carbon $visitDate Data da visita
     * @return array Array de slots disponíveis, cada um com 'time' e 'score'
     */
    public function getAvailability(User $user, string $entityId, Carbon $visitDate): array;

    /**
     * Obtém reservas atuais do usuário para uma data específica.
     * 
     * @param User $user Usuário autenticado
     * @param Carbon $visitDate Data da visita
     * @return array Array de reservas atuais
     */
    public function getCurrentReservations(User $user, Carbon $visitDate): array;

    /**
     * Realiza uma nova reserva (book).
     * 
     * @param User $user Usuário autenticado
     * @param string $entityId ID da atração
     * @param string $entityName Nome da atração
     * @param string $slotTime Horário do slot no formato ISO 8601
     * @return array Resultado da reserva com 'success', 'external_reservation_id', 'message'
     */
    public function book(User $user, string $entityId, string $entityName, string $slotTime): array;

    /**
     * Modifica uma reserva existente.
     * 
     * @param User $user Usuário autenticado
     * @param string $externalReservationId ID externo da reserva
     * @param string $slotTime Novo horário do slot no formato ISO 8601
     * @return array Resultado da modificação com 'success', 'message'
     */
    public function modify(User $user, string $externalReservationId, string $slotTime): array;
}
