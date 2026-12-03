<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

// Cambia esta ruta por la de tu imagen (ej. '/images/fondo-bakery.jpg')
const backgroundImage = '/images/fondo1.png';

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
        <v-main
            class="login-main d-flex align-center"
            :style="{ backgroundImage: `url('${backgroundImage}')` }"
        >
            <div class="login-overlay" />

            <v-container class="position-relative">
                <v-row justify="center">
                    <v-col cols="12" sm="9" md="6" lg="4">
                        <v-card
                            class="login-card"
                            rounded="xl"
                            elevation="10"
                            border="sm"
                        >
                            <v-card-title class="pt-8 text-center">
                                <Link
                                    href="/"
                                    class="text-decoration-none text-primary text-h5 font-weight-bold"
                                >
                                    Enchanté Bakery
                                </Link>
                            </v-card-title>
                            <v-card-subtitle class="text-center text-wrap">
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
                                        bg-color="white"
                                    />

                                    <v-text-field
                                        v-model="form.password"
                                        label="Contraseña"
                                        type="password"
                                        autocomplete="current-password"
                                        :error-messages="form.errors.password"
                                        required
                                        variant="outlined"
                                        bg-color="white"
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

<style scoped>
.login-main {
    position: relative;
    min-height: 100vh;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
}

.login-overlay {
    position: absolute;
    inset: 0;
    background: rgba(40, 39, 39, 0.575);
    backdrop-filter: blur(2px);
    pointer-events: none;
}

.login-card {
    background-color: rgba(255, 255, 255, 0.88) !important;
    backdrop-filter: blur(10px);
}
</style>