<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt;

use DateTimeImmutable;
use DateTimeInterface;
use JsonSerializable;
use Stringable;

/**
 * One Egyptian public holiday on one day.
 *
 * Multi-day holidays such as Eid al-Fitr produce one instance per day, all
 * sharing the same key and name.
 */
final class Holiday implements JsonSerializable, Stringable
{
    /** Anniversary that falls on the same Gregorian date every year. */
    public const TYPE_FIXED = 'fixed';

    /** Date computed from the Umm al-Qura (Hijri) calendar. */
    public const TYPE_HIJRI = 'hijri';

    /** Date that follows the Coptic (Orthodox) Easter cycle. */
    public const TYPE_COPTIC = 'coptic';

    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $nameAr,
        public readonly DateTimeImmutable $date,
        public readonly string $type,
        public readonly ?string $hijriDate = null,
    ) {
    }

    public function name(string $lang = 'en'): string
    {
        return str_starts_with(strtolower($lang), 'ar') ? $this->nameAr : $this->name;
    }

    public function iso(): string
    {
        return $this->date->format('Y-m-d');
    }

    public function isSameDay(DateTimeInterface|string $date): bool
    {
        $iso = $date instanceof DateTimeInterface ? $date->format('Y-m-d') : trim($date);

        return $iso === $this->iso();
    }

    /**
     * @return array{key: string, name: string, name_ar: string, date: string, type: string, hijri_date: ?string}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'name' => $this->name,
            'name_ar' => $this->nameAr,
            'date' => $this->iso(),
            'type' => $this->type,
            'hijri_date' => $this->hijriDate,
        ];
    }

    /**
     * @return array{key: string, name: string, name_ar: string, date: string, type: string, hijri_date: ?string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function __toString(): string
    {
        return $this->iso().' '.$this->name;
    }
}
