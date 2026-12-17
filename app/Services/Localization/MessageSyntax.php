<?php

namespace App\Services\Localization;

use Closure;

/**
 * Reads ICU messages: which values they need, and which parts are text.
 */
class MessageSyntax
{
    private int $at = 0;

    /** @var array<string, true> */
    private array $arguments = [];

    /**
     * @param  Closure(string): string  $text
     */
    private function __construct(private string $message, private Closure $text) {}

    /**
     * The values a message needs, sorted: {name} as "{name}", Laravel's :name as ":name".
     *
     * @return list<string>
     */
    public static function arguments(string $message): array
    {
        $reader = new self($message, fn (string $text): string => $text);
        $reader->read();
        $names = array_map(fn (string $name): string => "{{$name}}", array_keys($reader->arguments));

        // A message uses one notation; with braces, Laravel's is plain text.
        if ($names === []) {
            preg_match_all('/(?<![\w:]):[A-Za-z]\w*/', $message, $matches);
            $names = array_map(strtolower(...), $matches[0]);
        }

        $names = array_values(array_unique($names));
        sort($names);

        return $names;
    }

    /**
     * Change the text of a message, leaving its syntax alone.
     *
     * @param  Closure(string): string  $change
     */
    public static function mapText(string $message, Closure $change): string
    {
        return (new self($message, $change))->read();
    }

    /**
     * Read up to the closing brace of this level, or the end.
     */
    private function read(): string
    {
        $result = '';
        $text = '';

        while ($this->at < strlen($this->message) && $this->message[$this->at] !== '}') {
            // An apostrophe before a brace quotes it.
            if (preg_match("/\G'[{}][^']*'?/", $this->message, $match, 0, $this->at) === 1) {
                $text .= $match[0];
                $this->at += strlen($match[0]);
            } elseif ($this->message[$this->at] === '{') {
                $result .= $this->change($text).$this->argument();
                $text = '';
            } else {
                $text .= $this->message[$this->at++];
            }
        }

        return $result.$this->change($text);
    }

    private function argument(): string
    {
        if (preg_match('/\G\{\s*(\w+)\s*(,\s*(plural|select|selectordinal)\s*,)?/', $this->message, $match, 0, $this->at) !== 1) {
            return $this->message[$this->at++];
        }

        $this->arguments[$match[1]] = true;
        $this->at += strlen($match[0]);
        $result = $match[0];
        $branches = isset($match[3]);

        while ($this->at < strlen($this->message)) {
            $character = $this->message[$this->at++];
            $result .= $character;

            if ($character === '}') {
                break;
            }

            if ($character === '{' && $branches) {
                $result .= $this->read();

                if ($this->at < strlen($this->message)) {
                    $result .= $this->message[$this->at++];
                }
            }
        }

        return $result;
    }

    private function change(string $text): string
    {
        return $text === '' ? '' : ($this->text)($text);
    }
}
