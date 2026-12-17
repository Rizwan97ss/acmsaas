<?php

/*
|--------------------------------------------------------------------------
| Languages
|--------------------------------------------------------------------------
|
| Every language the platform knows. To add one: add an entry here and a file
| lang/{code}.json. No code changes.
|
| code       BCP-47 code; also the translation file's name.
| base       Language a variant falls back to. Its file then only holds what differs.
|            pt-BR/pt-PT and zh-Hans/zh-Hant have none: each is a complete file, so
|            one never shows the other's text.
| direction  ltr or rtl. Never test for a language code to find this out.
| font       Font stack for the script.
| plural     ICU/CLDR locale whose plural rules apply.
| status     enabled | beta | disabled. A language without a translation file stays
|            hidden whatever its status.
| tier       reviewed (by a native speaker) | machine.
|
*/

return [

    // The language the code is written in. Its texts are the keys of every file.
    'source' => 'en',

    // Show the generated test languages (php artisan lang:check --write). Never in production.
    'pseudo' => (bool) env('LOCALES_PSEUDO', env('APP_ENV') === 'local'),

    'supported' => [
        'en' => ['name' => 'English', 'native' => 'English', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'en', 'base' => null, 'status' => 'enabled', 'tier' => 'reviewed'],
        'en-US' => ['name' => 'English (United States)', 'native' => 'English (US)', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'en', 'base' => 'en', 'status' => 'enabled', 'tier' => 'reviewed'],
        'en-GB' => ['name' => 'English (United Kingdom)', 'native' => 'English (UK)', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'en', 'base' => 'en', 'status' => 'enabled', 'tier' => 'reviewed'],
        'es' => ['name' => 'Spanish', 'native' => 'Español', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'es', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'es-419' => ['name' => 'Spanish (Latin America)', 'native' => 'Español (Latinoamérica)', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'es', 'base' => 'es', 'status' => 'beta', 'tier' => 'machine'],
        'pt-BR' => ['name' => 'Portuguese (Brazil)', 'native' => 'Português (Brasil)', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'pt-BR', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'pt-PT' => ['name' => 'Portuguese (Portugal)', 'native' => 'Português (Portugal)', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'pt-PT', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'fr' => ['name' => 'French', 'native' => 'Français', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'fr', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'fr-CA' => ['name' => 'French (Canada)', 'native' => 'Français (Canada)', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'fr', 'base' => 'fr', 'status' => 'beta', 'tier' => 'machine'],
        'de' => ['name' => 'German', 'native' => 'Deutsch', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'de', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'it' => ['name' => 'Italian', 'native' => 'Italiano', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'it', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'nl' => ['name' => 'Dutch', 'native' => 'Nederlands', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'nl', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'pl' => ['name' => 'Polish', 'native' => 'Polski', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'pl', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'ro' => ['name' => 'Romanian', 'native' => 'Română', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'ro', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'cs' => ['name' => 'Czech', 'native' => 'Čeština', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'cs', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'el' => ['name' => 'Greek', 'native' => 'Ελληνικά', 'direction' => 'ltr', 'script' => 'Grek', 'font' => 'greek', 'plural' => 'el', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'sv' => ['name' => 'Swedish', 'native' => 'Svenska', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'sv', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'ru' => ['name' => 'Russian', 'native' => 'Русский', 'direction' => 'ltr', 'script' => 'Cyrl', 'font' => 'cyrillic', 'plural' => 'ru', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'uk' => ['name' => 'Ukrainian', 'native' => 'Українська', 'direction' => 'ltr', 'script' => 'Cyrl', 'font' => 'cyrillic', 'plural' => 'uk', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'tr' => ['name' => 'Turkish', 'native' => 'Türkçe', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'tr', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'ar' => ['name' => 'Arabic', 'native' => 'العربية', 'direction' => 'rtl', 'script' => 'Arab', 'font' => 'arabic', 'plural' => 'ar', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'fa' => ['name' => 'Persian', 'native' => 'فارسی', 'direction' => 'rtl', 'script' => 'Arab', 'font' => 'arabic', 'plural' => 'fa', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'ur' => ['name' => 'Urdu', 'native' => 'اردو', 'direction' => 'rtl', 'script' => 'Arab', 'font' => 'nastaliq', 'plural' => 'ur', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'he' => ['name' => 'Hebrew', 'native' => 'עברית', 'direction' => 'rtl', 'script' => 'Hebr', 'font' => 'hebrew', 'plural' => 'he', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'hi' => ['name' => 'Hindi', 'native' => 'हिन्दी', 'direction' => 'ltr', 'script' => 'Deva', 'font' => 'devanagari', 'plural' => 'hi', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'bn' => ['name' => 'Bengali', 'native' => 'বাংলা', 'direction' => 'ltr', 'script' => 'Beng', 'font' => 'bengali', 'plural' => 'bn', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'pa' => ['name' => 'Punjabi', 'native' => 'ਪੰਜਾਬੀ', 'direction' => 'ltr', 'script' => 'Guru', 'font' => 'gurmukhi', 'plural' => 'pa', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'mr' => ['name' => 'Marathi', 'native' => 'मराठी', 'direction' => 'ltr', 'script' => 'Deva', 'font' => 'devanagari', 'plural' => 'mr', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'gu' => ['name' => 'Gujarati', 'native' => 'ગુજરાતી', 'direction' => 'ltr', 'script' => 'Gujr', 'font' => 'gujarati', 'plural' => 'gu', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'ta' => ['name' => 'Tamil', 'native' => 'தமிழ்', 'direction' => 'ltr', 'script' => 'Taml', 'font' => 'tamil', 'plural' => 'ta', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'te' => ['name' => 'Telugu', 'native' => 'తెలుగు', 'direction' => 'ltr', 'script' => 'Telu', 'font' => 'telugu', 'plural' => 'te', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'kn' => ['name' => 'Kannada', 'native' => 'ಕನ್ನಡ', 'direction' => 'ltr', 'script' => 'Knda', 'font' => 'kannada', 'plural' => 'kn', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'ml' => ['name' => 'Malayalam', 'native' => 'മലയാളം', 'direction' => 'ltr', 'script' => 'Mlym', 'font' => 'malayalam', 'plural' => 'ml', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'ne' => ['name' => 'Nepali', 'native' => 'नेपाली', 'direction' => 'ltr', 'script' => 'Deva', 'font' => 'devanagari', 'plural' => 'ne', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'si' => ['name' => 'Sinhala', 'native' => 'සිංහල', 'direction' => 'ltr', 'script' => 'Sinh', 'font' => 'sinhala', 'plural' => 'si', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'zh-Hans' => ['name' => 'Chinese (Simplified)', 'native' => '简体中文', 'direction' => 'ltr', 'script' => 'Hans', 'font' => 'chinese-simplified', 'plural' => 'zh-Hans', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'zh-Hant' => ['name' => 'Chinese (Traditional)', 'native' => '繁體中文', 'direction' => 'ltr', 'script' => 'Hant', 'font' => 'chinese-traditional', 'plural' => 'zh-Hant', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'ja' => ['name' => 'Japanese', 'native' => '日本語', 'direction' => 'ltr', 'script' => 'Jpan', 'font' => 'japanese', 'plural' => 'ja', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'ko' => ['name' => 'Korean', 'native' => '한국어', 'direction' => 'ltr', 'script' => 'Kore', 'font' => 'korean', 'plural' => 'ko', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'id' => ['name' => 'Indonesian', 'native' => 'Bahasa Indonesia', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'id', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'ms' => ['name' => 'Malay', 'native' => 'Bahasa Melayu', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'ms', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'th' => ['name' => 'Thai', 'native' => 'ไทย', 'direction' => 'ltr', 'script' => 'Thai', 'font' => 'thai', 'plural' => 'th', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'vi' => ['name' => 'Vietnamese', 'native' => 'Tiếng Việt', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'vi', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'fil' => ['name' => 'Filipino', 'native' => 'Filipino', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'fil', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'sw' => ['name' => 'Swahili', 'native' => 'Kiswahili', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'sw', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'ha' => ['name' => 'Hausa', 'native' => 'Hausa', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'ha', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'yo' => ['name' => 'Yoruba', 'native' => 'Yorùbá', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'yo', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],
        'am' => ['name' => 'Amharic', 'native' => 'አማርኛ', 'direction' => 'ltr', 'script' => 'Ethi', 'font' => 'ethiopic', 'plural' => 'am', 'base' => null, 'status' => 'beta', 'tier' => 'machine'],

        // Test languages: accented and a third longer, and the same right to left.
        'en-XA' => ['name' => 'Pseudo (long)', 'native' => '[Þšéûðö]', 'direction' => 'ltr', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'en', 'base' => null, 'status' => 'beta', 'tier' => 'machine', 'pseudo' => true],
        'ar-XB' => ['name' => 'Pseudo (right to left)', 'native' => '[Pseudo RTL]', 'direction' => 'rtl', 'script' => 'Latn', 'font' => 'latin', 'plural' => 'en', 'base' => null, 'status' => 'beta', 'tier' => 'machine', 'pseudo' => true],
    ],

    /*
    | What browsers send (Accept-Language) that has no entry above. Anything else is
    | tried without its last part: "de-AT" becomes "de".
    */
    'aliases' => [
        'zh' => 'zh-Hans', 'zh-CN' => 'zh-Hans', 'zh-SG' => 'zh-Hans',
        'zh-TW' => 'zh-Hant', 'zh-HK' => 'zh-Hant', 'zh-MO' => 'zh-Hant',
        'pt' => 'pt-BR', 'pt-AO' => 'pt-PT', 'pt-MZ' => 'pt-PT',
        'es-MX' => 'es-419', 'es-AR' => 'es-419', 'es-CO' => 'es-419', 'es-CL' => 'es-419', 'es-PE' => 'es-419',
        'es-VE' => 'es-419', 'es-EC' => 'es-419', 'es-GT' => 'es-419', 'es-CU' => 'es-419', 'es-BO' => 'es-419',
        'es-DO' => 'es-419', 'es-HN' => 'es-419', 'es-PY' => 'es-419', 'es-SV' => 'es-419', 'es-NI' => 'es-419',
        'es-CR' => 'es-419', 'es-PA' => 'es-419', 'es-UY' => 'es-419', 'es-PR' => 'es-419', 'es-US' => 'es-419',
        'iw' => 'he', 'in' => 'id', 'tl' => 'fil',
    ],

];
