import { Head, useForm } from '@inertiajs/react';
import AuthCard from '../../Components/AuthCard';
import TextField from '../../Components/TextField';

export default function Edit({ profile }) {
    const form = useForm({ name: profile.name, email: profile.email, password: '', password_confirmation: '' });

    const submit = (event) => {
        event.preventDefault();

        form.patch('/profile', { onSuccess: () => form.reset('password', 'password_confirmation') });
    };

    return (
        <>
            <Head title="Edit Profile · iDea" />

            <AuthCard title="Edit your account" description="Update your name, email, or password."
                heading="Keep your workshop tidy. Your ideas will thank you.">
                <form onSubmit={submit} className="space-y-5">
                    <TextField label="Name" name="name"
                        value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} error={form.errors.name} />
                    <TextField label="Email" name="email" type="email"
                        value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />

                    <div className="border-t border-border pt-5">
                        <p className="mb-4 text-sm text-muted-foreground">
                            Leave the password fields blank to keep your current password.
                        </p>

                        <div className="space-y-5">
                            <TextField label="New Password" name="password" type="password" autoComplete="new-password"
                                value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} error={form.errors.password} />
                            <TextField label="Confirm New Password" name="password_confirmation" type="password" autoComplete="new-password"
                                value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation', e.target.value)} error={form.errors.password_confirmation} />
                        </div>
                    </div>

                    <button type="submit" className="btn w-full" disabled={form.processing}>Update Account</button>
                </form>
            </AuthCard>
        </>
    );
}
