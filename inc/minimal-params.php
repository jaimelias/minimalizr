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
    public static function titles(array $languages): array
    {
        $fields = [];
        foreach ($languages as $language) {
            $fields['minimal_title_mod_' . $language] = self::field(self::TITLE_MAX_LENGTH);
        }
        self::register_fields('title_details', $fields);
        $values = self::group('title_details');
        unset($values['minimal_title_mod_nonce']);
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
                $value = Dy_WAF::filter(self::scope('alert_details'), $key, $value ?? '');
                return $field['sanitize']($value);
            });
        }
    }
}
