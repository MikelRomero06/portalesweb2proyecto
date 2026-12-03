<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth?.user || null);
const cartCount = computed(() => page.props.cartCount || 0);

function logout() {
    router.post('/logout');
}
</script>

<template>

    <Head title="Nosotros — Enchanté Bakery" />

    <v-app>
        <v-app-bar color="surface" elevation="1">
            <v-app-bar-title>
                <Link href="/"
                    class="d-inline-flex align-center ga-3 text-decoration-none text-primary font-weight-bold">
                    <v-avatar size="36">
                        <v-img src="/images/logo.jpg" alt="logoEnchante" cover />
                    </v-avatar>
                    <span>Enchanté Bakery</span>
                </Link>
            </v-app-bar-title>

            <v-btn color="primary" variant="text" @click="router.visit('/')">
                <strong>MENÚ COMPLETO</strong>
            </v-btn>

            <v-btn color="primary" variant="text" @click="router.visit('/nosotros')">
                <strong>NOSOTROS</strong>
            </v-btn>

            <template v-if="user">
                <v-btn color="primary" variant="text" @click="router.visit('/carrito')">
                    <strong>CARRITO</strong> <strong>({{ cartCount }})</strong>
                </v-btn>
                <v-btn color="primary" variant="text" @click="router.visit('/pedidos')">
                    <strong>MIS PEDIDOS</strong>
                </v-btn>
                <v-btn v-if="user.rol === 'administrador'" color="primary" variant="text"
                    @click="router.visit('/admin')">
                    <strong>PANEL ADMIN</strong>
                </v-btn>
                <v-btn color="primary" variant="text" @click="logout">
                    <strong>SALIR</strong>
                </v-btn>
            </template>
            <template v-else>
                <v-btn color="primary" variant="text" @click="router.visit('/login')">
                    <strong>INICIAR SESIÓN</strong>
                </v-btn>
                <v-btn color="primary" variant="flat" @click="router.visit('/registro')">
                    <strong>REGISTRARSE</strong>
                </v-btn>
            </template>
        </v-app-bar>

        <v-main class="bg-background">
            <v-container>
                <v-card color="deep" rounded="xl" class="my-8">
                    <v-card-text class="pa-8 pa-md-12">
                        <div class="text-overline text-background">
                            Nuestra historia
                        </div>
                        <h1 class="text-h4 text-md-h3 font-weight-bold text-white mb-4">
                            Pasión por la repostería artesanal en cada detalle
                        </h1>
                        <p class="text-body-1 text-white mb-6">
                            En Enchanté Bakery horneamos cada postre bajo pedido con ingredientes seleccionados, recetas
                            caseras
                            y acabados personalizados para tus momentos especiales.
                        </p>
                        <v-btn color="surface" variant="flat" @click="router.visit('/')">
                            Explorar menú
                        </v-btn>
                    </v-card-text>
                </v-card>

                <section class="mb-10">
                    <v-row align="center">
                        <v-col cols="12" md="7">
                            <h2 class="text-h5 font-weight-bold text-primary mb-3">
                                ¿Quiénes somos?
                            </h2>
                            <p class="text-body-1 mb-4">
                                Nacimos con la idea de transformar los postres clásicos en experiencias memorables.
                                Desde
                                galletas recién horneadas y brownies húmedos hasta postres fríos de autor, cuidamos cada
                                textura
                                y presentación.
                            </p>
                            <p class="text-body-1 text-medium-emphasis">
                                Cada pedido se prepara de forma fresca para garantizar el mejor sabor desde nuestro
                                horno hasta
                                tu mesa.
                            </p>
                        </v-col>

                        <v-col cols="12" md="5">
                            <v-card rounded="xl" elevation="4" class="overflow-hidden mx-auto" max-width="360">
                                <v-img src="/images/tiramisu.png" alt="Especialidad Tiramisú" aspect-ratio="4/5"
                                    cover />
                            </v-card>
                        </v-col>
                    </v-row>
                </section>

                <section class="mb-10">
                    <v-row align="center">
                        <v-col cols="12" md="5" order="2" order-md="1">
                            <v-card rounded="xl" elevation="4" class="overflow-hidden mx-auto" max-width="360">
                                <v-img src="/images/cheesecake.png" alt="Especialidad Cheesecake" aspect-ratio="4/5"
                                    cover />
                            </v-card>
                        </v-col>

                        <v-col cols="12" md="7" order="1" order-md="2">
                            <h2 class="text-h5 font-weight-bold text-primary mb-3">
                                Nuestras especialidades y promociones
                            </h2>
                            <p class="text-body-1 mb-4">
                                Además de nuestros postres personalizados para eventos, contamos con ediciones
                                especiales de
                                temporada como nuestro Tiramisú clásico y Cheesecake con frutos rojos.
                            </p>
                            <v-btn color="primary" variant="flat" @click="router.visit('/')">
                                Hacer un pedido
                            </v-btn>
                        </v-col>
                    </v-row>
                </section>

                <section class="pb-10">
                    <h2 class="text-h5 font-weight-bold mb-4">Lo que nos define</h2>
                    <v-row>
                        <v-col cols="12" md="4">
                            <v-card color="surface" border="sm" rounded="lg" height="100%">
                                <v-card-title class="text-primary font-weight-bold">
                                    100% Artesanal
                                </v-card-title>
                                <v-card-text>
                                    Elaboramos nuestras masas, cremas y coberturas desde cero sin premezclas
                                    industriales.
                                </v-card-text>
                            </v-card>
                        </v-col>

                        <v-col cols="12" md="4">
                            <v-card color="surface" border="sm" rounded="lg" height="100%">
                                <v-card-title class="text-primary font-weight-bold">
                                    Personalización
                                </v-card-title>
                                <v-card-text>
                                    Adaptamos sabores, decoraciones y presentaciones según la temática de tu
                                    celebración.
                                </v-card-text>
                            </v-card>
                        </v-col>

                        <v-col cols="12" md="4">
                            <v-card color="surface" border="sm" rounded="lg" height="100%">
                                <v-card-title class="text-primary font-weight-bold">
                                    Frescura garantizada
                                </v-card-title>
                                <v-card-text>
                                    Preparamos tu orden cerca de la fecha de entrega para conservar su textura ideal.
                                </v-card-text>
                            </v-card>
                        </v-col>
                    </v-row>
                </section>
            </v-container>
        </v-main>
    </v-app>
</template>