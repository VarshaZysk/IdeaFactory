import { Head, useForm } from '@inertiajs/react';
import AuthCard from '../../Components/AuthCard';
import TextField from '../../Components/TextField';

export default function ResetPassword({ token, email }) {
    const form = useForm({ token, email: email ?? '', password: '', password_confirmation: '' });

    const submit = (event) => {
        event.preventDefault();

        form.post('/reset-password', { onFinish: () => form.reset('password', 'password_confirmation') });
    };

    return (
        <>
            <Head title="Choose a new password · iDea" />

            <AuthCard title="Choose a new password" description="At least 8 characters. You'll use it to sign in from now on."
                heading="A fresh start. Your ideas are right where you left them.">
                <form onSubmit={submit} className="space-y-5">
                    <TextField label="Email" name="email" type="email"
                        value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />
                    <TextField label="New password" name="password" type="password" autoFocus
                        value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} error={form.errors.password} />
                    <TextField label="Confirm new password" name="password_confirmation" type="password"
                        value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation', e.target.value)} error={form.errors.password_confirmation} />

                    <button type="submit" className="btn w-full" disabled={form.processing}>Save new password</button>
                </form>
            </AuthCard>
        </>
    );
}
