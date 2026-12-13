<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Rules;

use Closure;
use Elmenofy\HijriEgypt\HijriDate as HijriDateValue;
use Illuminate\Contracts\Validation\ValidationRule;
use Throwable;

/**
 * Validates a Hijri date written as YYYY-MM-DD against the Umm al-Qura
 * calendar, optionally inside a year range.
 *
 *     'birth_date' => ['required', new HijriDate()],
 *     'start' => ['required', new HijriDate(1440, 1450)],
 */
class HijriDate implements ValidationRule
{
    public function __construct(
        private readonly ?int $minYear = null,
        private readonly ?int $maxYear = null,
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            $fail(trans('hijri-egypt::validation.hijri_date'));

            return;
        }

        try {
            $date = HijriDateValue::parse($value);
        } catch (Throwable) {
            $fail(trans('hijri-egypt::validation.hijri_date'));

            return;
        }

        if ($this->minYear !== null && $date->year < $this->minYear) {
            $fail($this->rangeMessage());

            return;
        }

        if ($this->maxYear !== null && $date->year > $this->maxYear) {
            $fail($this->rangeMessage());
        }
    }

    private function rangeMessage(): string
    {
        return trans('hijri-egypt::validation.hijri_date_range', [
            'min' => $this->minYear ?? HijriDateValue::MIN_YEAR,
            'max' => $this->maxYear ?? HijriDateValue::MAX_YEAR,
        ]);
    }
}
