import { Head, Link } from '@inertiajs/react';
import Logo from '../Components/Logo';

const messages = {
    403: ['Not your light switch', "You don't have access to this page."],
    404: ['The room is dark', "We couldn't find what you were looking for."],
    419: ['This page expired', 'Please go back and try again.'],
    500: ['The bulb blew', 'Something went wrong on our side. Please try again in a moment.'],
    503: ['Back in a moment', "We're doing some maintenance. Please try again soon."],
};

export default function Error({ status }) {
    const [title, description] = messages[status] ?? messages[500];

    return (
        <>
            <Head title={`${title} · iDea`} />

            <div className="mx-auto max-w-lg py-20 text-center" data-test="error-page">
                <Logo size="lg" className="mx-auto opacity-60" />

                <p className="mt-8 text-sm font-medium uppercase tracking-widest text-primary">{status}</p>
                <h1 className="mt-2 font-display text-4xl font-semibold">{title}</h1>
                <p className="mt-3 text-muted-foreground">{description}</p>

                <Link href="/ideas" className="btn mt-8 inline-flex">Back to my ideas</Link>
            </div>
        </>
    );
}
