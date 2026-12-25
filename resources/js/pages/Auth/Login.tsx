import { FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import GuestLayout from '@/layouts/GuestLayout';

export default function Login() {
    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/login');
    }

    return (
        <GuestLayout title="Log in">
            <Head title="Log in" />

            <form onSubmit={submit} className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h1 className="text-2xl font-semibold">Log in</h1>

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
                    <span className="text-slate-700">Password</span>
                    <input
                        type="password"
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                        autoComplete="current-password"
                        required
                    />
                    {form.errors.password ? <span className="mt-1 block text-red-700">{form.errors.password}</span> : null}
                </label>

                <label className="flex items-center gap-2 text-sm text-slate-700">
                    <input
                        type="checkbox"
                        checked={form.data.remember}
                        onChange={(event) => form.setData('remember', event.target.checked)}
                    />
                    Remember me
                </label>

                <button
                    type="submit"
                    disabled={form.processing}
                    className="w-full rounded-md bg-teal-800 px-4 py-2 text-sm text-white disabled:opacity-60"
                >
                    Log in
                </button>

                <p className="text-sm text-slate-600">
                    No account? <Link href="/register" className="text-teal-800">Register</Link>
                </p>
            </form>
        </GuestLayout>
    );
}
