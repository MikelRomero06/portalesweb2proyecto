<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    items: { type: Array, default: () => [] },
    subtotal: { type: Number, default: 0 },
    address: { type: String, default: '' },
});

const tipoEntrega = ref('domicilio');
const metodoPago = ref('transferencia');
const envioDomicilio = 40;

const form = useForm({
    tipo_entrega: 'domicilio',
    metodo_pago: 'transferencia',
    direccion_entrega: props.address ?? '',
    fecha_entrega: '',
    costo_envio: 40,
    total: Number(props.subtotal ?? 0) + 40,
});

const menuFecha = ref(false);

function formatLocalDate(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

const today = formatLocalDate(new Date());

const costoEnvio = computed(() => (tipoEntrega.value === 'domicilio' ? envioDomicilio : 0));

const totalFinal = computed(() => Number(props.subtotal ?? 0) + costoEnvio.value);

const etiquetaPago = computed(() =>
    metodoPago.value === 'efectivo' ? 'Efectivo al recibir' : 'Transferencia al recibir'
);

watch([tipoEntrega, metodoPago, costoEnvio, totalFinal], ([entrega, pago, envio, total]) => {
    form.tipo_entrega = entrega;
    form.metodo_pago = pago;
    form.costo_envio = envio;
    form.total = total;

    if (entrega === 'recoger') {
        form.direccion_entrega = '';
    } else if (!form.direccion_entrega && props.address) {
        form.direccion_entrega = props.address;
    }
});

function onSelectDate(value) {
    form.fecha_entrega = typeof value === 'string'
        ? value.slice(0, 10)
        : formatLocalDate(new Date(value));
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
                <Link href="/"
                    class="d-inline-flex align-center ga-2 ga-sm-3 text-decoration-none text-primary font-weight-bold">
                    <v-avatar size="34">
                        <v-img src="/images/logo.jpg" alt="logoEnchante" cover />
                    </v-avatar>
                    <span class="text-subtitle-1 text-sm-h6 font-weight-bold">Enchanté Bakery</span>
                </Link>
            </v-app-bar-title>

            <v-btn color="primary" variant="text" @click="router.visit('/carrito')">
                <strong>VOLVER AL CARRITO</strong>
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
                                <div class="mb-4">
                                    <div class="text-subtitle-2 font-weight-bold mb-2">
                                        Tipo de entrega
                                    </div>
                                    <v-radio-group v-model="tipoEntrega" :error-messages="form.errors.tipo_entrega"
                                        inline hide-details="auto">
                                        <v-radio label="Domicilio (+L 40.00)" value="domicilio" color="primary"
                                            class="mr-4" />
                                        <v-radio label="Recoger en el negocio (Gratis)" value="recoger"
                                            color="primary" />
                                    </v-radio-group>
                                </div>

                                <v-text-field v-if="tipoEntrega === 'domicilio'" v-model="form.direccion_entrega"
                                    label="Dirección de entrega" placeholder="Barrio / Colonia, calle, referencia"
                                    :error-messages="form.errors.direccion_entrega" variant="outlined" required
                                    class="mb-3" />

                                <v-alert v-else type="info" variant="tonal" class="mb-4">
                                    Podrás pasar a recoger tu pedido directamente en el negocio sin costo de envío.
                                </v-alert>

                                <div class="mb-4">
                                    <div class="text-subtitle-2 font-weight-bold mb-2">
                                        Método de pago
                                    </div>
                                    <v-radio-group v-model="metodoPago" :error-messages="form.errors.metodo_pago"
                                        hide-details="auto">
                                        <v-radio label="Transferencia al recibir" value="transferencia"
                                            color="primary" />
                                        <v-radio label="Efectivo al recibir" value="efectivo" color="primary" />
                                    </v-radio-group>
                                </div>

                                <v-menu v-model="menuFecha" :close-on-content-click="false" location="bottom start">
                                    <template #activator="{ props: activatorProps }">
                                        <v-text-field v-bind="activatorProps" :model-value="form.fecha_entrega"
                                            label="Fecha de entrega" placeholder="Selecciona una fecha"
                                            prepend-inner-icon="mdi-calendar"
                                            :error-messages="form.errors.fecha_entrega" variant="outlined" readonly
                                            required class="mb-4" />
                                    </template>

                                    <v-date-picker :model-value="form.fecha_entrega || null" :min="today"
                                        color="primary" @update:model-value="onSelectDate" />
                                </v-menu>

                                <v-btn type="submit" color="primary" block size="large" :loading="form.processing">
                                    Confirmar pedido
                                </v-btn>
                            </v-form>
                        </v-card>
                    </v-col>

                    <v-col cols="12" md="5">
                        <v-card color="surface" rounded="xl" class="pa-6">
                            <h2 class="text-h6 font-weight-bold mb-4">Resumen</h2>

                            <div v-for="item in items" :key="item.id_item" class="d-flex justify-space-between mb-3">
                                <span>{{ item.cantidad }}x {{ item.producto.nombre }}</span>
                                <span class="font-weight-medium">
                                    L {{ (item.producto.precio * item.cantidad).toFixed(2) }}
                                </span>
                            </div>

                            <v-divider class="my-4" />

                            <div class="d-flex justify-space-between mb-2">
                                <span class="text-medium-emphasis">Subtotal</span>
                                <span class="font-weight-medium">L {{ Number(subtotal).toFixed(2) }}</span>
                            </div>

                            <div class="d-flex justify-space-between mb-3">
                                <span class="text-medium-emphasis">Envío</span>
                                <span class="font-weight-medium">
                                    {{ costoEnvio > 0 ? `L ${costoEnvio.toFixed(2)}` : 'Gratis' }}
                                </span>
                            </div>

                            <div class="d-flex justify-space-between mb-3">
                                <span class="text-medium-emphasis">Pago</span>
                                <span class="font-weight-medium">{{ etiquetaPago }}</span>
                            </div>

                            <v-divider class="my-4" />

                            <div class="d-flex justify-space-between text-h6 font-weight-bold">
                                <span>Total a pagar</span>
                                <span class="text-primary">L {{ totalFinal.toFixed(2) }}</span>
                            </div>
                        </v-card>
                    </v-col>
                </v-row>
            </v-container>
        </v-main>
        <v-footer color="#8C072B" class="py-6 text-white">
            <v-container>
                <v-row align="center" justify="space-between" class="ga-4">
                    <v-col cols="12" md="4" class="d-flex align-center justify-center justify-md-start ga-3">
                        <v-avatar size="38">
                            <v-img src="/images/logo.jpg" alt="logoEnchante" cover />
                        </v-avatar>
                        <div>
                            <div class="text-subtitle-1 font-weight-bold">
                                <strong>Enchanté Bakery</strong>
                            </div>
                            <div class="text-caption" style="color: #F2D0A7;">
                                © {{ new Date().getFullYear() }} Todos los derechos reservados.
                            </div>
                        </div>
                    </v-col>

                    <v-col cols="12" md="4" class="d-flex flex-wrap align-center justify-center ga-2">
                        <v-btn color="white" variant="text" size="small" @click="router.visit('/')">
                            <strong>MENÚ COMPLETO</strong>
                        </v-btn>
                        <v-btn color="white" variant="text" size="small" @click="router.visit('/nosotros')">
                            <strong>NOSOTROS</strong>
                        </v-btn>
                        <v-btn color="white" variant="text" size="small" @click="router.visit('/carrito')">
                            <strong>CARRITO</strong>
                        </v-btn>
                    </v-col>

                    <v-col cols="12" md="4" class="d-flex align-center justify-center justify-md-end ga-3">
                        <v-btn icon="mdi-instagram" color="white" variant="tonal" size="small"
                            href="https://www.instagram.com/enchante.bakery.hn/" target="_blank"
                            aria-label="Instagram" />
                        <v-btn icon="mdi-facebook" color="white" variant="tonal" size="small"
                            href="https://www.facebook.com/profile.php?id=100090796443950&locale=es_LA" target="_blank"
                            aria-label="Facebook" />
                        <v-icon icon="mdi-phone" size="small" color="white" />
                        <span class="text-body-2 font-weight-medium" style="color: #FFFFFF;">
                            <strong>+504 9763-9059</strong>
                        </span>
                    </v-col>
                </v-row>
            </v-container>
        </v-footer>
    </v-app>
</template>