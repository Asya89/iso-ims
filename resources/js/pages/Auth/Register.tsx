import { FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import GuestLayout from '@/layouts/GuestLayout';

export default function Register() {
    const form = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        organization_name: '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/register');
    }

    return (
        <GuestLayout title="Register">
            <Head title="Register" />

            <form onSubmit={submit} className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h1 className="text-2xl font-semibold">Register</h1>
                <p className="text-sm text-slate-600">
                    Create your account and an organization where you are the owner.
                </p>

                <label className="block text-sm">
                    <span className="text-slate-700">Name</span>
                    <input
                        value={form.data.name}
                        onChange={(event) => form.setData('name', event.target.value)}
                        className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                        autoComplete="name"
                        required
                    />
                    {form.errors.name ? <span className="mt-1 block text-red-700">{form.errors.name}</span> : null}
                </label>

                <label className="block text-sm">
                    <span className="text-slate-700">Email</span>
                    <input
                        type="email"
                        value={form.data.email}
                        onChange={(event) => form.setData('email', event.target.value)}
                        className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                        autoComplete="email"
                        required
                    />
                    {form.errors.email ? <span className="mt-1 block text-red-700">{form.errors.email}</span> : null}
                </label>

                <label className="block text-sm">
                    <span className="text-slate-700">Organization</span>
                    <input
                        value={form.data.organization_name}
                        onChange={(event) => form.setData('organization_name', event.target.value)}
                        className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                        required
                    />
                    {form.errors.organization_name ? (
                        <span className="mt-1 block text-red-700">{form.errors.organization_name}</span>
                    ) : null}
                </label>

                <label className="block text-sm">
                    <span className="text-slate-700">Password</span>
                    <input
                        type="password"
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                        autoComplete="new-password"
                        required
                    />
                    {form.errors.password ? <span className="mt-1 block text-red-700">{form.errors.password}</span> : null}
                </label>

                <label className="block text-sm">
                    <span className="text-slate-700">Confirm password</span>
                    <input
                        type="password"
                        value={form.data.password_confirmation}
                        onChange={(event) => form.setData('password_confirmation', event.target.value)}
                        className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                        autoComplete="new-password"
                        required
                    />
                </label>

                <button
                    type="submit"
                    disabled={form.processing}
                    className="w-full rounded-md bg-teal-800 px-4 py-2 text-sm text-white disabled:opacity-60"
                >
                    Create account
                </button>

                <p className="text-sm text-slate-600">
                    Already registered? <Link href="/login" className="text-teal-800">Log in</Link>
                </p>
            </form>
        </GuestLayout>
    );
}
