<?php

namespace App\Support;

/**
 * UTM-мітки з запиту вітрини: правила валідації та очищення.
 */
class Utm
{
    public const KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    /**
     * @return array<string, string>
     */
    public static function rules(): array
    {
        $rules = ['utm' => 'nullable|array'];

        foreach (self::KEYS as $key) {
            $rules['utm.'.$key] = 'nullable|string|max:255';
        }

        return $rules;
    }

    /**
     * Лишає тільки відомі непорожні мітки; якщо жодної — null.
     *
     * @return array<string, string>|null
     */
    public static function clean(mixed $utm): ?array
    {
        if (! is_array($utm)) {
            return null;
        }

        $clean = [];
        foreach (self::KEYS as $key) {
            $value = trim((string) ($utm[$key] ?? ''));
            if ($value !== '') {
                $clean[$key] = $value;
            }
        }

        return $clean === [] ? null : $clean;
    }

    /**
     * Один рядок для листа й адмінки: «google / cpc / winter_sale».
     */
    public static function summary(mixed $utm): ?string
    {
        $clean = self::clean($utm);

        return $clean ? implode(' / ', $clean) : null;
    }
}
