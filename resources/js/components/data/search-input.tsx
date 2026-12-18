import { Search } from 'lucide-react';
import { useRef, useState } from 'react';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';

type SearchInputProps = {
    value: string;
    onChange: (value: string) => void;
    placeholder?: string;
    label?: string;
};

/**
 * A search box that waits while an input method (Chinese, Japanese, Korean) is still
 * composing a word: searching for half-typed "ni" before 你 is chosen helps no one.
 * The words searched for are sent when composition ends.
 */
export default function SearchInput({
    value,
    onChange,
    placeholder,
    label,
}: SearchInputProps) {
    const { t } = useTranslation();
    const composing = useRef(false);
    const [text, setText] = useState(value);
    const [shown, setShown] = useState(value);

    // Follow the parent when it changes the value itself (a "clear filters" button).
    if (value !== shown) {
        setShown(value);

        if (!composing.current) {
            setText(value);
        }
    }

    return (
        <div className="relative w-full sm:max-w-xs">
            <Search
                className="pointer-events-none absolute start-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden
            />
            <Input
                type="search"
                value={text}
                onChange={(event) => {
                    setText(event.target.value);

                    if (
                        !composing.current &&
                        !(event.nativeEvent as InputEvent).isComposing
                    ) {
                        setShown(event.target.value);
                        onChange(event.target.value);
                    }
                }}
                onCompositionStart={() => {
                    composing.current = true;
                }}
                onCompositionEnd={(event) => {
                    composing.current = false;
                    setShown(event.currentTarget.value);
                    onChange(event.currentTarget.value);
                }}
                placeholder={placeholder ?? t('Search…')}
                aria-label={label ?? t('Search')}
                className="ps-8"
            />
        </div>
    );
}
