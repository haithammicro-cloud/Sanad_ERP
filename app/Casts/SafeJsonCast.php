<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class SafeJsonCast implements CastsAttributes
{
    /**
     * Cast the given value from the database to an array.
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        if (is_null($value)) {
            return [];
        }

        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            // Handle recursively if it was multi-encoded JSON
            while (is_string($decoded)) {
                $nested = json_decode($decoded, true);
                if ($nested === null) {
                    break;
                }
                $decoded = $nested;
            }

            if (is_array($decoded)) {
                return $decoded;
            }

            if (trim($value) === '' || trim($value) === '""' || trim($value) === "''") {
                return [];
            }

            return ['raw_value' => $value];
        }

        return (array) $value;
    }

    /**
     * Prepare the given value for storage.
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if (is_null($value)) {
            return null;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            while (is_string($decoded)) {
                $nested = json_decode($decoded, true);
                if ($nested === null) {
                    break;
                }
                $decoded = $nested;
            }

            if (is_array($decoded)) {
                return json_encode($decoded, JSON_UNESCAPED_UNICODE);
            }

            return json_encode(['value' => $value], JSON_UNESCAPED_UNICODE);
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE);
    }
}
