<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    correo: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Iniciar Sesión — Enchanté Bakery" />

    <v-app>
        <v-main class="d-flex align-center bg-background">
            <v-container>
                <v-row justify="center">
                    <v-col cols="12" sm="9" md="6" lg="4">
                        <v-card color="surface" rounded="xl" elevation="8" border="sm">
                            <v-card-title class="pt-8 text-center">
                                <Link
                                    href="/"
                                    class="text-decoration-none text-primary text-h5 font-weight-bold"
                                >
                                    Enchanté Bakery
                                </Link>
                            </v-card-title>
                            <v-card-subtitle class="text-center">
                                Inicia sesión para gestionar tus pedidos y carrito
                            </v-card-subtitle>

                            <v-card-text class="pa-6">
                                <form @submit.prevent="submit">
                                    <v-text-field
                                        v-model="form.correo"
                                        label="Correo electrónico"
                                        type="email"
                                        autocomplete="email"
                                        placeholder="sofia.cliente@correo.com"
                                        :error-messages="form.errors.correo"
                                        required
                                        autofocus
                                        variant="outlined"
                                    />

                                    <v-text-field
                                        v-model="form.password"
                                        label="Contraseña"
                                        type="password"
                                        autocomplete="current-password"
                                        :error-messages="form.errors.password"
                                        required
                                        variant="outlined"
                                    />

                                    <v-checkbox
                                        v-model="form.remember"
                                        label="Recordar sesión"
                                        color="primary"
                                        hide-details
                                    />

                                    <v-btn
                                        type="submit"
                                        color="primary"
                                        block
                                        size="large"
                                        :loading="form.processing"
                                        class="mt-5"
                                    >
                                        Iniciar sesión
                                    </v-btn>
                                </form>

                                <div class="mt-6 text-center">
                                    ¿Aún no tienes cuenta?
                                    <Link
                                        href="/registro"
                                        class="text-primary font-weight-bold"
                                    >
                                        Regístrate aquí
                                    </Link>
                                </div>
                            </v-card-text>
                        </v-card>
                    </v-col>
                </v-row>
            </v-container>
        </v-main>
    </v-app>
</template>
