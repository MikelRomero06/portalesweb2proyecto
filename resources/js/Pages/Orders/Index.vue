<script setup>
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    // Paginación de Laravel: { data, current_page, last_page, ... }
    orders: { type: Object, required: true },
});

function goToPage(page) {
    router.get('/pedidos', { page }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Mis pedidos — Enchanté Bakery" />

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
            <v-btn color="primary" variant="text" @click="router.visit('/carrito')">
                <strong>Carrito</strong>
            </v-btn>
            <v-btn color="primary" variant="text" @click="router.visit('/perfil')">
                <strong>Perfil</strong>
            </v-btn>
        </v-app-bar>

        <v-main class="bg-background">
            <v-container class="py-8">
                <h1 class="text-h4 font-weight-bold mb-6">Mis pedidos</h1>

                <v-card v-if="orders.data.length" color="surface" rounded="xl">
                    <v-table>
                        <thead>
                            <tr>
                                <th>Pedido</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                                <th>Total</th>
                                <th class="text-right">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="pedido in orders.data" :key="pedido.id_pedido">
                                <td class="font-weight-bold">#{{ pedido.id_pedido }}</td>
                                <td>{{ pedido.fecha_pedido.slice(0, 10) }}</td>
                                <td>
                                    <v-chip size="small" color="primary" variant="tonal">
                                        {{ pedido.estado }}
                                    </v-chip>
                                </td>
                                <td class="font-weight-bold">
                                    L {{ Number(pedido.total).toFixed(2) }}
                                </td>
                                <td class="text-right">
                                    <v-btn
                                        size="small"
                                        color="primary"
                                        variant="text"
                                        @click="router.visit(`/pedidos/${pedido.id_pedido}`)"
                                    >
                                        Ver detalle
                                    </v-btn>
                                </td>
                            </tr>
                        </tbody>
                    </v-table>

                    <v-pagination
                        v-if="orders.last_page > 1"
                        :model-value="orders.current_page"
                        :length="orders.last_page"
                        class="py-4"
                        @update:model-value="goToPage"
                    />
                </v-card>

                <v-card v-else color="surface" rounded="xl" class="pa-8 text-center">
                    <h2 class="text-h6 font-weight-bold mb-2">Aún no tienes pedidos</h2>
                    <p class="text-body-2 text-medium-emphasis mb-6">
                        Cuando realices tu primera compra aparecerá aquí.
                    </p>
                    <v-btn color="primary" @click="router.visit('/')">
                        Ir al menú
                    </v-btn>
                </v-card>
            </v-container>
        </v-main>
    </v-app>
</template>