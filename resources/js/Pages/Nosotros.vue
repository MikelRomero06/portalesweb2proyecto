<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const cartCount = computed(() => page.props.cartCount ?? 0);

// Cerrar sesión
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

                <template v-if="user">
                    <v-btn color="primary" variant="text" @click="router.visit('/carrito')">
                        <strong>CARRITO ({{ cartCount }})</strong>
                    </v-btn>
                    <v-btn color="primary" variant="text" @click="router.visit('/pedidos')">
                        <strong>MIS PEDIDOS</strong>
                    </v-btn>
                    <v-btn v-if="user.rol === 'administrador'" color="primary" variant="text" href="/admin">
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
            </div>

            <div class="d-flex d-lg-none align-center ga-1 mr-1">
                <v-btn v-if="user" variant="text" color="primary" @click="router.visit('/carrito')">
                    <v-icon icon="mdi-cart" />
                    <span class="text-caption font-weight-bold ml-1">{{ cartCount }}</span>
                </v-btn>

                <v-menu location="bottom end">
                    <template #activator="{ props: menuProps }">
                        <v-btn v-bind="menuProps" icon="mdi-menu" color="primary" variant="text" aria-label="Menú" />
                    </template>

                    <v-list density="comfortable" min-width="210">
                        <v-list-item @click="router.visit('/')">
                            <v-list-item-title>Menú completo</v-list-item-title>
                        </v-list-item>
                        <v-list-item @click="router.visit('/nosotros')">
                            <v-list-item-title>Nosotros</v-list-item-title>
                        </v-list-item>

                        <v-divider class="my-1" />

                        <template v-if="user">
                            <v-list-item @click="router.visit('/carrito')">
                                <v-list-item-title>Carrito ({{ cartCount }})</v-list-item-title>
                            </v-list-item>
                            <v-list-item @click="router.visit('/pedidos')">
                                <v-list-item-title>Mis pedidos</v-list-item-title>
                            </v-list-item>
                            <v-list-item v-if="user.rol === 'administrador'" href="/admin">
                                <v-list-item-title>Panel admin</v-list-item-title>
                            </v-list-item>
                            <v-list-item @click="logout">
                                <v-list-item-title class="text-error">Salir</v-list-item-title>
                            </v-list-item>
                        </template>
                        <template v-else>
                            <v-list-item @click="router.visit('/login')">
                                <v-list-item-title>Iniciar sesión</v-list-item-title>
                            </v-list-item>
                            <v-list-item @click="router.visit('/registro')">
                                <v-list-item-title class="font-weight-bold text-primary">Registrarse</v-list-item-title>
                            </v-list-item>
                        </template>
                    </v-list>
                </v-menu>
            </div>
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
                                href="https://www.facebook.com/profile.php?id=100090796443950&locale=es_LA"
                                target="_blank" aria-label="Facebook" />
                            <v-icon icon="mdi-phone" size="small"  color="white"/>
                            <span class="text-body-2 font-weight-medium" style="color: #FFFFFF;">
                                <strong>+504 9763-9059</strong>
                            </span>
                        </v-col>
                    </v-row>
                </v-container>
            </v-footer>
        </v-main>
    </v-app>
</template>