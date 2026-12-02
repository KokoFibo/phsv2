<?php

namespace App\Support;

/** Bilingual helper for e-mails: Bahasa Indonesia first, 繁體中文 second (recipient language is unknown). */
class Bi
{
    /** @return array{id:string,zh:string} */
    public static function t(string $key, array $replace = []): array
    {
        return ['id' => __($key, $replace, 'id'), 'zh' => __($key, $replace, 'zh_TW')];
    }

    public static function subject(string $key, array $replace = []): string
    {
        $b = self::t($key, $replace);

        return $b['id'].' / '.$b['zh'];
    }
}
