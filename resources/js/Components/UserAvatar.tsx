import { useState } from 'react';

const SIZES = {
    xs: 'w-7 h-7 text-caption',
    sm: 'w-8 h-8 text-xs',
    md: 'w-10 h-10 text-sm',
} as const;

/**
 * A person's profile photo, or the first letter of their name when there is
 * none — or when the file fails to load, so a missing upload never shows as a
 * broken image.
 */
export default function UserAvatar({ name, src, size = 'sm', className = '' }: {
    name?: string | null;
    src?: string | null;
    size?: keyof typeof SIZES;
    className?: string;
}) {
    const [broken, setBroken] = useState(false);
    const box = `${SIZES[size]} rounded-full flex-shrink-0 ${className}`;

    if (src && !broken) {
        return <img src={src} alt={name ?? ''} onError={() => setBroken(true)}
            className={`${box} object-cover ring-1 ring-surface-200`} />;
    }

    return (
        <span className={`${box} bg-gradient-to-br from-brand-400 to-brand-600 text-white font-bold flex items-center justify-center`}>
            {(Array.from((name ?? '').trim())[0] ?? '?').toUpperCase()}
        </span>
    );
}
