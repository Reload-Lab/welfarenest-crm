<?php

namespace App\Support\Matching;

/**
 * Normalizzazione dei nomi usata dai matcher.
 *
 * Vive a parte perché serve sia alle organizzazioni sia alle persone, e
 * perché il modulo di importazione la riuserà: la regola di confronto deve
 * essere una sola in tutto il CRM.
 */
class NameNormalizer
{
    /**
     * Forme societarie rimosse prima del confronto: "Rossi S.p.A." e
     * "Rossi Spa" devono risultare la stessa organizzazione.
     */
    protected const LEGAL_FORMS = [
        's.p.a.', 'spa', 's.r.l.s.', 'srls', 's.r.l.', 'srl',
        's.n.c.', 'snc', 's.a.s.', 'sas', 's.c.a.r.l.', 'scarl',
        's.c.r.l.', 'scrl', 'soc. coop.', 'societa cooperativa',
        'cooperativa', 'societa', 'ente', 'fondazione', 'associazione',
    ];

    protected const ACCENTS = [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'å' => 'a',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n',
    ];

    /**
     * Minuscole, accenti rimossi, punteggiatura e spazi multipli compattati.
     */
    public static function basic(?string $value): string
    {
        $value = mb_strtolower(trim((string) $value), 'UTF-8');
        $value = strtr($value, self::ACCENTS);
        $value = preg_replace('/[^a-z0-9\s.]/u', ' ', $value) ?? '';

        return trim(preg_replace('/\s+/', ' ', $value) ?? '');
    }

    /**
     * Come basic(), ma senza forme societarie: per i nomi di organizzazione.
     */
    public static function organization(?string $value): string
    {
        $value = self::basic($value);

        foreach (self::LEGAL_FORMS as $form) {
            $value = str_replace(' ' . $form, ' ', ' ' . $value . ' ');
            $value = trim(preg_replace('/\s+/', ' ', $value) ?? '');
        }

        // I punti servivano solo a riconoscere le forme societarie.
        $value = str_replace('.', '', $value);

        return trim(preg_replace('/\s+/', ' ', $value) ?? '');
    }

    /**
     * Percentuale di somiglianza fra due stringhe già normalizzate.
     */
    public static function similarity(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0.0;
        }

        similar_text($a, $b, $percent);

        return (float) $percent;
    }
}
