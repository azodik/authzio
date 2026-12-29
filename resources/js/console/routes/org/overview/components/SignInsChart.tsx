import { ChartColumn } from 'lucide-react';
import { useId, useMemo, useState } from 'react';
import { useI18n } from '@/hooks/useI18n';
import type { OverviewDailySignIns } from '@/types';

const WIDTH = 720;
const HEIGHT = 240;
const PAD_X = 8;
const PAD_TOP = 16;
const PAD_BOTTOM = 28;
const PLOT_HEIGHT = HEIGHT - PAD_TOP - PAD_BOTTOM;
const GRID_LINES = 4;

type SignInsChartProps = {
    data: OverviewDailySignIns[];
};

function formatDay(date: string): string {
    return new Date(`${date}T00:00:00`).toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
    });
}

export function SignInsChart({ data }: SignInsChartProps) {
    const { t } = useI18n();
    const gradientId = useId();
    const [hoverIndex, setHoverIndex] = useState<number | null>(null);

    const max = Math.max(...data.map((point) => point.count), 1);
    const total = data.reduce((sum, point) => sum + point.count, 0);

    const points = useMemo(
        () =>
            data.map((point, index) => ({
                x: PAD_X + (index / Math.max(data.length - 1, 1)) * (WIDTH - PAD_X * 2),
                y: PAD_TOP + PLOT_HEIGHT - (point.count / max) * PLOT_HEIGHT,
                ...point,
            })),
        [data, max],
    );

    const linePath = useMemo(
        () =>
            points
                .map((point, index) => `${index === 0 ? 'M' : 'L'}${point.x},${point.y}`)
                .join(' '),
        [points],
    );

    const areaPath = useMemo(() => {
        if (points.length === 0) {
            return '';
        }
        const baseline = HEIGHT - PAD_BOTTOM;
        return `${linePath} L${points[points.length - 1].x},${baseline} L${points[0].x},${baseline} Z`;
    }, [linePath, points]);

    const tickIndexes = useMemo(() => {
        const count = Math.min(6, data.length);
        return Array.from({ length: count }, (_, i) =>
            Math.round((i / Math.max(count - 1, 1)) * (data.length - 1)),
        );
    }, [data.length]);

    if (total === 0) {
        return (
            <div className="relative flex h-44 flex-col items-center justify-center overflow-hidden rounded-xl border border-dashed border-mist bg-gradient-to-b from-paper-elevated to-paper text-center">
                <span
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-x-12 top-0 h-px bg-gradient-to-r from-transparent via-ink/10 to-transparent"
                />
                <span className="mb-3 inline-flex size-10 items-center justify-center rounded-xl bg-teal/10 text-teal ring-1 ring-teal/15">
                    <ChartColumn className="size-5" strokeWidth={1.75} />
                </span>
                <p className="text-sm font-medium text-ink">
                    {t('console.page.overview.chart_empty_title')}
                </p>
                <p className="mt-1 max-w-xs text-xs text-ink-soft/70">
                    {t('console.page.overview.chart_empty_description')}
                </p>
            </div>
        );
    }

    const hover = hoverIndex !== null ? points[hoverIndex] : null;

    const handleMove = (event: React.MouseEvent<SVGRectElement>) => {
        const rect = event.currentTarget.ownerSVGElement?.getBoundingClientRect();
        if (!rect || rect.width === 0) {
            return;
        }
        const x = ((event.clientX - rect.left) / rect.width) * WIDTH;
        const ratio = (x - PAD_X) / (WIDTH - PAD_X * 2);
        const index = Math.round(ratio * (points.length - 1));
        setHoverIndex(Math.min(Math.max(index, 0), points.length - 1));
    };

    return (
        <div className="relative">
            <svg
                viewBox={`0 0 ${WIDTH} ${HEIGHT}`}
                className="h-auto w-full"
                role="img"
                aria-label={t('console.page.overview.chart_aria', { count: total })}
            >
                <defs>
                    <linearGradient id={gradientId} x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stopColor="currentColor" stopOpacity="0.22" />
                        <stop offset="100%" stopColor="currentColor" stopOpacity="0.02" />
                    </linearGradient>
                </defs>

                <g className="text-mist" stroke="currentColor" strokeWidth="1">
                    {Array.from({ length: GRID_LINES }, (_, i) => {
                        const y = PAD_TOP + (i / (GRID_LINES - 1)) * PLOT_HEIGHT;
                        return (
                            <line
                                key={y}
                                x1={PAD_X}
                                x2={WIDTH - PAD_X}
                                y1={y}
                                y2={y}
                                strokeDasharray={i === GRID_LINES - 1 ? undefined : '3 4'}
                            />
                        );
                    })}
                </g>

                <g className="text-teal">
                    <path d={areaPath} fill={`url(#${gradientId})`} className="text-teal" />
                    <path
                        d={linePath}
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinejoin="round"
                        strokeLinecap="round"
                        vectorEffect="non-scaling-stroke"
                    />
                </g>

                {hover ? (
                    <g className="pointer-events-none">
                        <line
                            x1={hover.x}
                            x2={hover.x}
                            y1={PAD_TOP}
                            y2={HEIGHT - PAD_BOTTOM}
                            className="text-mist"
                            stroke="currentColor"
                            strokeWidth="1"
                        />
                        <circle cx={hover.x} cy={hover.y} r="4" className="fill-teal" />
                    </g>
                ) : null}

                <g className="text-ink-soft/60" fill="currentColor" fontSize="11">
                    {tickIndexes.map((index) => {
                        const point = points[index];
                        if (!point) {
                            return null;
                        }
                        return (
                            <text
                                key={point.date}
                                x={point.x}
                                y={HEIGHT - 8}
                                textAnchor={
                                    index === 0
                                        ? 'start'
                                        : index === data.length - 1
                                          ? 'end'
                                          : 'middle'
                                }
                            >
                                {formatDay(point.date)}
                            </text>
                        );
                    })}
                </g>

                {/* biome-ignore lint/a11y/noStaticElementInteractions: transparent SVG hit-area for chart hover tracking */}
                <rect
                    x={0}
                    y={0}
                    width={WIDTH}
                    height={HEIGHT}
                    fill="transparent"
                    onMouseMove={handleMove}
                    onMouseLeave={() => setHoverIndex(null)}
                />
            </svg>

            {hover ? (
                <div
                    className="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-full rounded-lg border border-mist bg-paper-elevated px-2.5 py-1.5 text-xs shadow-pop"
                    style={{
                        left: `${(hover.x / WIDTH) * 100}%`,
                        top: `${(hover.y / HEIGHT) * 100}%`,
                    }}
                >
                    <p className="font-semibold text-ink">{hover.count}</p>
                    <p className="whitespace-nowrap text-ink-soft/60">{formatDay(hover.date)}</p>
                </div>
            ) : null}
        </div>
    );
}
