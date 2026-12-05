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
                    class="d-inline-flex align-center ga-3 text-decoration-none text-primary font-weight-bold"
                >
                    <v-avatar size="36">
                        <v-img src="/images/logo.jpg" alt="logoEnchante" cover />
                    </v-avatar>
                    <span>Enchanté Bakery</span>
                </Link>
            </v-app-bar-title>

            <v-btn color="primary" variant="text" @click="router.visit('/pedidos')">
                <strong>Volver a mis pedidos</strong>
            </v-btn>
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
    </v-app>
</template>