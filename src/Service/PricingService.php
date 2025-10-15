<?php

namespace App\Service;

class PricingService
{
    private const PRICING_RULES = [
        [
            'label' => 'Heures de jour (06h00 - 20h00)',
            'start_hour' => 6,
            'end_hour' => 20,
            'base' => 18,
            'per_km' => 1.8,
        ],
        [
            'label' => 'Soirée (20h00 - 00h00)',
            'start_hour' => 20,
            'end_hour' => 24,
            'base' => 22,
            'per_km' => 2.1,
        ],
        [
            'label' => 'Nuit (00h00 - 06h00)',
            'start_hour' => 0,
            'end_hour' => 6,
            'base' => 25,
            'per_km' => 2.4,
        ],
    ];

    private const WEEKEND_MULTIPLIER = 1.15;
    private const LATE_NIGHT_MULTIPLIER = 1.1;
    private const MIN_FARE = 30;

    public function calculatePrice(float $distanceKm, \DateTime $date): float
    {
        $rule = $this->detectPricingRule($date);
        $price = $rule['base'] + ($distanceKm * $rule['per_km']);
        
        if ($this->isWeekend($date)) {
            $price *= self::WEEKEND_MULTIPLIER;
        }
        
        if ($this->isLateNight($date)) {
            $price *= self::LATE_NIGHT_MULTIPLIER;
        }
        
        return max($price, self::MIN_FARE);
    }

    private function detectPricingRule(\DateTime $date): array
    {
        $hour = (int) $date->format('H');
        
        foreach (self::PRICING_RULES as $rule) {
            if ($rule['start_hour'] <= $rule['end_hour']) {
                if ($hour >= $rule['start_hour'] && $hour < $rule['end_hour']) {
                    return $rule;
                }
            } else {
                if ($hour >= $rule['start_hour'] || $hour < $rule['end_hour']) {
                    return $rule;
                }
            }
        }
        
        return self::PRICING_RULES[0];
    }

    private function isWeekend(\DateTime $date): bool
    {
        $dayOfWeek = (int) $date->format('w');
        return $dayOfWeek === 0 || $dayOfWeek === 6;
    }

    private function isLateNight(\DateTime $date): bool
    {
        $hour = (int) $date->format('H');
        return $hour >= 22 || $hour < 5;
    }
}