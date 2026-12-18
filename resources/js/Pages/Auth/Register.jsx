import { Head, Link, useForm } from '@inertiajs/react';
import AuthCard from '../../Components/AuthCard';
import TextField from '../../Components/TextField';

export default function Register() {
    const form = useForm({ name: '', email: '', password: '' });

    const submit = (event) => {
        event.preventDefault();

        form.post('/register', { onFinish: () => form.reset('password') });
    };

    return (
        <>
            <Head title="Register · iDea" />

            <AuthCard title="Create your account" description="Start turning sparks into finished ideas."
                heading="Every bright idea starts with a flick of the switch.">
                <form onSubmit={submit} className="space-y-5">
                    <TextField label="Name" name="name" placeholder="Varsha"
                        value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} error={form.errors.name} />
                    <TextField label="Email" name="email" type="email" placeholder="you@example.com"
                        value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />
                    <TextField label="Password" name="password" type="password" placeholder="At least 8 characters"
                        value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} error={form.errors.password} />

                    <button type="submit" className="btn w-full" disabled={form.processing}>Create Account</button>

                    <p className="text-center text-sm text-muted-foreground">
                        Already have an account?{' '}
                        <Link href="/login" className="font-medium text-primary hover:underline">Log in</Link>
                    </p>
                </form>
            </AuthCard>
        </>
    );
}
