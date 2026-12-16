<?php

namespace App\Support\Matching;

use App\Models\ContactPoint;
use App\Models\Person;
use Illuminate\Support\Collection;

/**
 * Cerca le persone già in anagrafica che potrebbero corrispondere a un
 * referente dichiarato.
 *
 * `Person` non contiene dati fiscali (regola architetturale del CRM), quindi
 * la chiave forte è l'email, cercata fra i contact point di categoria email.
 */
class PersonMatcher
{
    public const CERTAIN = 'certain';
    public const PROBABLE = 'probable';
    public const SUSPECT = 'suspect';

    /**
     * @return Collection<int, array{person: Person, level: string, reason: string}>
     */
    public function candidatesFor(?string $firstName, ?string $lastName, ?string $email): Collection
    {
        $normalizedFirst = NameNormalizer::basic($firstName);
        $normalizedLast = NameNormalizer::basic($lastName);
        $normalizedEmail = mb_strtolower(trim((string) $email), 'UTF-8');

        if ($normalizedLast === '' && $normalizedEmail === '') {
            return collect();
        }

        $results = collect();
        $seen = [];

        foreach ($this->byEmail($normalizedEmail) as $person) {
            $seen[$person->id] = true;
            $results->push($this->row($person, self::CERTAIN, 'Stessa email'));
        }

        foreach ($this->byName($normalizedFirst, $normalizedLast) as $person) {
            if (isset($seen[$person->id])) {
                continue;
            }

            $seen[$person->id] = true;

            $level = $normalizedFirst !== '' && NameNormalizer::basic($person->first_name) === $normalizedFirst
                ? self::PROBABLE
                : self::SUSPECT;

            $results->push($this->row(
                $person,
                $level,
                $level === self::PROBABLE ? 'Stesso nome e cognome' : 'Stesso cognome'
            ));
        }

        $order = [self::CERTAIN => 1, self::PROBABLE => 2, self::SUSPECT => 3];

        return $results
            ->sortBy(fn (array $row) => $order[$row['level']])
            ->values();
    }

    /**
     * @return Collection<int, Person>
     */
    protected function byEmail(string $email): Collection
    {
        if ($email === '') {
            return collect();
        }

        $personIds = ContactPoint::query()
            ->where('owner_type', 'person')
            ->whereHas('contactType', fn ($query) => $query->where('category', 'email'))
            ->whereRaw('LOWER(value) = ?', [$email])
            ->pluck('owner_id')
            ->unique();

        if ($personIds->isEmpty()) {
            return collect();
        }

        return Person::query()
            ->whereIn('id', $personIds)
            ->orderBy('last_name')
            ->get();
    }

    /**
     * @return Collection<int, Person>
     */
    protected function byName(string $firstName, string $lastName): Collection
    {
        if ($lastName === '') {
            return collect();
        }

        return Person::query()
            ->whereRaw('LOWER(last_name) LIKE ?', ['%' . $lastName . '%'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(25)
            ->get()
            ->filter(fn (Person $person) => NameNormalizer::basic($person->last_name) === $lastName)
            ->values();
    }

    protected function row(Person $person, string $level, string $reason): array
    {
        return [
            'person' => $person,
            'level' => $level,
            'reason' => $reason,
        ];
    }
}
