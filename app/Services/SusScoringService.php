<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Standard Brooke (1996) 10-item System Usability Scale (SUS) calculator.
 */
class SusScoringService
{
    /**
     * @param  array<int, int|string>  $answers  10 ordered ratings (1..5)
     */
    public function calculate(array $answers): float
    {
        $values = array_values($answers);
        if (count($values) !== 10) {
            throw new InvalidArgumentException('Kuesioner SUS wajib berisi tepat 10 butir jawaban.');
        }

        $sum = 0;
        foreach ($values as $index => $raw) {
            $score = (int) $raw;
            if ($score < 1 || $score > 5) {
                throw new InvalidArgumentException('Skor tiap item SUS harus berada di rentang 1 sampai 5.');
            }

            // 0-based index: even indexes (0,2,4,6,8) correspond to odd items (Q1,Q3,Q5,Q7,Q9).
            $sum += ($index % 2 === 0) ? ($score - 1) : (5 - $score);
        }

        return round($sum * 2.5, 2);
    }
}
