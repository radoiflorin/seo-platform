import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { UsageMeter } from '@/components/usage-meter';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { type Usage } from '@/types/seo';
import { Head, Link } from '@inertiajs/react';

interface Props {
    plan: { key: string; name: string; price_eur: number };
    usage: (Usage & { feature: string; label: string })[];
    recentSearches: { id: number; query: string; market: string | null; from_cache: boolean; created_at: string }[];
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

export default function Dashboard({ plan, usage, recentSearches }: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />
            <div className="grid gap-4 p-4 md:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            Planul tău <Badge>{plan.name}</Badge>
                        </CardTitle>
                        <CardDescription>
                            {plan.price_eur > 0 ? `${plan.price_eur.toString().replace('.', ',')} € / lună, fără TVA` : 'Gratuit'} · limitele se
                            resetează pe 1 ale lunii
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {usage.map((u) => (
                            <UsageMeter key={u.feature} label={u.label} usage={u} />
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Căutări recente</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {recentSearches.length === 0 ? (
                            <div className="space-y-3">
                                <p className="text-muted-foreground text-sm">Nu ai făcut încă nicio căutare.</p>
                                <Button asChild>
                                    <Link href={route('keywords')}>Deschide Keyword Explorer</Link>
                                </Button>
                            </div>
                        ) : (
                            <ul className="divide-y text-sm">
                                {recentSearches.map((s) => (
                                    <li key={s.id} className="flex items-center justify-between py-2">
                                        <Link href={route('keywords', { keyword: s.query, market: s.market })} className="hover:underline">
                                            {s.query}
                                        </Link>
                                        <span className="text-muted-foreground text-xs uppercase">{s.market}</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
