<?php

namespace App\Services\Localization;

use App\Services\Localization\Contracts\MachineTranslator;

/**
 * For tests and CI: "translates" by writing the English letters with letters of the target
 * language's script: a third longer, or about half as many characters in Chinese, Japanese
 * and Korean, as real translations are. Meaningless, but every page then shows that script,
 * so missing fonts, broken shaping and layouts too narrow for it show up.
 */
class FakeMachineTranslator implements MachineTranslator
{
    /** Letters of each script (config/locales.php 'script'). */
    private const array LETTERS = [
        'Latn' => 'áçéîñöšûýàèìòù',
        'Grek' => 'αβγδεζηθικλμνξοπρστυφχψω',
        'Cyrl' => 'абвгдежзийклмнопрстуфхцчшщ',
        'Arab' => 'ابتثجحخدذرزسشصضطظعغفقكلمنهوي',
        'Hebr' => 'אבגדהוזחטיכלמנסעפצקרשת',
        'Deva' => 'कखगघचछजझटठडढणतथदधनपफबभमयरलवशसह',
        'Beng' => 'কখগঘচছজঝটঠডঢণতথদধনপফবভমযরলশসহ',
        'Guru' => 'ਕਖਗਘਚਛਜਝਟਠਡਢਣਤਥਦਧਨਪਫਬਭਮਯਰਲਵਸਹ',
        'Gujr' => 'કખગઘચછજઝટઠડઢણતથદધનપફબભમયરલવશસહ',
        'Taml' => 'கஙசஞடணதநபமயரலவழளறன',
        'Telu' => 'కఖగఘచఛజఝటఠడఢణతథదధనపఫబభమయరలవశసహ',
        'Knda' => 'ಕಖಗಘಚಛಜಝಟಠಡಢಣತಥದಧನಪಫಬಭಮಯರಲವಶಸಹ',
        'Mlym' => 'കഖഗഘചഛജഝടഠഡഢണതഥദധനപഫബഭമയരലവശസഹ',
        'Sinh' => 'කඛගඝචඡජඣටඨඩඪණතථදධනපඵබභමයරලවශසහ',
        'Thai' => 'กขคฆงจฉชซญฎฏฐฑฒณดตถทธนบปผฝพฟภมยรลวศษสหอฮ',
        'Ethi' => 'ሀለሐመሠረሰሸቀበተቸነኘአከኸወዐዘዠየደጀገጠጨጰጸፀፈፐ',
        'Hans' => '的一是不了人我在有他这中大来上国个到说们为子和你地出道也时年',
        'Hant' => '的一是不了人我在有他這中大來上國個到說們為子和你地出道也時年',
        'Jpan' => 'あいうえおかきくけこさしすせそたちつてとなにぬねのはひふへほ',
        'Kore' => '가나다라마바사아자차카타파하거너더러머버서어저처커터퍼허',
    ];

    /** Scripts that write a word in fewer, wider characters than English letters. */
    private const array DENSE = ['Hans', 'Hant', 'Jpan', 'Kore'];

    public function translate(array $texts, string $to): array
    {
        $script = app(Locales::class)->all()[$to]['script'] ?? 'Latn';
        $letters = mb_str_split(self::LETTERS[$script] ?? self::LETTERS['Latn']);
        $dense = in_array($script, self::DENSE, true);

        return array_map(function (string $text) use ($letters, $dense): string {
            // Leave placeholder tags and character entities alone, change the words.
            $changed = (string) preg_replace_callback('/<x>[^<]*<\/x>|&\w+;|[A-Za-z]+/', function (array $match) use ($letters, $dense): string {
                if (! ctype_alpha($match[0])) {
                    return $match[0];
                }

                // One character for about two letters in Chinese, Japanese and Korean.
                $word = $dense ? implode('', array_filter(str_split($match[0]), fn (int $at): bool => $at % 2 === 0, ARRAY_FILTER_USE_KEY)) : $match[0];

                return implode('', array_map(fn (string $letter): string => $letters[ord(strtolower($letter)) % count($letters)], str_split($word)));
            }, $text);

            // Other translations run longer than English: a third more, as a separate word.
            $extra = $dense ? 0 : intdiv(mb_strlen(strip_tags($text)), 3);

            return $extra > 0 ? $changed.' '.str_repeat($letters[0], $extra) : $changed;
        }, $texts);
    }
}
