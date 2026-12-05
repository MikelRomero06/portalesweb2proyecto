<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    items: { type: Array, default: () => [] },
    subtotal: { type: Number, default: 0 },
    address: { type: String, default: '' },
});

const form = useForm({
    direccion_entrega: props.address ?? '',
    fecha_entrega: '',
});

const menuFecha = ref(false);

const today = new Date().toLocaleDateString('en-CA');

function formatDateYMD(value) {
    if (!value) return '';
    if (typeof value === 'string') return value.slice(0, 10);
    return new Date(value).toLocaleDateString('en-CA');
}

function onSelectDate(value) {
    form.fecha_entrega = formatDateYMD(value);
    menuFecha.value = false;
}

function submitOrder() {
    form.post('/checkout');
}
</script>

<template>
    <Head title="Checkout — Enchanté Bakery" />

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

            <v-btn color="primary" variant="text" @click="router.visit('/carrito')">
                <strong>Volver al carrito</strong>
            </v-btn>
        </v-app-bar>

        <v-main class="bg-background">
            <v-container class="py-8">
                <h1 class="text-h4 font-weight-bold mb-6">Finalizar pedido</h1>

                <v-row>
                    <v-col cols="12" md="7">
                        <v-card color="surface" rounded="xl" class="pa-6">
                            <h2 class="text-h6 font-weight-bold mb-4">Datos de entrega y pago</h2>

                            <v-form @submit.prevent="submitOrder">
                                <v-text-field
                                    v-model="form.direccion_entrega"
                                    label="Dirección de entrega"
                                    :error-messages="form.errors.direccion_entrega"
                                    variant="outlined"
                                    required
                                    class="mb-3"
                                />

                                <v-menu
                                    v-model="menuFecha"
                                    :close-on-content-click="false"
                                    location="bottom start"
                                >
                                    <template #activator="{ props: activatorProps }">
                                        <v-text-field
                                            v-bind="activatorProps"
                                            :model-value="form.fecha_entrega"
                                            label="Fecha de entrega"
                                            placeholder="Selecciona una fecha"
                                            prepend-inner-icon="mdi-calendar"
                                            :error-messages="form.errors.fecha_entrega"
                                            variant="outlined"
                                            readonly
                                            required
                                            class="mb-4"
                                        />
                                    </template>

                                    <v-date-picker
                                        :model-value="form.fecha_entrega || null"
                                        :min="today"
                                        color="primary"
                                        @update:model-value="onSelectDate"
                                    />
                                </v-menu>

                                <v-btn
                                    type="submit"
                                    color="primary"
                                    block
                                    size="large"
                                    :loading="form.processing"
                                >
                                    Confirmar pedido
                                </v-btn>
                            </v-form>
                        </v-card>
                    </v-col>

                    <v-col cols="12" md="5">
                        <v-card color="surface" rounded="xl" class="pa-6">
                            <h2 class="text-h6 font-weight-bold mb-4">Resumen</h2>

                            <div
                                v-for="item in items"
                                :key="item.id_item"
                                class="d-flex justify-space-between mb-3"
                            >
                                <span>{{ item.cantidad }}x {{ item.producto.nombre }}</span>
                                <span class="font-weight-medium">
                                    L {{ (item.producto.precio * item.cantidad).toFixed(2) }}
                                </span>
                            </div>

                            <v-divider class="my-4" />

                            <div class="d-flex justify-space-between text-h6 font-weight-bold">
                                <span>Total a pagar</span>
                                <span class="text-primary">L {{ subtotal.toFixed(2) }}</span>
                            </div>
                        </v-card>
                    </v-col>
                </v-row>
            </v-container>
        </v-main>
    </v-app>
</template>