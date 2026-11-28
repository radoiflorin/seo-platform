import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { UsageMeter } from '@/components/usage-meter';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { type KeywordMetrics, type KeywordReport, type Market, type Usage } from '@/types/seo';
import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { FormEvent, useState } from 'react';

interface Props {
    markets: Market[];
    filters: { keyword: string; market: string };
    report: KeywordReport | null;
    fromCache: boolean;
    error: string | null;
    usage: Usage;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Keyword Explorer', href: '/keywords' }];

const INTENT_LABELS: Record<string, string> = {
    informational: 'Informațional',
    commercial: 'Comercial',
    transactional: 'Tranzacțional',
    navigational: 'Navigațional',
};

const number = new Intl.NumberFormat('ro-RO');

function formatVolume(v: number | null) {
    return v === null ? '—' : number.format(v);
}

function formatCpc(v: number | null) {
    return v === null ? '—' : `$${v.toFixed(2)}`;
}

function difficultyLabel(d: number | null) {
    if (d === null) return { text: '—', className: 'text-muted-foreground' };
    if (d < 30) return { text: `${d} ușor`, className: 'text-green-600 dark:text-green-400' };
    if (d < 60) return { text: `${d} mediu`, className: 'text-amber-600 dark:text-amber-400' };
    return { text: `${d} greu`, className: 'text-red-600 dark:text-red-400' };
}

function Trend({ values }: { values: number[] }) {
    if (values.length < 2) return null;
    const max = Math.max(...values, 1);
    const points = values.map((v, i) => `${(i / (values.length - 1)) * 100},${30 - (v / max) * 28}`).join(' ');

    return (
        <svg viewBox="0 0 100 30" className="text-primary h-8 w-24" preserveAspectRatio="none" aria-label="Evoluția volumului în ultimele 12 luni">
            <polyline points={points} fill="none" stroke="currentColor" strokeWidth="2" vectorEffect="non-scaling-stroke" />
        </svg>
    );
}

function Overview({ kw }: { kw: KeywordMetrics }) {
    const difficulty = difficultyLabel(kw.difficulty);
    const stats = [
        { label: 'Volum lunar', value: formatVolume(kw.search_volume) },
        { label: 'Dificultate', value: difficulty.text, className: difficulty.className },
        { label: 'CPC', value: formatCpc(kw.cpc) },
        { label: 'Intenție', value: kw.intent ? (INTENT_LABELS[kw.intent] ?? kw.intent) : '—' },
    ];

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-xl">{kw.keyword}</CardTitle>
                <CardDescription>Ultimele 12 luni</CardDescription>
            </CardHeader>
            <CardContent className="flex flex-wrap items-end gap-8">
                {stats.map((s) => (
                    <div key={s.label}>
                        <div className="text-muted-foreground text-sm">{s.label}</div>
                        <div className={`text-2xl font-semibold tabular-nums ${s.className ?? ''}`}>{s.value}</div>
                    </div>
                ))}
                <Trend values={kw.monthly_searches} />
            </CardContent>
        </Card>
    );
}

export default function KeywordExplorer({ markets, filters, report, fromCache, error, usage }: Props) {
    const [keyword, setKeyword] = useState(filters.keyword);
    const [market, setMarket] = useState(filters.market);
    const [loading, setLoading] = useState(false);

    function submit(e: FormEvent) {
        e.preventDefault();
        if (!keyword.trim()) return;
        router.get(
            route('keywords'),
            { keyword, market },
            { preserveState: true, onStart: () => setLoading(true), onFinish: () => setLoading(false) },
        );
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Keyword Explorer" />
            <div className="flex flex-col gap-4 p-4">
                <form onSubmit={submit} className="flex flex-col gap-2 sm:flex-row">
                    <Input
                        value={keyword}
                        onChange={(e) => setKeyword(e.target.value)}
                        placeholder="Scrie un cuvânt cheie, de exemplu: vopsea lavabilă"
                        maxLength={120}
                        aria-label="Cuvânt cheie"
                        className="sm:flex-1"
                    />
                    <select
                        value={market}
                        onChange={(e) => setMarket(e.target.value)}
                        aria-label="Piața"
                        className="border-input bg-background h-9 rounded-md border px-3 text-sm"
                    >
                        {markets.map((m) => (
                            <option key={m.key} value={m.key}>
                                {m.label}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" disabled={loading}>
                        <Search className="size-4" />
                        {loading ? 'Caut…' : 'Caută'}
                    </Button>
                </form>

                <div className="max-w-sm">
                    <UsageMeter label="Căutări folosite luna aceasta" usage={usage} />
                </div>

                {error && (
                    <Alert variant="destructive">
                        <AlertDescription>{error}</AlertDescription>
                    </Alert>
                )}

                {report && (
                    <>
                        {fromCache && (
                            <p className="text-muted-foreground text-sm">
                                <Badge variant="secondary">din cache</Badge> Rezultat salvat recent; nu a consumat din limita ta.
                            </p>
                        )}
                        {report.overview && <Overview kw={report.overview} />}

                        <Card>
                            <CardHeader>
                                <CardTitle>Cuvinte înrudite ({report.suggestions.length})</CardTitle>
                            </CardHeader>
                            <CardContent className="overflow-x-auto">
                                {report.suggestions.length === 0 ? (
                                    <p className="text-muted-foreground text-sm">Nu am găsit sugestii pentru acest cuvânt în piața aleasă.</p>
                                ) : (
                                    <table className="w-full text-sm">
                                        <thead className="text-muted-foreground border-b text-left">
                                            <tr>
                                                <th className="py-2 pr-4 font-medium">Cuvânt cheie</th>
                                                <th className="py-2 pr-4 text-right font-medium">Volum</th>
                                                <th className="py-2 pr-4 text-right font-medium">Dificultate</th>
                                                <th className="py-2 pr-4 text-right font-medium">CPC</th>
                                                <th className="py-2 font-medium">Intenție</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {report.suggestions.map((s) => {
                                                const d = difficultyLabel(s.difficulty);
                                                return (
                                                    <tr key={s.keyword} className="border-b last:border-0">
                                                        <td className="py-2 pr-4">{s.keyword}</td>
                                                        <td className="py-2 pr-4 text-right tabular-nums">{formatVolume(s.search_volume)}</td>
                                                        <td className={`py-2 pr-4 text-right tabular-nums ${d.className}`}>{d.text}</td>
                                                        <td className="py-2 pr-4 text-right tabular-nums">{formatCpc(s.cpc)}</td>
                                                        <td className="py-2">{s.intent ? (INTENT_LABELS[s.intent] ?? s.intent) : '—'}</td>
                                                    </tr>
                                                );
                                            })}
                                        </tbody>
                                    </table>
                                )}
                            </CardContent>
                        </Card>
                    </>
                )}

                {!report && !error && (
                    <p className="text-muted-foreground text-sm">
                        Afli volumul de căutare, dificultatea, costul pe click și cuvinte înrudite. Rezultatele se păstrează 30 de zile, iar o căutare
                        repetată nu consumă din limita ta.
                    </p>
                )}
            </div>
        </AppLayout>
    );
}
