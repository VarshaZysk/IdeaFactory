import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Logo from '../Components/Logo';
import Nav from '../Components/Nav';

/** The success banner: shows the flashed message, then fades after 3 seconds. */
function SuccessBanner({ message }) {
    const [show, setShow] = useState(true);

    useEffect(() => {
        const timer = setTimeout(() => setShow(false), 3000);

        return () => clearTimeout(timer);
    }, []);

    if (! show) {
        return null;
    }

    return (
        <div className="mb-6 flex items-center gap-3 rounded-xl border border-primary/30 bg-primary/10 px-4 py-3 text-sm text-glow">
            <Logo size="sm" />
            {message}
        </div>
    );
}

export default function AppLayout({ children }) {
    const { flash = {} } = usePage().props;

    return (
        <>
            <Nav />

            <main className="mx-auto max-w-6xl px-6 py-10">
                {/* The key restarts the 3 second timer for every new message. */}
                {flash.success && <SuccessBanner key={flash.success} message={flash.success} />}

                {children}
            </main>
        </>
    );
}
