<?php

namespace App\Console\Commands\Localization;

use App\Services\Localization\Locales;
use App\Services\Localization\MessageSyntax;
use App\Services\Localization\TextScanner;
use App\Services\Localization\Translator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use MessageFormatter;

#[Signature('lang:check
    {--write : Update lang/en.json from the code and regenerate the test languages}
    {--locale= : List the missing and unused texts of one language}')]
#[Description('Check the translation files against the texts used in the code')]
class CheckTranslations extends Command
{
    public function handle(Locales $locales, TextScanner $scanner): int
    {
        $used = $scanner->scan();
        $source = $locales->source();

        if ($this->option('write')) {
            $this->write($source, array_combine(array_keys($used), array_map(Translator::sourceText(...), array_keys($used))));

            foreach (array_filter($locales->all(), fn (array $locale): bool => $locale['pseudo'] ?? false) as $code => $locale) {
                $this->write($code, array_combine(array_keys($used), array_map($this->pseudo(...), array_keys($used))));
            }
        }

        $errors = [];
        $rows = [];

        foreach (File::glob(lang_path('*.json')) as $path) {
            $code = basename($path, '.json');

            if (! isset($locales->all()[$code])) {
                $errors[] = "{$code}: not in config/locales.php";

                continue;
            }

            $texts = json_decode(File::get($path), true);

            if (! is_array($texts)) {
                $errors[] = "{$code}: not valid JSON";

                continue;
            }

            $missing = array_keys(array_diff_key($used, array_filter($texts, fn (mixed $text): bool => $text !== '')));
            $unused = array_keys(array_diff_key($texts, $used));
            $rows[$code] = [$code, count($used) - count($missing), count($missing), count($unused)];

            if ($this->option('locale') === $code) {
                $this->list('Missing', $missing);
                $this->list('Not used any more', $unused);
            }

            if ($code === $source) {
                foreach ($missing as $key) {
                    $errors[] = "{$code}: missing \"{$key}\" ({$used[$key]})";
                }
            }

            foreach ($texts as $key => $text) {
                $problem = $text === '' ? null : $this->problem((string) $key, $text, $code, $locales);

                if ($problem !== null) {
                    $errors[] = "{$code}: {$problem} in \"{$key}\"";
                }
            }
        }

        if (! isset($rows[$source])) {
            $errors[] = "{$source}: there is no lang/{$source}.json";
        }

        $this->table(['Language', 'Translated', 'Missing', 'Not used'], $rows);

        foreach ($errors as $error) {
            $this->components->error($error);
        }

        if ($errors !== []) {
            $this->line('New or changed texts: run <info>php artisan lang:check --write</info> and commit lang/en.json.');

            return self::FAILURE;
        }

        $this->components->info('The translation files are in order.');

        return self::SUCCESS;
    }

    /**
     * What is wrong with a translation, if anything.
     */
    private function problem(string $key, mixed $text, string $code, Locales $locales): ?string
    {
        if (! is_string($text)) {
            return 'not a text';
        }

        $english = Translator::sourceText($key);
        $arguments = MessageSyntax::arguments($english);

        return match (true) {
            $code === $locales->source() && $text !== $english => 'the English text differs from its key',
            MessageSyntax::arguments($text) !== $arguments => 'the placeholders differ (expected '.(implode(' ', $arguments) ?: 'none').')',
            str_starts_with($arguments[0] ?? '', '{') && MessageFormatter::formatMessage($locales->all()[$code]['plural'], $text, []) === false => 'invalid message syntax',
            default => null,
        };
    }

    /**
     * Accented and about a third longer, so untranslated and cut-off texts stand out.
     */
    private function pseudo(string $key): string
    {
        $english = Translator::sourceText($key);
        $accented = MessageSyntax::mapText($english, fn (string $text): string => (string) preg_replace_callback(
            '/(?<![\w:]):[A-Za-z]\w*|<[^>]*>|[A-Za-z]+/',
            fn (array $match): string => ctype_alpha($match[0]) ? strtr($match[0], [
                'a' => 'á', 'c' => 'ç', 'e' => 'é', 'i' => 'î', 'n' => 'ñ', 'o' => 'ö', 's' => 'š', 'u' => 'û', 'y' => 'ý',
                'A' => 'Å', 'C' => 'Ç', 'E' => 'É', 'I' => 'Î', 'N' => 'Ñ', 'O' => 'Ö', 'S' => 'Š', 'U' => 'Û', 'Y' => 'Ý',
            ]) : $match[0],
            $text,
        ));

        // Long texts grow by whole words, as real translations do, not by one unbreakable run.
        $padding = str_repeat('~', (int) ceil(mb_strlen($english) * 0.3));
        $padding = strlen($padding) > 10 ? ' '.implode(' ', str_split($padding, 10)) : $padding;

        return '['.$accented.$padding.']';
    }

    /**
     * @param  array<string, string>  $texts
     */
    private function write(string $code, array $texts): void
    {
        File::ensureDirectoryExists(lang_path());
        File::put(lang_path("{$code}.json"), json_encode((object) $texts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
    }

    /**
     * @param  list<string>  $texts
     */
    private function list(string $title, array $texts): void
    {
        if ($texts !== []) {
            $this->components->twoColumnDetail("<options=bold>{$title}</>", (string) count($texts));
            $this->components->bulletList($texts);
        }
    }
}
