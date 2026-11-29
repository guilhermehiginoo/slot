<?php

namespace App\Models;

use Database\Factories\MonitorReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * @property string $id
 * @property int $class_monitor_id
 * @property string $month
 * @property int $rating
 * @property string|null $comment
 */
#[Fillable(['class_monitor_id', 'month', 'rating', 'comment'])]
class MonitorReview extends Model
{
    /** @use HasFactory<MonitorReviewFactory> */
    use HasFactory;
    use HasUuids;

    public $timestamps = false;

    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    /** @return Attribute<int, int> */
    protected function rating(): Attribute
    {
        return Attribute::set(function (int $value): int {
            if ($value < 1 || $value > 5) {
                throw new InvalidArgumentException('A nota deve estar entre 1 e 5.');
            }

            return $value;
        });
    }

    /** @return array{string, string} */
    public static function recentMonths(): array
    {
        $month = now('America/Fortaleza')->startOfMonth();

        return [$month->copy()->subMonths(2)->format('Y-m'), $month->format('Y-m')];
    }
}
