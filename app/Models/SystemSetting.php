<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value', 'type', 'group', 'description'])]
class SystemSetting extends Model
{
    /** @var array<string, string> */
    protected $casts = [
        'id' => 'integer',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::remember('system-setting:'.$key, 300, static function () use ($key, $default): mixed {
            $setting = static::query()->where('key', $key)->first();

            return $setting?->value ?? $default;
        });
    }

    public static function set(string $key, mixed $value, string $group = 'general'): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value, 'group' => $group],
        );

        Cache::forget('system-setting:'.$key);
    }

    /**
     * @return array<string, string>
     */
    public static function getGroup(string $group): array
    {
        return static::query()
            ->where('group', $group)
            ->pluck('value', 'key')
            ->all();
    }
}
