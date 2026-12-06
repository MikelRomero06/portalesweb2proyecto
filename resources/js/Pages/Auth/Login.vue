<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';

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

function goBack() {
    router.visit('/');
}
</script>

<template>
    <Head title="Iniciar Sesión — Enchanté Bakery" />

    <v-app>
        <v-main
            class="login-main d-flex align-center py-6 py-sm-10"
            :style="{ backgroundImage: `url('${backgroundImage}')` }"
        >
            <div class="login-overlay" />

            <v-container class="position-relative">
                <v-row justify="center">
                    <v-col cols="12" sm="10" md="7" lg="5" xl="4">
                        <v-card
                            class="login-card"
                            rounded="xl"
                            elevation="10"
                            border="sm"
                        >
                            <div class="px-4 px-sm-6 pt-4 d-flex justify-start">
                                <v-btn
                                    variant="text"
                                    color="primary"
                                    size="small"
                                    prepend-icon="mdi-arrow-left"
                                    @click="goBack"
                                >
                                    <strong>Regresar</strong>
                                </v-btn>
                            </div>

                            <v-card-title class="pt-1 pb-1 px-4 px-sm-6 text-center">
                                <Link
                                    href="/"
                                    class="text-decoration-none text-primary text-h5 text-sm-h4 font-weight-bold"
                                >
                                    Enchanté Bakery
                                </Link>
                            </v-card-title>

                            <v-card-subtitle class="text-center text-wrap px-5">
                                Inicia sesión para gestionar tus pedidos y carrito
                            </v-card-subtitle>

                            <v-card-text class="pa-4 pa-sm-6">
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
                                        density="comfortable"
                                        bg-color="white"
                                        class="mb-2"
                                    />

                                    <v-text-field
                                        v-model="form.password"
                                        label="Contraseña"
                                        type="password"
                                        autocomplete="current-password"
                                        :error-messages="form.errors.password"
                                        required
                                        variant="outlined"
                                        density="comfortable"
                                        bg-color="white"
                                    />

                                    <v-checkbox
                                        v-model="form.remember"
                                        label="Recordar sesión"
                                        color="primary"
                                        density="comfortable"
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

                                <div class="mt-6 text-center text-body-2 text-sm-body-1">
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