<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProviderServiceOffering extends Model
{
    protected $guarded = [];
    protected $casts = [
        'price_amount' => 'float',
        'price_from' => 'float',
        'price_to' => 'float',
        'is_active' => 'boolean',
        'is_custom' => 'boolean',
    ];

    public static function workTypes(): array
    {
        return [
            'piecework' => 'Once-off / piecework',
            'part_time' => 'Part-time',
            'full_time' => 'Full-time',
            'freelance' => 'Freelance',
            'contract' => 'Contract',
        ];
    }

    public static function rateTypes(): array
    {
        return [
            'per_hour' => 'Per hour',
            'per_job' => 'Per completed job',
            'per_day' => 'Per day',
            'per_week' => 'Per week',
            'per_month' => 'Per month',
            'per_quarter' => 'Per quarter',
            'per_year' => 'Per year',
        ];
    }

    public static function rateTypeLabel(?string $type): string
    {
        return self::rateTypes()[$type] ?? ($type ?: '');
    }

    public static function rateGuidance(?string $type): ?array
    {
        $guidance = [
            'per_hour' => ['min' => 20, 'recommended' => 30, 'too_low' => 20, 'too_high' => 80, 'unit' => 'hour', 'tip' => 'Most local providers start around ZMW 20-30 per hour. Starting near ZMW 30 helps you look fair without underpricing your work.'],
            'per_job' => ['min' => 100, 'recommended' => 250, 'too_low' => 100, 'too_high' => 1500, 'unit' => 'job', 'tip' => 'For once-off jobs, a clear starting price helps customers decide faster. You can still confirm the final quote after seeing the job.'],
            'per_day' => ['min' => 150, 'recommended' => 250, 'too_low' => 150, 'too_high' => 800, 'unit' => 'day', 'tip' => 'Daily rates around ZMW 150-300 are easier for customers to compare. Make sure your rate matches the skill and tools needed.'],
            'per_week' => ['min' => 600, 'recommended' => 1000, 'too_low' => 600, 'too_high' => 4000, 'unit' => 'week', 'tip' => 'Weekly rates work best when you include expected days/hours in your profile bio or service description.'],
            'per_month' => ['min' => 2500, 'recommended' => 4000, 'too_low' => 2500, 'too_high' => 15000, 'unit' => 'month', 'tip' => 'Monthly rates should reflect steady availability. A realistic starting point helps you get more requests while staying competitive.'],
            'per_quarter' => ['min' => 7500, 'recommended' => 12000, 'too_low' => 7500, 'too_high' => 45000, 'unit' => 'quarter', 'tip' => 'Quarterly pricing is great for repeat work. Consider offering a small discount compared with three separate monthly bookings.'],
            'per_year' => ['min' => 30000, 'recommended' => 48000, 'too_low' => 30000, 'too_high' => 180000, 'unit' => 'year', 'tip' => 'Yearly rates suit long-term contracts. Be clear about what is included so customers trust the value.'],
        ];

        return $guidance[$type] ?? null;
    }

    public static function formatRate($amount, ?string $type, ?string $currency = 'ZMW'): ?string
    {
        if ($amount === null || $amount === '') {
            return null;
        }
        $label = self::rateTypeLabel($type);
        $prefix = ($currency ?: 'ZMW') . ' ' . rtrim(rtrim(number_format((float) $amount, 2, '.', ''), '0'), '.');
        return $label ? $prefix . ' / ' . strtolower(preg_replace('/^Per\s+/i', '', $label)) : $prefix;
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    public function serviceType()
    {
        return $this->belongsTo(ServiceType::class);
    }

    public function segment()
    {
        return $this->belongsTo(Segment::class);
    }
}
