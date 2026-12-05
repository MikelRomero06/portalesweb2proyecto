<script setup>
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    order: { type: Object, required: true },
});
</script>

<template>
    <Head :title="`Pedido #${order.id_pedido} — Enchanté Bakery`" />

    <v-app>
        <v-app-bar color="surface" elevation="1">
            <v-app-bar-title>
                <Link
                    href="/"
                    class="d-inline-flex align-center ga-2 ga-sm-3 text-decoration-none text-primary font-weight-bold"
                >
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
                <v-btn color="primary" variant="text" @click="router.visit('/pedidos')">
                    <strong>VOLVER A MIS PEDIDOS</strong>
                </v-btn>
            </div>

            <div class="d-flex d-md-none align-center mr-1">
                <v-menu location="bottom end">
                    <template #activator="{ props: menuProps }">
                        <v-btn v-bind="menuProps" icon="mdi-menu" color="primary" variant="text" aria-label="Menú" />
                    </template>

                    <v-list density="comfortable" min-width="210">
                        <v-list-item @click="router.visit('/')">
                            <v-list-item-title>Menú completo</v-list-item-title>
                        </v-list-item>
                        <v-list-item @click="router.visit('/pedidos')">
                            <v-list-item-title>Volver a mis pedidos</v-list-item-title>
                        </v-list-item>
                        <v-list-item @click="router.visit('/carrito')">
                            <v-list-item-title>Carrito</v-list-item-title>
                        </v-list-item>
                    </v-list>
                </v-menu>
            </div>
        </v-app-bar>

        <v-main class="bg-background">
            <v-container class="py-8">
                <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-6">
                    <div>
                        <h1 class="text-h4 font-weight-bold">Pedido #{{ order.id_pedido }}</h1>
                        <p class="text-body-2 text-medium-emphasis mb-0">
                            Fecha: {{ order.fecha_pedido.slice(0, 10) }}
                        </p>
                    </div>
                    <v-chip color="primary" variant="tonal" size="large">
                        {{ order.estado }}
                    </v-chip>
                </div>

                <v-row>
                    <v-col cols="12" md="8">
                        <v-card color="surface" rounded="xl" class="pa-6">
                            <h2 class="text-h6 font-weight-bold mb-4">Productos</h2>

                            <v-table>
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Cantidad</th>
                                        <th>Precio</th>
                                        <th class="text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="detalle in order.detalles" :key="detalle.id_detalle">
                                        <td>{{ detalle.producto.nombre }}</td>
                                        <td>{{ detalle.cantidad }}</td>
                                        <td>L {{ Number(detalle.precio_unitario).toFixed(2) }}</td>
                                        <td class="text-right font-weight-bold">
                                            L {{ Number(detalle.subtotal).toFixed(2) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </v-table>
                        </v-card>
                    </v-col>

                    <v-col cols="12" md="4">
                        <v-card color="surface" rounded="xl" class="pa-6">
                            <h2 class="text-h6 font-weight-bold mb-4">Detalles de entrega</h2>

                            <div class="mb-3">
                                <div class="text-caption text-medium-emphasis">Dirección</div>
                                <div>{{ order.direccion_entrega }}</div>
                            </div>

                            <div class="mb-3">
                                <div class="text-caption text-medium-emphasis">Fecha de entrega</div>
                                <div>{{ order.fecha_entrega.slice(0, 10) }}</div>
                            </div>

                            <v-divider class="my-4" />

                            <div class="d-flex justify-space-between text-h6 font-weight-bold">
                                <span>Total</span>
                                <span class="text-primary">L {{ Number(order.total).toFixed(2) }}</span>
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