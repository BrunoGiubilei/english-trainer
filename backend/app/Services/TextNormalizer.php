<?php

namespace App\Services;

class TextNormalizer
{
    /**
     * Contração -> palavras equivalentes. Expande os dois lados para que
     * "I'm" (alvo) e "I am" (transcrição) cheguem ao mesmo texto.
     */
    private const CONTRACTIONS = [
        "i'm" => ['i', 'am'],
        "i've" => ['i', 'have'],
        "i'll" => ['i', 'will'],
        "i'd" => ['i', 'would'],
        "you're" => ['you', 'are'],
        "you've" => ['you', 'have'],
        "you'll" => ['you', 'will'],
        "you'd" => ['you', 'would'],
        "he's" => ['he', 'is'],
        "she's" => ['she', 'is'],
        "it's" => ['it', 'is'],
        "we're" => ['we', 'are'],
        "we've" => ['we', 'have'],
        "we'll" => ['we', 'will'],
        "they're" => ['they', 'are'],
        "they've" => ['they', 'have'],
        "they'll" => ['they', 'will'],
        "that's" => ['that', 'is'],
        "there's" => ['there', 'is'],
        "what's" => ['what', 'is'],
        "let's" => ['let', 'us'],
        "don't" => ['do', 'not'],
        "doesn't" => ['does', 'not'],
        "didn't" => ['did', 'not'],
        "can't" => ['can', 'not'],
        "couldn't" => ['could', 'not'],
        "won't" => ['will', 'not'],
        "wouldn't" => ['would', 'not'],
        "shouldn't" => ['should', 'not'],
        "isn't" => ['is', 'not'],
        "aren't" => ['are', 'not'],
        "wasn't" => ['was', 'not'],
        "weren't" => ['were', 'not'],
        "haven't" => ['have', 'not'],
        "hasn't" => ['has', 'not'],
        "hadn't" => ['had', 'not'],
    ];

    private const ONES = [
        'zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight',
        'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen',
        'sixteen', 'seventeen', 'eighteen', 'nineteen',
    ];

    private const TENS = [
        2 => 'twenty', 3 => 'thirty', 4 => 'forty', 5 => 'fifty',
        6 => 'sixty', 7 => 'seventy', 8 => 'eighty', 9 => 'ninety',
    ];

    /** Acentos viram ASCII: "São Sebastião do Paraíso" -> "sao sebastiao do paraiso". */
    private const ACCENTS = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n',
    ];

    /**
     * Normaliza um texto em uma lista de palavras comparáveis:
     * minúsculas, sem pontuação, contrações expandidas, números por extenso.
     *
     * @return string[]
     */
    public function normalize(string $text): array
    {
        $text = mb_strtolower($text);
        $text = strtr($text, self::ACCENTS);
        $text = str_replace(['’', '‘', '`'], "'", $text);

        // "7am" -> " seven am ", "2024" -> " twenty twenty four "
        $text = preg_replace_callback(
            '/\d+(?:[.,]\d+)?/',
            fn (array $match) => ' '.$this->numberToWords($match[0]).' ',
            $text
        );

        preg_match_all("/[a-z']+/", $text, $matches);

        $tokens = [];
        foreach ($matches[0] as $raw) {
            $word = trim($raw, "'");
            if ($word === '') {
                continue;
            }

            if (isset(self::CONTRACTIONS[$word])) {
                array_push($tokens, ...self::CONTRACTIONS[$word]);
            } elseif (str_ends_with($word, "'s")) {
                // possessivo: "bruno's" -> "bruno"
                $tokens[] = substr($word, 0, -2);
            } else {
                $tokens[] = $word;
            }
        }

        return $tokens;
    }

    private function numberToWords(string $number): string
    {
        $number = str_replace(',', '.', $number);

        if (str_contains($number, '.')) {
            [$int, $dec] = explode('.', $number, 2);
            $words = $this->intToWords((int) $int).' point';
            foreach (str_split($dec) as $digit) {
                $words .= ' '.self::ONES[(int) $digit];
            }

            return $words;
        }

        $int = (int) $number;

        // anos: 1999 -> "nineteen ninety nine", 2024 -> "twenty twenty four"
        if ($int >= 1100 && $int <= 2099 && strlen(ltrim($number, '0')) === 4) {
            $high = intdiv($int, 100);
            $low = $int % 100;
            $words = $this->twoDigits($high);
            if ($low > 0) {
                $words .= ' '.$this->twoDigits($low);
            }

            return $words;
        }

        return $this->intToWords($int);
    }

    private function twoDigits(int $number): string
    {
        if ($number < 20) {
            return self::ONES[$number];
        }

        $tens = intdiv($number, 10);
        $ones = $number % 10;

        return self::TENS[$tens].($ones > 0 ? ' '.self::ONES[$ones] : '');
    }

    private function intToWords(int $number): string
    {
        if ($number < 100) {
            return $this->twoDigits($number);
        }

        if ($number < 1000) {
            $rest = $number % 100;
            $words = self::ONES[intdiv($number, 100)].' hundred';

            return $rest > 0 ? $words.' '.$this->intToWords($rest) : $words;
        }

        if ($number < 1_000_000) {
            $rest = $number % 1000;
            $words = $this->intToWords(intdiv($number, 1000)).' thousand';

            return $rest > 0 ? $words.' '.$this->intToWords($rest) : $words;
        }

        $rest = $number % 1_000_000;

        return $this->intToWords(intdiv($number, 1_000_000)).' million'
            .($rest > 0 ? ' '.$this->intToWords($rest) : '');
    }
}
