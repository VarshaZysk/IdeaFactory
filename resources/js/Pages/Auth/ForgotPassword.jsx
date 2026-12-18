import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AuthCard from '../../Components/AuthCard';
import TextField from '../../Components/TextField';

export default function ForgotPassword() {
    const { flash } = usePage().props;
    const form = useForm({ email: '' });

    const submit = (event) => {
        event.preventDefault();

        form.post('/forgot-password');
    };

    return (
        <>
            <Head title="Forgot password · iDea" />

            <AuthCard title="Forgot your password?" description="Type your email and we'll send you a link to choose a new one."
                heading="Lost the key? We'll light the way back in.">
                {flash.status && (
                    <div className="mb-6 rounded-xl border border-primary/30 bg-primary/10 px-4 py-3 text-sm text-glow" data-test="reset-status">
                        {flash.status}
                    </div>
                )}

                <form onSubmit={submit} className="space-y-5">
                    <TextField label="Email" name="email" type="email" placeholder="you@example.com" autoFocus
                        value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />

                    <button type="submit" className="btn w-full" disabled={form.processing}>Email me a reset link</button>

                    <p className="text-center text-sm text-muted-foreground">
                        Remembered it?{' '}
                        <Link href="/login" className="font-medium text-primary hover:underline">Back to sign in</Link>
                    </p>
                </form>
            </AuthCard>
        </>
    );
}
