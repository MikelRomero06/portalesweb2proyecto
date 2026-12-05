<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    user: { type: Object, required: true },
});

const form = useForm({
    nombre: props.user.nombre,
    correo: props.user.correo,
    telefono: props.user.telefono ?? '',
    direccion: props.user.direccion ?? '',
});

function updateProfile() {
    form.patch('/perfil', { preserveScroll: true });
}
</script>

<template>
    <Head title="Mi perfil — Enchanté Bakery" />

    <v-app>
        <v-app-bar color="surface" elevation="1">
            <v-app-bar-title>
                <Link
                    href="/"
                    class="d-inline-flex align-center ga-3 text-decoration-none text-primary font-weight-bold"
                >
                    <v-avatar size="36">
                        <v-img src="/images/logo.jpg" alt="logoEnchante" cover />
                    </v-avatar>
                    <span>Enchanté Bakery</span>
                </Link>
            </v-app-bar-title>

            <v-btn color="primary" variant="text" @click="router.visit('/')">
                <strong>Menú completo</strong>
            </v-btn>
            <v-btn color="primary" variant="text" @click="router.visit('/pedidos')">
                <strong>Mis pedidos</strong>
            </v-btn>
        </v-app-bar>

        <v-main class="bg-background">
            <v-container class="py-8">
                <v-row justify="center">
                    <v-col cols="12" md="8" lg="6">
                        <v-card color="surface" rounded="xl" class="pa-6 pa-md-8">
                            <h1 class="text-h5 font-weight-bold mb-1">Mi perfil</h1>
                            <p class="text-body-2 text-medium-emphasis mb-6">
                                Actualiza tus datos personales y de contacto
                            </p>

                            <v-form @submit.prevent="updateProfile">
                                <v-text-field
                                    v-model="form.nombre"
                                    label="Nombre completo"
                                    :error-messages="form.errors.nombre"
                                    variant="outlined"
                                    required
                                    class="mb-3"
                                />

                                <v-text-field
                                    v-model="form.correo"
                                    label="Correo electrónico"
                                    type="email"
                                    :error-messages="form.errors.correo"
                                    variant="outlined"
                                    required
                                    class="mb-3"
                                />

                                <v-text-field
                                    v-model="form.telefono"
                                    label="Teléfono"
                                    :error-messages="form.errors.telefono"
                                    variant="outlined"
                                    class="mb-3"
                                />

                                <v-text-field
                                    v-model="form.direccion"
                                    label="Dirección"
                                    :error-messages="form.errors.direccion"
                                    variant="outlined"
                                    class="mb-5"
                                />

                                <v-btn
                                    type="submit"
                                    color="primary"
                                    block
                                    size="large"
                                    :loading="form.processing"
                                >
                                    Guardar cambios
                                </v-btn>
                            </v-form>
                        </v-card>
                    </v-col>
                </v-row>
            </v-container>
        </v-main>
    </v-app>
</template>