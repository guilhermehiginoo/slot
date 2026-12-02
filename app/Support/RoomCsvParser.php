<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Normalizer;

class RoomCsvParser
{
    /** @return array{valid: array<int, array<string, mixed>>, errors: array<int, array{line: int, reason: string}>} */
    public function parse(UploadedFile $file): array
    {
        $content   = ltrim((string) file_get_contents($file->getRealPath()), "\xEF\xBB\xBF");
        $lines     = preg_split('/\r\n|\n|\r/', $content) ?: [];
        $separator = str_contains($lines[0] ?? '', ';') ? ';' : ',';
        $rows      = array_map(fn (string $line) => str_getcsv($line, $separator, '"', '\\'), $lines);
        $header    = array_shift($rows);
        $expected  = ['building', 'floor', 'name', 'type', 'capacity'];

        if ($header !== $expected) {
            return [
                'valid'  => [],
                'errors' => [['line' => 1, 'reason' => 'Cabeçalho inválido. Use: building,floor,name,type,capacity']],
            ];
        }

        $valid  = [];
        $errors = [];
        $keys   = [];

        foreach ($rows as $index => $cells) {
            $line = $index + 2;

            if (count($cells) === 1 && trim((string) $cells[0]) === '') {
                continue;
            }

            if (count($cells) !== 5) {
                $errors[] = ['line' => $line, 'reason' => 'A linha não contém os cinco campos exigidos'];

                continue;
            }

            [$building, $floor, $name, $type, $capacity] = array_map(
                fn ($value) => $this->normalizeText((string) $value),
                $cells,
            );
            $lineErrors = [];

            if ($building === '') {
                $lineErrors[] = 'building é obrigatório';
            } elseif (mb_strlen($building) > 100) {
                $lineErrors[] = 'building deve ter no máximo 100 caracteres';
            }

            if (!preg_match('/^-?\d+$/', $floor) || (int) $floor < -10 || (int) $floor > 100) {
                $lineErrors[] = 'floor deve ser inteiro entre -10 e 100';
            }

            if ($name === '') {
                $lineErrors[] = 'name é obrigatório';
            } elseif (mb_strlen($name) > 100) {
                $lineErrors[] = 'name deve ter no máximo 100 caracteres';
            }

            if (!in_array($type, ['classroom', 'lab', 'study_room', 'auditorium'], true)) {
                $lineErrors[] = 'type inválido';
            }

            if (!preg_match('/^\d+$/', $capacity) || (int) $capacity < 1 || (int) $capacity > 1000) {
                $lineErrors[] = 'capacity deve ser inteiro positivo entre 1 e 1000';
            }

            $key = self::comparisonKey($building, $name);

            if ($building !== '' && $name !== '') {
                if (isset($keys[$key])) {
                    $lineErrors[] = "duplicata de prédio e nome; a primeira ocorrência está na linha {$keys[$key]}";
                } else {
                    $keys[$key] = $line;
                }
            }

            if ($lineErrors !== []) {
                $errors[] = ['line' => $line, 'reason' => implode('; ', $lineErrors)];

                continue;
            }

            $valid[] = [
                'building' => $building,
                'floor'    => (int) $floor,
                'name'     => $name,
                'type'     => $type,
                'capacity' => (int) $capacity,
            ];
        }

        return ['valid' => $valid, 'errors' => $errors];
    }

    public function normalizeText(string $value): string
    {
        $value = trim(class_exists(Normalizer::class) ? (Normalizer::normalize($value, Normalizer::FORM_C) ?: $value) : $value);
        $value = preg_replace('/\p{Mn}+/u', '', $value) ?? $value;

        return preg_replace('/\s+/u', ' ', $value) ?? $value;
    }

    public static function comparisonKey(string $building, string $name): string
    {
        $building = mb_strtolower(self::stripAccents(trim($building)), 'UTF-8');
        $name     = mb_strtolower(self::stripAccents(trim($name)), 'UTF-8');

        return preg_replace('/\s+/u', ' ', "{$building}\0{$name}") ?? "{$building}\0{$name}";
    }

    private static function stripAccents(string $value): string
    {
        $value = class_exists(Normalizer::class) ? (Normalizer::normalize($value, Normalizer::FORM_D) ?: $value) : $value;

        return preg_replace('/\p{Mn}+/u', '', $value) ?? $value;
    }
}
