<?php

namespace App\Services\Localization\Contracts;

/**
 * Translates texts once, by command (php artisan lang:translate), into the translation
 * files. Never called while serving a page. Drivers: DeepL and a fake for tests and CI.
 */
interface MachineTranslator
{
    /**
     * @param  list<string>  $texts  English; placeholders are wrapped as <x>name</x> and must come back unchanged.
     * @return list<string> In the same order.
     */
    public function translate(array $texts, string $to): array;
}
