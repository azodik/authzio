import type { HTMLAttributes } from 'react';
import { cx } from '../lib/ui';

type SkeletonProps = HTMLAttributes<HTMLDivElement>;

export function Skeleton({ className, ...rest }: SkeletonProps) {
    return <div className={cx('animate-pulse rounded bg-fog', className)} {...rest} />;
}

type SkeletonRowsProps = {
    rows?: number;
    className?: string;
    rowClassName?: string;
};

export function SkeletonRows({ rows = 4, className, rowClassName }: SkeletonRowsProps) {
    return (
        <div className={cx('space-y-3', className)}>
            {Array.from({ length: rows }, (_, index) => (
                // Static placeholder rows never reorder; index keys are safe here.
                // biome-ignore lint/suspicious/noArrayIndexKey: static placeholder rows
                <Skeleton key={index} className={cx('h-12 w-full rounded-lg', rowClassName)} />
            ))}
        </div>
    );
}
