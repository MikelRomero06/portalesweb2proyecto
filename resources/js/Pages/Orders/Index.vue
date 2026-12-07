<script setup>
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    orders: { type: Object, required: true },
});

function goToPage(page) {
    router.get('/pedidos', { page }, { preserveScroll: true });
}

function formatoEntrega(pedido) {
    if (pedido.tipo_entrega === 'recoger') return 'Recoger en local';
    if (pedido.tipo_entrega === 'domicilio') return 'Domicilio';
    return Number(pedido.costo_envio ?? 0) > 0 ? 'Domicilio' : 'Recoger en local';
}

function formatoPago(pedido) {
    if (pedido.metodo_pago === 'efectivo') return 'Efectivo al recibir';
    if (pedido.metodo_pago === 'transferencia') return 'Transferencia al recibir';
    return 'Transferencia al recibir';
}
</script>

<template>

    <Head title="Mis pedidos — Enchanté Bakery" />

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

            <div class="d-none d-lg-flex align-center ga-1 mr-2">
                <v-btn color="primary" variant="text" @click="router.visit('/')">
                    <strong>MENÚ COMPLETO</strong>
                </v-btn>
                <v-btn color="primary" variant="text" @click="router.visit('/nosotros')">
                    <strong>NOSOTROS</strong>
                </v-btn>
                <v-btn color="primary" variant="text" @click="router.visit('/carrito')">
                    <strong>CARRITO</strong>
                </v-btn>
            </div>

            <div class="d-flex d-lg-none align-center ga-1 mr-1">
                <v-btn icon="mdi-cart" color="primary" variant="text" aria-label="Carrito"
                    @click="router.visit('/carrito')" />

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
                        <v-list-item @click="router.visit('/carrito')">
                            <v-list-item-title>Carrito</v-list-item-title>
                        </v-list-item>
                    </v-list>
                </v-menu>
            </div>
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
                                <th>Entrega</th>
                                <th>Pago</th>
                                <th>Estado</th>
                                <th>Total</th>
                                <th class="text-right">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="pedido in orders.data" :key="pedido.id_pedido">
                                <td class="font-weight-bold">#{{ pedido.id_pedido }}</td>
                                <td>{{ (pedido.fecha_pedido ?? '').slice(0, 10) }}</td>
                                <td>
                                    <div>{{ formatoEntrega(pedido) }}</div>
                                    <div v-if="Number(pedido.costo_envio ?? 0) > 0"
                                        class="text-caption text-medium-emphasis">
                                        Envío: L {{ Number(pedido.costo_envio).toFixed(2) }}
                                    </div>
                                </td>
                                <td>{{ formatoPago(pedido) }}</td>
                                <td>
                                    <v-chip size="small" color="primary" variant="tonal">
                                        {{ pedido.estado }}
                                    </v-chip>
                                </td>
                                <td class="font-weight-bold">
                                    L {{ Number(pedido.total ?? 0).toFixed(2) }}
                                </td>
                                <td class="text-right">
                                    <v-btn size="small" color="primary" variant="text"
                                        @click="router.visit(`/pedidos/${pedido.id_pedido}`)">
                                        Ver detalle
                                    </v-btn>
                                </td>
                            </tr>
                        </tbody>
                    </v-table>

                    <v-pagination v-if="orders.last_page > 1" :model-value="orders.current_page"
                        :length="orders.last_page" class="py-4" @update:model-value="goToPage" />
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