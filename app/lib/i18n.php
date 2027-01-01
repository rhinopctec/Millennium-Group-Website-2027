<?php
/** Site texts live in app/lang/en.php. The site is in English; add a file and a line here for another language. */
const LANGS = ['en' => 'English'];
const DEFAULT_LANG = 'en';

function valid_lang($code): string
{
    return is_string($code) && isset(LANGS[$code]) ? $code : DEFAULT_LANG;
}

/** Current language. Pass a code to change it for the rest of the request. */
function lang(?string $set = null): string
{
    static $lang = DEFAULT_LANG;
    return $set === null ? $lang : ($lang = valid_lang($set));
}

/** Run $work in another language. */
function with_lang(string $code, callable $work)
{
    $before = lang();
    lang($code);
    try {
        return $work();
    } finally {
        lang($before);
    }
}

function lang_lookup(string $code, string $key)
{
    static $files = [];
    $value = $files[$code] ??= require APP_DIR . '/lang/' . $code . '.php';
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return null;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Plain text for $key; %s placeholders are filled from $args. Escape it with e() before printing. */
function t(string $key, ...$args): string
{
    $text = lang_lookup(lang(), $key);
    if (!is_string($text)) {
        return $key;
    }
    return $args ? vsprintf($text, $args) : $text;
}

/** List (array) for $key. */
function tl(string $key): array
{
    $list = lang_lookup(lang(), $key);
    return is_array($list) ? $list : [];
}

/** Escaped HTML for $key, where *words* become the accent colour. */
function th(string $key, ...$args): string
{
    return preg_replace('/\*([^*]+)\*/', '<span class="accent">$1</span>', e(t($key, ...$args))) ?? '';
}
