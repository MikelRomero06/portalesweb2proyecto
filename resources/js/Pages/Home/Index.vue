<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    featuredProducts: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const flash = computed(() => page.props.flash ?? {});
const cartCount = computed(() => page.props.cartCount ?? 0);

const allProducts = ref([...props.featuredProducts]);
const cargandoProductos = ref(false);
const search = ref('');
const selectedCategory = ref(0);

onMounted(async () => {
    cargandoProductos.value = true;
    try {
        const { data } = await axios.get('/api/productos');
        const lista = Array.isArray(data) ? data : (data?.data ?? []);
        if (lista.length) {
            allProducts.value = [...lista].sort(
                (a, b) => Number(a.id_producto) - Number(b.id_producto),
            );
        }
    } catch (e) {
        console.error(e);
    } finally {
        cargandoProductos.value = false;
    }
});

const categoryOptions = computed(() => {
    const options = [{ title: 'Todos', value: 0 }];

    for (const cat of props.categories) {
        options.push({ title: cat.nombre, value: cat.id_categoria });
        for (const sub of cat.subcategorias ?? []) {
            options.push({ title: `${cat.nombre} — ${sub.nombre}`, value: sub.id_categoria });
        }
    }

    return options;
});

// Una categoría padre incluye también los productos de sus subcategorías
const filteredProducts = computed(() => {
    const term = (search.value ?? '').trim().toLowerCase();
    const selected = Number(selectedCategory.value || 0);
    const parent = props.categories.find((cat) => Number(cat.id_categoria) === selected);
    const allowedIds = new Set([
        selected,
        ...(parent?.subcategorias ?? []).map((sub) => Number(sub.id_categoria)),
    ]);

    return allProducts.value.filter((product) => {
        const matchesName = !term || (product.nombre ?? '').toLowerCase().includes(term);
        const productCatId = Number(product.id_categoria ?? product.categoria?.id_categoria);
        const matchesCategory = !selected || allowedIds.has(productCatId);

        return matchesName && matchesCategory;
    });
});

function addToCart(product) {
    router.post('/carrito', { id_producto: product.id_producto, cantidad: 1 }, { preserveScroll: true });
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
        </v-app-bar>

        <v-main class="bg-background">
            <v-container>
                <v-row v-if="flash.success || flash.error">
                    <v-col cols="12">
                        <v-alert v-if="flash.success" type="success" variant="tonal" class="mb-2">
                            {{ flash.success }}
                        </v-alert>
                        <v-alert v-if="flash.error" type="error" variant="tonal">
                            {{ flash.error }}
                        </v-alert>
                    </v-col>
                </v-row>

                <v-card color="deep" rounded="xl" class="my-8 position-relative overflow-hidden">
                    <v-carousel height="400" show-arrows="hover" cycle hide-delimiter-background
                        transition-duration="700" crossfade>
                        <v-carousel-item src="\images\magdalenas2.png" cover></v-carousel-item>

                        <v-carousel-item src="\images\cupcakes.png" cover></v-carousel-item>

                        <v-carousel-item src="\images\cakepops.png" cover></v-carousel-item>

                        <v-carousel-item src="\images\brownie.png" cover></v-carousel-item>

                        <v-carousel-item src="\images\choco_pista.png" cover></v-carousel-item>

                        <v-carousel-item src="\images\cc.png" cover></v-carousel-item>
                    </v-carousel>
                </v-card>

                <section class="pb-10">
                    <div class="d-flex flex-column flex-sm-row align-sm-end justify-space-between mb-4">
                        <div>
                            <h2 class="text-h5 font-weight-bold">Productos disponibles</h2>
                            <p class="text-body-2 text-medium-emphasis">
                                {{ filteredProducts.length }} productos
                            </p>
                        </div>
                        <div class="d-flex flex-column flex-sm-row ga-3 mt-4 mt-sm-0">
                            <v-text-field v-model="search" label="Buscar por nombre" placeholder="Buscar un producto"
                                prepend-inner-icon="mdi-magnify" variant="outlined" density="comfortable" hide-details
                                clearable />
                            <v-select v-model="selectedCategory" :items="categoryOptions"
                                label="Categoría o subcategoría" item-title="title" item-value="value"
                                variant="outlined" density="comfortable" hide-details clearable />
                        </div>
                    </div>

                    <v-row v-if="filteredProducts.length">
                        <v-col v-for="product in filteredProducts" :key="product.id_producto" cols="12" sm="6" md="4"
                            lg="3">
                            <v-card class="d-flex flex-column h-100" rounded="lg">
                                <v-img v-if="product.imagen_url" :src="product.imagen_url" :alt="product.nombre"
                                    height="190" cover />
                                <v-sheet v-else height="190" color="background"
                                    class="d-flex align-center justify-center">
                                    <v-icon icon="mdi-cake-variant" size="48" color="chocolate" />
                                </v-sheet>

                                <v-card-text class="flex-grow-1">
                                    <div class="text-h6 font-weight-bold mb-2">
                                        {{ product.nombre }}
                                    </div>
                                    <span class="text-subtitle-1 font-weight-bold">
                                        L {{ Number(product.precio).toFixed(2) }}
                                    </span>
                                </v-card-text>

                                <v-card-actions>
                                    <v-btn color="primary" variant="flat" block @click="addToCart(product)">
                                        Agregar al carrito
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
        </v-main>
    </v-app>
</template>