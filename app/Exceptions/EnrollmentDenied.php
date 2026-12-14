<?php

namespace App\Exceptions;

use Exception;

/**
 * Нарушение бизнес-правила записи на тренировку.
 * Код ошибки попадает в JSON-ответ API и в уведомление админки.
 */
class EnrollmentDenied extends Exception
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly ?string $field = null,
    ) {
        parent::__construct($message);
    }

    public static function membershipRequired(): self
    {
        return new self(
            'MEMBERSHIP_REQUIRED',
            'У клиента нет действующего абонемента.',
            'membership_id',
        );
    }

    public static function membershipExpired(string $details): self
    {
        return new self(
            'MEMBERSHIP_EXPIRED',
            "Абонемент не действует на дату тренировки ({$details}).",
            'membership_id',
        );
    }

    public static function membershipNotOwned(): self
    {
        return new self(
            'MEMBERSHIP_NOT_OWNED',
            'Выбранный абонемент принадлежит другому клиенту.',
            'membership_id',
        );
    }

    public static function noVisitsLeft(): self
    {
        return new self(
            'NO_VISITS_LEFT',
            'В абонементе не осталось посещений.',
            'membership_id',
        );
    }

    public static function trainingStarted(): self
    {
        return new self(
            'TRAINING_STARTED',
            'Нельзя записаться на тренировку, которая уже началась.',
            'training_id',
        );
    }

    public static function trainingFull(): self
    {
        return new self(
            'TRAINING_FULL',
            'На тренировке нет свободных мест.',
            'training_id',
        );
    }

    public static function alreadyEnrolled(): self
    {
        return new self(
            'ALREADY_ENROLLED',
            'Клиент уже записан на эту тренировку.',
            'client_id',
        );
    }

    public function status(): int
    {
        return 409;
    }
}
