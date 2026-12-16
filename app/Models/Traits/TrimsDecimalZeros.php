<?php

namespace App\Models\Traits;

/**
 * afterFind callback: "2440.00" -> "2440", "12.50" -> "12.5" for the columns
 * listed in $trimDecimalFields. Keeps the display the same as when these
 * columns were FLOAT/DOUBLE (they are DECIMAL(10,2) since FixSchemaIssues).
 */
trait TrimsDecimalZeros
{
    protected function trimDecimalZeros(array $data)
    {
        if (empty($data['data'])) {
            return $data;
        }

        $trimRow = function (array $row): array {
            foreach ($this->trimDecimalFields as $field) {
                if (isset($row[$field]) && is_string($row[$field]) && str_contains($row[$field], '.')) {
                    $row[$field] = rtrim(rtrim($row[$field], '0'), '.');
                }
            }
            return $row;
        };

        if (! empty($data['singleton'])) {
            $data['data'] = is_array($data['data']) ? $trimRow($data['data']) : $data['data'];
        } else {
            $data['data'] = array_map(static fn ($r) => is_array($r) ? $trimRow($r) : $r, $data['data']);
        }

        return $data;
    }
}
