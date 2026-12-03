<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

const backgroundImage = '/images/fondo2.png';

const form = useForm({
    nombre: '',
    correo: '',
    telefono: '',
    direccion: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/registro', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Registrarse — Enchanté Bakery" />

    <v-app>
        <v-main
            class="register-main d-flex align-center"
            :style="{ backgroundImage: `url('${backgroundImage}')` }"
        >
            <div class="register-overlay" />

            <v-container class="position-relative">
                <v-row justify="center">
                    <v-col cols="12" sm="9" md="6" lg="5">
                        <v-card
                            class="register-card"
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
                                Crea tu cuenta para pedir tus postres favoritos
                            </v-card-subtitle>

                            <v-card-text class="pa-6">
                                <form @submit.prevent="submit">
                                    <v-text-field
                                        v-model="form.nombre"
                                        label="Nombre completo"
                                        type="text"
                                        autocomplete="name"
                                        placeholder="Sofía Martínez"
                                        :error-messages="form.errors.nombre"
                                        required
                                        autofocus
                                        variant="outlined"
                                        bg-color="white"
                                        class="mb-3"
                                    />

                                    <v-text-field
                                        v-model="form.correo"
                                        label="Correo electrónico"
                                        type="email"
                                        autocomplete="email"
                                        placeholder="sofia.cliente@correo.com"
                                        :error-messages="form.errors.correo"
                                        required
                                        variant="outlined"
                                        bg-color="white"
                                        class="mb-3"
                                    />

                                    <v-text-field
                                        v-model="form.telefono"
                                        label="Teléfono (opcional)"
                                        type="tel"
                                        autocomplete="tel"
                                        placeholder="9999-9999"
                                        :error-messages="form.errors.telefono"
                                        variant="outlined"
                                        bg-color="white"
                                        class="mb-3"
                                    />

                                    <v-text-field
                                        v-model="form.direccion"
                                        label="Dirección (opcional)"
                                        type="text"
                                        autocomplete="street-address"
                                        placeholder="Barrio / Colonia, referencia"
                                        :error-messages="form.errors.direccion"
                                        variant="outlined"
                                        bg-color="white"
                                        class="mb-3"
                                    />

                                    <v-text-field
                                        v-model="form.password"
                                        label="Contraseña"
                                        type="password"
                                        autocomplete="new-password"
                                        :error-messages="form.errors.password"
                                        required
                                        variant="outlined"
                                        bg-color="white"
                                        class="mb-3"
                                    />

                                    <v-text-field
                                        v-model="form.password_confirmation"
                                        label="Confirmar contraseña"
                                        type="password"
                                        autocomplete="new-password"
                                        :error-messages="form.errors.password_confirmation"
                                        required
                                        variant="outlined"
                                        bg-color="white"
                                    />

                                    <v-btn
                                        type="submit"
                                        color="primary"
                                        block
                                        size="large"
                                        :loading="form.processing"
                                        class="mt-5"
                                    >
                                        Crear cuenta
                                    </v-btn>
                                </form>

                                <div class="mt-6 text-center">
                                    ¿Ya tienes cuenta?
                                    <Link
                                        href="/login"
                                        class="text-primary font-weight-bold"
                                    >
                                        Inicia sesión aquí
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
.register-main {
    position: relative;
    min-height: 100vh;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
}

.register-overlay {
    position: absolute;
    inset: 0;
    background: rgba(40, 39, 39, 0.575);
    backdrop-filter: blur(2px);
    pointer-events: none;
}

.register-card {
    background-color: rgba(255, 255, 255, 0.88) !important;
    backdrop-filter: blur(10px);
}
</style>