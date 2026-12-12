<?php

namespace Wexample\SymfonyRemoteRne\Helper;

/**
 * Names as the register writes them, made to read in a sentence.
 */
final class RneNameHelper
{
    /**
     * The particles a family name keeps in lowercase: « Charles de Gaulle ».
     */
    private const array PARTICLES = ['de', 'du', 'des', "d'"];

    /**
     * `DE LA FONTAINE` reads « de La Fontaine », `D'ALMEIDA` « d'Almeida »,
     * `DUPRÉ-MARTIN` « Dupré-Martin ».
     */
    public static function capitalize(string $name): string
    {
        $parts = preg_split("/([\\s\\-'’])/u", mb_strtolower(trim($name)), -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $last = count($parts) - 1;

        foreach ($parts as $index => $part) {
            $next = $parts[$index + 1] ?? null;
            $particle = in_array($part, self::PARTICLES, true) || ('d' === $part && in_array($next, ["'", '’'], true));

            // A particle stays lowercase, unless it is all the name has left.
            if (! $particle || $index === $last) {
                $parts[$index] = mb_strtoupper(mb_substr($part, 0, 1)).mb_substr($part, 1);
            }
        }

        return implode('', $parts);
    }

    /**
     * What « de » becomes before a commune's name: « du Havre », « des
     * Mureaux », « d'Ajaccio », « de Paris ». A name opening on H is left
     * whole: whether its H elides is the word's own.
     */
    public static function of(string $commune): string
    {
        if (1 === preg_match('/^Le (.+)$/u', $commune, $match)) {
            return 'du '.$match[1];
        }

        if (1 === preg_match('/^Les (.+)$/u', $commune, $match)) {
            return 'des '.$match[1];
        }

        if (1 === preg_match('/^[AEIOUYÂÀÉÈÊËÎÏÔÛÙ]/u', $commune)) {
            return "d'".$commune;
        }

        return 'de '.$commune;
    }
}
