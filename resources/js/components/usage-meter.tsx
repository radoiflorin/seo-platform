import { type Usage } from '@/types/seo';

export function UsageMeter({ label, usage }: { label: string; usage: Usage }) {
    const percent = usage.limit ? Math.min(100, Math.round((usage.used / usage.limit) * 100)) : 0;
    const limitText = usage.limit === null ? 'nelimitat' : usage.limit;

    return (
        <div className="space-y-1.5">
            <div className="flex justify-between text-sm">
                <span>{label}</span>
                <span className="text-muted-foreground tabular-nums">
                    {usage.used} / {limitText}
                </span>
            </div>
            {usage.limit !== null && (
                <div
                    className="bg-muted h-2 overflow-hidden rounded-full"
                    role="progressbar"
                    aria-valuenow={percent}
                    aria-valuemin={0}
                    aria-valuemax={100}
                >
                    <div className={`h-full rounded-full ${percent >= 90 ? 'bg-red-500' : 'bg-primary'}`} style={{ width: `${percent}%` }} />
                </div>
            )}
        </div>
    );
}
