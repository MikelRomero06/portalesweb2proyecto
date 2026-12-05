<script setup>
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    items: { type: Array, default: () => [] },
    subtotal: { type: Number, default: 0 },
});

function updateQuantity(item, cantidad) {
    if (cantidad < 1) {
        removeItem(item);
        return;
    }

    router.patch(`/carrito/${item.id_item}`, { cantidad }, { preserveScroll: true });
}

function removeItem(item) {
    router.delete(`/carrito/${item.id_item}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Carrito — Enchanté Bakery" />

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
            <v-btn color="primary" variant="text" @click="router.visit('/perfil')">
                <strong>Perfil</strong>
            </v-btn>
        </v-app-bar>

        <v-main class="bg-background">
            <v-container class="py-8">
                <div class="d-flex align-center justify-space-between mb-6">
                    <div>
                        <h1 class="text-h4 font-weight-bold">Tu carrito</h1>
                        <p class="text-body-2 text-medium-emphasis mb-0">
                            Revisa tus postres antes de continuar con tu pedido
                        </p>
                    </div>
                    <v-btn variant="text" color="primary" @click="router.visit('/')">
                        Seguir comprando
                    </v-btn>
                </div>

                <v-row v-if="items.length">
                    <v-col cols="12" md="8">
                        <v-card
                            v-for="item in items"
                            :key="item.id_item"
                            color="surface"
                            rounded="xl"
                            class="mb-4 pa-4"
                        >
                            <div class="d-flex flex-column flex-sm-row align-sm-center ga-4">
                                <v-img
                                    :src="item.producto.imagen_url || '/images/Magdalenas.png'"
                                    :alt="item.producto.nombre"
                                    width="96"
                                    height="96"
                                    rounded="lg"
                                    cover
                                />

                                <div class="flex-grow-1">
                                    <div class="text-h6 font-weight-bold">
                                        {{ item.producto.nombre }}
                                    </div>
                                    <div class="text-body-2 text-medium-emphasis">
                                        Precio unitario: L {{ Number(item.producto.precio).toFixed(2) }}
                                    </div>
                                </div>

                                <div class="d-flex align-center ga-2">
                                    <v-btn
                                        icon="mdi-minus"
                                        size="small"
                                        variant="outlined"
                                        @click="updateQuantity(item, item.cantidad - 1)"
                                    />
                                    <span class="px-2 font-weight-bold">{{ item.cantidad }}</span>
                                    <v-btn
                                        icon="mdi-plus"
                                        size="small"
                                        variant="outlined"
                                        @click="updateQuantity(item, item.cantidad + 1)"
                                    />
                                </div>

                                <div class="text-subtitle-1 font-weight-bold text-right" style="min-width: 90px;">
                                    L {{ (item.producto.precio * item.cantidad).toFixed(2) }}
                                </div>

                                <v-btn
                                    icon="mdi-delete-outline"
                                    color="error"
                                    variant="text"
                                    @click="removeItem(item)"
                                />
                            </div>
                        </v-card>
                    </v-col>

                    <v-col cols="12" md="4">
                        <v-card color="surface" rounded="xl" class="pa-6">
                            <h2 class="text-h6 font-weight-bold mb-4">Resumen del pedido</h2>

                            <div class="d-flex justify-space-between mb-2">
                                <span class="text-medium-emphasis">Subtotal</span>
                                <span class="font-weight-bold">L {{ subtotal.toFixed(2) }}</span>
                            </div>

                            <v-divider class="my-4" />

                            <div class="d-flex justify-space-between text-h6 font-weight-bold mb-6">
                                <span>Total</span>
                                <span class="text-primary">L {{ subtotal.toFixed(2) }}</span>
                            </div>

                            <v-btn
                                color="primary"
                                block
                                size="large"
                                @click="router.visit('/checkout')"
                            >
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
    </v-app>
</template>