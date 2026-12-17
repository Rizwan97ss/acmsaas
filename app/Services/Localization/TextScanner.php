<?php

namespace App\Services\Localization;

use Illuminate\Support\Facades\Blade;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Finds the texts the code asks to translate: __('…') and trans('…') in PHP and Blade,
 * t('…') and msg('…') in React. Only literal texts can be found, so a text in a variable
 * must be marked where it is written (msg() in React).
 */
class TextScanner
{
    private const string LITERAL = <<<'REGEX'
        '(?:[^'\\]|\\.)*'|"(?:[^"\\]|\\.)*"|`(?:[^`\\]|\\.)*`
        REGEX;

    /**
     * @return array<string, string> text => the first file that uses it
     */
    public function scan(): array
    {
        $texts = [];

        $php = Finder::create()->files()->name('*.php')->in([app_path(), config_path(), base_path('routes'), resource_path('views')])->sortByName();
        $react = Finder::create()->files()->name(['*.ts', '*.tsx'])->in(resource_path('js'))->exclude(['actions', 'routes', 'wayfinder'])->sortByName();

        foreach ([[$php, $this->inPhp(...)], [$react, $this->inReact(...)]] as [$files, $find]) {
            /** @var SplFileInfo $file */
            foreach ($files as $file) {
                $code = str_ends_with($file->getFilename(), '.blade.php') ? Blade::compileString($file->getContents()) : $file->getContents();

                foreach ($find($code) as $text) {
                    $texts[$text] ??= str_replace(base_path().'/', '', $file->getPathname());
                }
            }
        }

        ksort($texts, SORT_STRING);

        return $texts;
    }

    /**
     * @return list<string>
     */
    public function inPhp(string $code): array
    {
        $tokens = array_values(array_filter(token_get_all($code), fn (array|string $token): bool => ! is_array($token)
            || ! in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)));
        $texts = [];

        foreach ($tokens as $index => $token) {
            $literal = $tokens[$index + 2] ?? null;

            if (! is_array($token) || $token[0] !== T_STRING || ! in_array($token[1], ['__', 'trans'], true)
                || ($tokens[$index + 1] ?? null) !== '(' || ! is_array($literal) || $literal[0] !== T_CONSTANT_ENCAPSED_STRING
                || ! in_array($tokens[$index + 3] ?? null, [',', ')'], true)) {
                continue;
            }

            $text = $this->unquote($literal[1]);

            // Laravel's own files: validation.required, pagination.next.
            if (preg_match('/^[a-z_-]+(\.[a-z_-]+)+$/', $text) !== 1) {
                $texts[] = $text;
            }
        }

        return $texts;
    }

    /**
     * @return list<string>
     */
    public function inReact(string $code): array
    {
        // Comments show examples.
        $code = (string) preg_replace('#^\s*(/\*.*?\*/|//[^\n]*)#ms', '', $code);

        preg_match_all('/(?<![\w$.])(?:t|msg)\(\s*('.self::LITERAL.')\s*[,)]/s', $code, $matches);

        return array_map($this->unquote(...), $matches[1]);
    }

    private function unquote(string $literal): string
    {
        $text = substr($literal, 1, -1);

        // In a single-quoted PHP string "\n" is two characters; nobody translates those.
        return (string) preg_replace_callback('/\\\\(u\{?([0-9a-fA-F]+)\}?|.)/s', fn (array $match): string => match (true) {
            isset($match[2]) => mb_chr((int) hexdec($match[2])) ?: '',
            $match[1] === 'n' => "\n",
            default => $match[1],
        }, $text);
    }
}
