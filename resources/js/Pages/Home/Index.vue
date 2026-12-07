<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    featuredProducts: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const cartCount = computed(() => Number(page.props.cartCount ?? 0));
const localCartCount = ref(Number(page.props.cartCount ?? 0));

watch(cartCount, (valor) => {
    if (valor > 0) localCartCount.value = valor;
});

const allProducts = ref([...props.featuredProducts]);
const search = ref('');
const selectedCategory = ref(0);
const snackbar = ref(false);
const snackbarText = ref('');

onMounted(async () => {
    try {
        const { data } = await axios.get('/api/productos');
        const lista = Array.isArray(data) ? data : (data?.data ?? []);
        if (lista.length) {
            allProducts.value = lista.sort((a, b) => Number(a.id_producto) - Number(b.id_producto));
        }
    } catch (e) {
        console.log(e);
    }
});

const categoryOptions = computed(() => {
    const opciones = [{ title: 'Todos', value: 0 }];
    for (const cat of props.categories) {
        opciones.push({ title: cat.nombre, value: cat.id_categoria });
        for (const sub of cat.subcategorias ?? []) {
            opciones.push({ title: `${cat.nombre} — ${sub.nombre}`, value: sub.id_categoria });
        }
    }
    return opciones;
});

const filteredProducts = computed(() => {
    const texto = search.value.trim().toLowerCase();
    const catId = Number(selectedCategory.value || 0);
    const padre = props.categories.find((c) => Number(c.id_categoria) === catId);
    const ids = [catId, ...(padre?.subcategorias ?? []).map((s) => Number(s.id_categoria))];

    return allProducts.value.filter((p) => {
        const coincideNombre = !texto || (p.nombre ?? '').toLowerCase().includes(texto);
        const pCatId = Number(p.id_categoria ?? p.categoria?.id_categoria ?? 0);
        const coincideCat = !catId || ids.includes(pCatId);
        return coincideNombre && coincideCat;
    });
});

async function addToCart(product) {
    if (!user.value) return router.visit('/login');

    try {
        await axios.post('/carrito', { id_producto: product.id_producto, cantidad: 1 });
        localCartCount.value += 1;
        snackbarText.value = `Se agregó "${product.nombre}" al carrito`;
        snackbar.value = true;
    } catch (e) {
        if (e.response?.status === 401) router.visit('/login');
    }
}

function logout() {
    router.post('/logout');
}
</script>

<template>

    <Head title="Inicio — Enchanté Bakery" />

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
                        <strong>CARRITO ({{ localCartCount }})</strong>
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
                <v-btn v-if="user" icon="mdi-cart" color="primary" variant="text" @click="router.visit('/carrito')">
                    <v-icon icon="mdi-cart" />
                    <span class="text-caption font-weight-bold ml-1">{{ localCartCount }}</span>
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
                                <v-list-item-title>Carrito ({{ localCartCount }})</v-list-item-title>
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
                <v-card color="deep" rounded="xl" class="my-8 position-relative overflow-hidden">
                    <v-carousel height="400" show-arrows="hover" cycle hide-delimiter-background
                        transition-duration="700" crossfade>
                        <v-carousel-item src="/images/logo.jpg" cover></v-carousel-item>

                        <v-carousel-item src="/images/magdalenas2.png" cover></v-carousel-item>

                        <v-carousel-item src="/images/cupcakes.png" cover></v-carousel-item>

                        <v-carousel-item src="/images/cakepops.png" cover></v-carousel-item>

                        <v-carousel-item src="/images/brownie.png" cover></v-carousel-item>

                        <v-carousel-item src="/images/choco_pista.png" cover></v-carousel-item>

                        <v-carousel-item src="/images/cc.png" cover></v-carousel-item>
                    </v-carousel>
                </v-card>

                <section class="pb-10">
                    <div class="catalog-toolbar mb-4">
                        <div>
                            <h2 class="text-h5 font-weight-bold">Productos disponibles</h2>
                            <p class="text-body-2 text-medium-emphasis">
                                {{ filteredProducts.length }} productos
                            </p>
                        </div>
                        <div class="catalog-filters">
                            <v-text-field v-model="search" label="Buscar por nombre" placeholder="Buscar un producto"
                                prepend-inner-icon="mdi-magnify" variant="outlined" density="comfortable" hide-details
                                clearable />
                            <v-select v-model="selectedCategory" :items="categoryOptions"
                                label="Categoría o subcategoría" item-title="title" item-value="value"
                                variant="outlined" density="comfortable" hide-details clearable />
                        </div>
                    </div>

                    <v-row v-if="filteredProducts.length" class="catalog-products">
                        <v-col v-for="product in filteredProducts" :key="product.id_producto" cols="12" sm="6" md="4"
                            lg="3">
                            <v-card class="catalog-product-card d-flex flex-column" rounded="lg"
                                style="border: 1px solid #F2D0A7;">
                                <v-img v-if="product.imagen_url" :src="product.imagen_url" :alt="product.nombre"
                                    class="catalog-product-image" height="190" cover />
                                <v-sheet v-else height="190" color="#F2D0A7" class="d-flex align-center justify-center">
                                    <v-icon icon="mdi-cake-variant" size="48" color="#8C5230" />
                                </v-sheet>

                                <v-card-text class="flex-grow-1">
                                    <div class="text-h6 font-weight-bold mb-2" style="color: #400817;">
                                        {{ product.nombre }}
                                    </div>
                                    <span class="text-subtitle-1 font-weight-bold" style="color: #8C5230;">
                                        L {{ Number(product.precio).toFixed(2) }}
                                    </span>
                                </v-card-text>

                                <v-card-actions>
                                    <v-btn color="#8C072B" variant="flat" block @click="addToCart(product)">
                                        <strong>Agregar al carrito</strong>
                                    </v-btn>
                                </v-card-actions>
                            </v-card>
                        </v-col>
                    </v-row>

                    <v-alert v-else type="info" variant="tonal">
                        No se encontraron productos con esos filtros.
                    </v-alert>
                </section>
            </v-container>

            <v-snackbar v-model="snackbar" color="#8C072B" timeout="2200" location="bottom right">
                {{ snackbarText }}
            </v-snackbar>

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
                            <v-icon icon="mdi-phone" size="small" color="white" />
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