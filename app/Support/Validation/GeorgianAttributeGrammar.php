<?php

namespace App\Support\Validation;

/**
 * Georgian validation copy appends a genitive suffix to :attribute. A word that
 * already ends in U+10D8 then reads with a hyphen before that suffix. The genitive
 * drops that letter and appends the suffix without a hyphen.
 */
final class GeorgianAttributeGrammar
{
    /** Genitive suffix (U+10D8 U+10E1). */
    private const string GENITIVE_SUFFIX = "\u{10D8}\u{10E1}";

    public static function message(string $message, string $attributeLabel): string
    {
        $genitive = self::genitive($attributeLabel);

        if ($genitive === null) {
            return $message;
        }

        return str_replace(
            [':attribute-'.self::GENITIVE_SUFFIX, $attributeLabel.'-'.self::GENITIVE_SUFFIX],
            $genitive,
            $message,
        );
    }

    /**
     * Genitive of a phrase whose last letter is U+10D8. Null when the suffix should stay.
     */
    public static function genitive(string $phrase): ?string
    {
        $phrase = trim($phrase);

        if ($phrase === '' || ! preg_match("/\u{10D8}$/u", $phrase)) {
            return null;
        }

        return mb_substr($phrase, 0, -1).self::GENITIVE_SUFFIX;
    }
}
