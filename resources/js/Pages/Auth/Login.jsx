import { Head, Link, useForm } from '@inertiajs/react';
import AuthCard from '../../Components/AuthCard';
import TextField from '../../Components/TextField';

export default function Login() {
    const form = useForm({ email: '', password: '' });

    const submit = (event) => {
        event.preventDefault();

        form.post('/login', { onFinish: () => form.reset('password') });
    };

    return (
        <>
            <Head title="Login · iDea" />

            <AuthCard title="Welcome back" description="Your ideas have been waiting for you."
                heading="The light's still on. Pick up where you left off.">
                <form onSubmit={submit} className="space-y-5">
                    <TextField label="Email" name="email" type="email" placeholder="you@example.com"
                        value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />
                    <TextField label="Password" name="password" type="password"
                        value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} error={form.errors.password} />

                    <div className="-mt-2 text-right">
                        <Link href="/forgot-password" className="text-sm text-primary hover:underline">Forgot password?</Link>
                    </div>

                    <button type="submit" className="btn w-full" disabled={form.processing}>Sign In</button>

                    <p className="text-center text-sm text-muted-foreground">
                        New here?{' '}
                        <Link href="/register" className="font-medium text-primary hover:underline">Create an account</Link>
                    </p>
                </form>
            </AuthCard>
        </>
    );
}
