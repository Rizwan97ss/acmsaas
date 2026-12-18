import { useFormat } from '@/hooks/use-format';

/**
 * A stored phone number as people of the school's country write it. Always left to
 * right, so "+92" stays in front on an Arabic page.
 */
export default function Phone({ value }: { value: string | null | undefined }) {
    const format = useFormat();

    return (
        <bdi dir="ltr" className="tabular-nums">
            {format.phone(value)}
        </bdi>
    );
}
