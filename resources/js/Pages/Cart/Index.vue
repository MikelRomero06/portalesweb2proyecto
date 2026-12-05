<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    items: { type: Array, default: () => [] },
    subtotal: { type: Number, default: 0 },
});

const cartItems = ref([...props.items]);
const mensajeError = ref('');
const saliendo = ref(false);

const totalActual = computed(() => {
    return cartItems.value.reduce((suma, item) => {
        return suma + Number(item.producto?.precio ?? 0) * Number(item.cantidad ?? 0);
    }, 0);
});

async function updateQuantity(item, nuevaCantidad) {
    mensajeError.value = '';

    if (nuevaCantidad < 1) {
        return removeItem(item);
    }

    const anterior = item.cantidad;
    item.cantidad = nuevaCantidad;

    try {
        await axios.patch(`/carrito/${item.id_item}`, { cantidad: nuevaCantidad });
    } catch (error) {
        if (!saliendo.value && error.code !== 'ERR_CANCELED') {
            item.cantidad = anterior;
            mensajeError.value = 'No se pudo actualizar la cantidad.';
        }
    }
}

async function removeItem(item) {
    mensajeError.value = '';
    const listaAnterior = [...cartItems.value];
    cartItems.value = cartItems.value.filter((i) => i.id_item !== item.id_item);

    try {
        await axios.delete(`/carrito/${item.id_item}`);
    } catch (error) {
        if (!saliendo.value && error.code !== 'ERR_CANCELED') {
            cartItems.value = listaAnterior;
            mensajeError.value = 'No se pudo eliminar el producto.';
        }
    }
}

function goToCheckout() {
    saliendo.value = true;
    mensajeError.value = '';
    router.visit('/checkout');
}
</script>

<template>

    <Head title="Carrito — Enchanté Bakery" />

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

            <div class="d-none d-md-flex align-center ga-1 mr-2">
                <v-btn color="primary" variant="text" @click="router.visit('/')">
                    <strong>MENÚ COMPLETO</strong>
                </v-btn>
                <v-btn color="primary" variant="text" @click="router.visit('/nosotros')">
                    <strong>NOSOTROS</strong>
                </v-btn>
                <v-btn color="primary" variant="text" @click="router.visit('/pedidos')">
                    <strong>MIS PEDIDOS</strong>
                </v-btn>
            </div>

            <div class="d-flex d-md-none align-center mr-1">
                <v-menu location="bottom end">
                    <template #activator="{ props: menuProps }">
                        <v-btn v-bind="menuProps" icon="mdi-menu" color="primary" variant="text" aria-label="Menú" />
                    </template>

                    <v-list density="comfortable" min-width="200">
                        <v-list-item @click="router.visit('/')">
                            <v-list-item-title>Menú completo</v-list-item-title>
                        </v-list-item>
                        <v-list-item @click="router.visit('/nosotros')">
                            <v-list-item-title>Nosotros</v-list-item-title>
                        </v-list-item>
                        <v-list-item @click="router.visit('/pedidos')">
                            <v-list-item-title>Mis pedidos</v-list-item-title>
                        </v-list-item>
                    </v-list>
                </v-menu>
            </div>
        </v-app-bar>

        <v-main class="bg-background">
            <v-container class="py-8">
                <div class="d-flex flex-column flex-sm-row align-sm-center justify-space-between ga-3 mb-6">
                    <div>
                        <h1 class="text-h4 font-weight-bold">Tu carrito</h1>
                        <p class="text-body-2 text-medium-emphasis mb-0">
                            Revisa tus postres antes de continuar con tu pedido
                        </p>
                    </div>
                    <v-btn variant="text" color="primary" class="align-self-start align-self-sm-auto"
                        @click="router.visit('/')">
                        <strong>Seguir Comprando</strong>
                    </v-btn>
                </div>

                <v-alert v-if="mensajeError && !saliendo" type="error" variant="tonal" class="mb-4">
                    {{ mensajeError }}
                </v-alert>

                <v-row v-if="cartItems.length">
                    <v-col cols="12" md="8">
                        <v-card v-for="item in cartItems" :key="item.id_item" color="surface" rounded="xl"
                            class="mb-4 pa-4">
                            <div class="d-flex flex-column flex-sm-row align-sm-center ga-4">
                                <v-img :src="item.producto.imagen_url || '/images/Magdalenas.png'"
                                    :alt="item.producto.nombre" width="96" height="96" rounded="lg" cover />

                                <div class="flex-grow-1">
                                    <div class="text-h6 font-weight-bold">
                                        {{ item.producto.nombre }}
                                    </div>
                                    <div class="text-body-2 text-medium-emphasis">
                                        Precio unitario: L {{ Number(item.producto.precio).toFixed(2) }}
                                    </div>
                                </div>

                                <div class="d-flex align-center ga-2">
                                    <v-btn icon="mdi-minus" size="small" variant="outlined"
                                        @click="updateQuantity(item, item.cantidad - 1)" />
                                    <span class="px-2 font-weight-bold">{{ item.cantidad }}</span>
                                    <v-btn icon="mdi-plus" size="small" variant="outlined"
                                        @click="updateQuantity(item, item.cantidad + 1)" />
                                </div>

                                <div class="text-subtitle-1 font-weight-bold text-right" style="min-width: 90px;">
                                    L {{ (item.producto.precio * item.cantidad).toFixed(2) }}
                                </div>

                                <v-btn icon="mdi-delete-outline" color="error" variant="text"
                                    @click="removeItem(item)" />
                            </div>
                        </v-card>
                    </v-col>

                    <v-col cols="12" md="4">
                        <v-card color="surface" rounded="xl" class="pa-6">
                            <h2 class="text-h6 font-weight-bold mb-4">Resumen del pedido</h2>

                            <div class="d-flex justify-space-between mb-2">
                                <span class="text-medium-emphasis">Subtotal</span>
                                <span class="font-weight-bold">L {{ totalActual.toFixed(2) }}</span>
                            </div>

                            <v-divider class="my-4" />

                            <div class="d-flex justify-space-between text-h6 font-weight-bold mb-6">
                                <span>Total</span>
                                <span class="text-primary">L {{ totalActual.toFixed(2) }}</span>
                            </div>

                            <v-btn color="primary" block size="large" @click="goToCheckout">
                                Ir al checkout
                            </v-btn>
                        </v-card>
                    </v-col>
                </v-row>

                <v-card v-else color="surface" rounded="xl" class="pa-8 text-center">
                    <v-icon icon="mdi-cart-off" size="48" color="primary" class="mb-3" />
                    <h2 class="text-h6 font-weight-bold mb-2">Tu carrito está vacío</h2>
                    <p class="text-body-2 text-medium-emphasis mb-6">
                        Agrega galletas, brownies, magdalenas o cakepops desde el menú.
                    </p>
                    <v-btn color="primary" @click="router.visit('/')">
                        Explorar menú
                    </v-btn>
                </v-card>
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