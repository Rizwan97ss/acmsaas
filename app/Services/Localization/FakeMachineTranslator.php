<?php

namespace App\Services\Localization;

use App\Services\Localization\Contracts\MachineTranslator;

/**
 * For tests and CI: "translates" by writing the English letters with letters of the target
 * language's script, a third longer. Meaningless, but every page then shows that script,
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

    public function translate(array $texts, string $to): array
    {
        $letters = mb_str_split(self::LETTERS[app(Locales::class)->all()[$to]['script'] ?? 'Latn'] ?? self::LETTERS['Latn']);

        return array_map(function (string $text) use ($letters): string {
            // Leave placeholder tags and character entities alone, change the words.
            $changed = (string) preg_replace_callback('/<x>[^<]*<\/x>|&\w+;|[A-Za-z]+/', fn (array $match): string => ! ctype_alpha($match[0])
                ? $match[0]
                : implode('', array_map(fn (string $letter): string => $letters[ord(strtolower($letter)) % count($letters)], str_split($match[0]))), $text);

            // Translations run longer than English: a third more, as a separate word.
            $extra = intdiv(mb_strlen(strip_tags($text)), 3);

            return $extra > 0 ? $changed.' '.str_repeat($letters[0], $extra) : $changed;
        }, $texts);
    }
}
