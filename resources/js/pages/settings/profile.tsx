import { Form, Head, useForm, usePage } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';
import { send } from '@/routes/verification';

type PageProps = {
    auth: Auth;
};

export default function Profile({
    mustVerifyEmail,
    status,
    signatureImageUrl,
    canUploadSignature,
}: {
    mustVerifyEmail: boolean;
    status?: string;
    signatureImageUrl?: string | null;
    canUploadSignature?: boolean;
}) {
    const { auth } = usePage<PageProps>().props;
    const signatureForm = useForm<{ signature_image: File | null }>({ signature_image: null });

    return (
        <>
            <Head title="Profile settings" />

            <h1 className="sr-only">Profile settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Profile"
                    description="Update your name and email address"
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>

                                <Input
                                    id="name"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder="Full name"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">Email address</Label>

                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.email}
                                    name="email"
                                    required
                                    autoComplete="username"
                                    placeholder="Email address"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.email}
                                />
                            </div>

                            {mustVerifyEmail &&
                                auth.user.email_verified_at === null && (
                                    <div>
                                        <p className="-mt-4 text-sm text-muted-foreground">
                                            Your email address is unverified.{' '}
                                            <Link
                                                href={send()}
                                                as="button"
                                                className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                                            >
                                                Click here to re-send the
                                                verification email.
                                            </Link>
                                        </p>

                                        {status ===
                                            'verification-link-sent' && (
                                            <div className="mt-2 text-sm font-medium text-green-600">
                                                A new verification link has been
                                                sent to your email address.
                                            </div>
                                        )}
                                    </div>
                                )}

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >
                                    Save
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            {canUploadSignature ? (
                <div className="space-y-4 rounded-xl border border-border/70 p-4">
                    <Heading
                        variant="small"
                        title="Firma para constancias"
                        description="Carga tu firma (PNG/JPG/WEBP). Se eliminará el fondo blanco para usarla en constancias oficiales."
                    />
                    {signatureImageUrl ? (
                        <img src={signatureImageUrl} alt="Firma actual" className="h-20 rounded-md border bg-white p-2" />
                    ) : (
                        <p className="text-sm text-muted-foreground">No has cargado una firma.</p>
                    )}
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            signatureForm.post('/configuracion/perfil/firma', { forceFormData: true, preserveScroll: true });
                        }}
                        className="flex flex-wrap items-end gap-3"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="signature_image">Imagen de firma</Label>
                            <Input
                                id="signature_image"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                onChange={(e) => signatureForm.setData('signature_image', e.target.files?.[0] ?? null)}
                            />
                            <InputError message={signatureForm.errors.signature_image} />
                        </div>
                        <Button disabled={signatureForm.processing || !signatureForm.data.signature_image}>
                            Guardar firma
                        </Button>
                    </form>
                </div>
            ) : null}

            <DeleteUser />
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
