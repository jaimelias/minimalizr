<?php

if (!defined('WPINC')) exit;

final class Minimalizr_Params extends Dy_Params
{
    public const TITLE_MAX_LENGTH = 255;
    public const ALERT_MAX_LENGTH = 10000;

    protected static function definitions(): array
    {
        return [
            'layout_details' => [
                'minimalizr_nonce' => self::field(12),
                'minimalizr_width' => self::choice(5, ['fixed', 'fluid', 'full']),
                'minimalizr_box' => self::choice(6, ['skip', 'render']),
            ],
            'title_details' => [
                'minimal_title_mod_nonce' => self::field(12),
            ],
        ];
    }

    /** Resolve language names only when the metadata or settings handler runs. */
    public static function titles(array $languages, int $post_id): array
    {
        $fields = [];
        foreach ($languages as $language) {
            $fields['minimal_title_mod_' . $language] = self::field(self::TITLE_MAX_LENGTH);
        }
        self::register_fields('title_details', $fields);
        $values = [];
        foreach (array_keys($fields) as $key) {
            // An existing long title can be resubmitted unchanged when editing another field.
            $stored = get_post_meta($post_id, $key, true);
            if (is_string($stored) && !Dy_WAF::allows(self::scope('title_details'), $key, $stored)
                && secure_post($key, null, 'strval') === $stored) continue;
            $values[$key] = self::get('title_details', $key);
        }
        return $values;
    }

    public static function register_alerts(string $group, string $suffix): void
    {
        $fields = [
            'dy_site_alert' . $suffix => self::field(self::ALERT_MAX_LENGTH, 'wp_kses_post'),
            'dy_footer_alert' . $suffix => self::field(self::ALERT_MAX_LENGTH, 'wp_kses_post'),
        ];
        self::register_fields('alert_details', $fields);
        foreach ($fields as $key => $field) {
            // The Settings API supplies the unslashed value, including programmatic updates.
            register_setting($group, $key, static function (mixed $value) use ($key, $field): string {
                // A textarea counts each submitted CRLF as one character.
                if (is_string($value)) $value = str_replace(["\r\n", "\r"], "\n", $value);
                $value = Dy_WAF::filter(self::scope('alert_details'), $key, $value ?? '');
                return $field['sanitize']($value);
            });
        }
    }
}
