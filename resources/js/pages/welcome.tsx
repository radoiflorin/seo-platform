import { Button } from '@/components/ui/button';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';

const plans = [
    { name: 'Gratuit', price: '0 €', items: ['1 site', '10 căutări / lună', 'Audit 100 de pagini'] },
    { name: 'Start', price: '9,99 €', items: ['1 site', '100 de cuvinte urmărite', '50 de căutări / lună'] },
    { name: 'Pro', price: '19,99 €', items: ['3 site-uri', '300 de cuvinte urmărite', '150 de căutări / lună'] },
    { name: 'Agenție', price: '39,99 €', items: ['10 site-uri', '1.000 de cuvinte urmărite', '300 de căutări / lună'] },
];

export default function Welcome() {
    const { auth, name } = usePage<SharedData>().props;

    return (
        <>
            <Head title="Analiză SEO accesibilă" />
            <div className="bg-background text-foreground min-h-screen">
                <header className="mx-auto flex max-w-5xl items-center justify-between p-4">
                    <span className="font-semibold">{name}</span>
                    <nav className="flex gap-2">
                        {auth.user ? (
                            <Button asChild>
                                <Link href={route('dashboard')}>Dashboard</Link>
                            </Button>
                        ) : (
                            <>
                                <Button variant="ghost" asChild>
                                    <Link href={route('login')}>Autentificare</Link>
                                </Button>
                                <Button asChild>
                                    <Link href={route('register')}>Cont gratuit</Link>
                                </Button>
                            </>
                        )}
                    </nav>
                </header>

                <main className="mx-auto max-w-5xl px-4 py-16">
                    <h1 className="max-w-2xl text-4xl font-semibold tracking-tight">
                        Cercetare de cuvinte cheie și analiză SEO, la o fracțiune din preț.
                    </h1>
                    <p className="text-muted-foreground mt-4 max-w-2xl text-lg">
                        Volume de căutare, dificultate și cuvinte înrudite pentru Google România și piețele vecine. Îți spunem și ce ai de făcut, nu
                        doar cifrele.
                    </p>
                    <div className="mt-8">
                        <Button size="lg" asChild>
                            <Link href={auth.user ? route('keywords') : route('register')}>Încearcă gratuit</Link>
                        </Button>
                    </div>

                    <section className="mt-20 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {plans.map((p) => (
                            <div key={p.name} className="rounded-xl border p-5">
                                <div className="font-medium">{p.name}</div>
                                <div className="mt-1 text-2xl font-semibold">
                                    {p.price}
                                    <span className="text-muted-foreground text-sm font-normal"> / lună</span>
                                </div>
                                <ul className="text-muted-foreground mt-4 space-y-1 text-sm">
                                    {p.items.map((i) => (
                                        <li key={i}>{i}</li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </section>
                    <p className="text-muted-foreground mt-4 text-xs">Prețuri fără TVA.</p>
                </main>
            </div>
        </>
    );
}
