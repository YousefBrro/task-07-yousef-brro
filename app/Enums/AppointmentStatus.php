<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case ARRIVED = 'arrived';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';
    case NO_SHOW = 'no_show';

    /**
     * Get all status values as an array of strings.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Statuses that still block a doctor's time slot.
     * Note: Cancelled and no_show do not block the slot.
     */
    public static function blockingStatuses(): array
    {
        return [
            self::PENDING->value,
            self::CONFIRMED->value,
            self::ARRIVED->value,
        ];
    }
}