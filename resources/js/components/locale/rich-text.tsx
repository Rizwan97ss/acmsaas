import { Fragment } from 'react';
import type { ReactNode } from 'react';

/**
 * A translated sentence with a link or bold words in it, kept as one text so that
 * translators can move them:
 *
 * <RichText
 *     text={t('Read the <link>guide</link> first.')}
 *     tags={{ link: (words) => <Link href={help()}>{words}</Link> }}
 * />
 */
export default function RichText({
    text,
    tags,
}: {
    text: string;
    tags: Record<string, (words: string) => ReactNode>;
}) {
    // Text, tag name, words, text, tag name, words, … text
    const pieces = text.split(/<([a-z]+)>(.*?)<\/\1>/s);

    return pieces.map((piece, index) => {
        if (index % 3 === 1) {
            return null;
        }

        const tag = index % 3 === 2 ? tags[pieces[index - 1]] : undefined;

        return <Fragment key={index}>{tag ? tag(piece) : piece}</Fragment>;
    });
}
