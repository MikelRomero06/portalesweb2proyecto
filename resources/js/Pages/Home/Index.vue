<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';

const props = defineProps({
    categories: {
        type: Array,
        default: () => [],
    },
    featuredProducts: {
        type: Array,
        default: () => [],
    },
    products: {
        type: [Array, Object],
        default: () => [],
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const cartCount = computed(() => page.props.cartCount ?? 0);
const flash = computed(() => page.props.flash ?? {});

const search = ref('');
const selectedCategory = ref('');

// Armamos una lista simple de opciones para el select
const categoryOptions = computed(() => {
    const options = [{ title: 'Todas las categorías', value: '' }];

    for (const cat of props.categories) {
        options.push({
            title: cat.nombre,
            value: cat.id_categoria,
        });

        // Si tiene subcategorías, también las agregamos
        const subs = cat.subcategorias || cat.children || [];
        for (const sub of subs) {
            options.push({
                title: `${cat.nombre} / ${sub.nombre}`,
                value: sub.id_categoria,
            });
        }
    }

    return options;
});

// Lista base de productos (usa `products` si viene, y si no, `featuredProducts`)
const allProducts = computed(() => {
    if (Array.isArray(props.products) && props.products.length > 0) {
        return props.products;
    }
    if (props.products?.data && props.products.data.length > 0) {
        return props.products.data;
    }
    return props.featuredProducts;
});

// Filtramos por texto y por categoría
const filteredProducts = computed(() => {
    const texto = search.value.trim().toLowerCase();

    return allProducts.value.filter((product) => {
        const coincideNombre =
            !texto || product.nombre.toLowerCase().includes(texto);

        const productCatId = product.id_categoria ?? product.categoria?.id_categoria;
        const productParentId = product.categoria?.parent_id;

        const coincideCategoria =
            !selectedCategory.value ||
            productCatId == selectedCategory.value ||
            productParentId == selectedCategory.value;

        return coincideNombre && coincideCategoria;
    });
});

function addToCart(product) {
    if (!user.value) {
        router.visit('/login');
        return;
    }

    router.post(
        '/carrito',
        {
            id_producto: product.id_producto,
            cantidad: 1,
        },
        { preserveScroll: true }
    );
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
                <Link
                    href="/"
                    class="text-decoration-none text-primary font-weight-bold"
                >
                    Enchanté Bakery
                </Link>
            </v-app-bar-title>

            <v-btn color="primary" variant="text" @click="router.visit('/menu')">
                Menú completo
            </v-btn>

            <template v-if="user">
                <v-btn color="primary" variant="text" @click="router.visit('/carrito')">
                    Carrito ({{ cartCount }})
                </v-btn>
                <v-btn color="primary" variant="text" @click="router.visit('/pedidos')">
                    Mis pedidos
                </v-btn>
                <v-btn
                    v-if="user.rol === 'administrador'"
                    color="primary"
                    variant="text"
                    @click="router.visit('/admin')"
                >
                    Panel admin
                </v-btn>
                <v-btn color="primary" variant="text" @click="logout">
                    Salir
                </v-btn>
            </template>
            <template v-else>
                <v-btn color="primary" variant="text" @click="router.visit('/login')">
                    Iniciar sesión
                </v-btn>
                <v-btn color="primary" variant="flat" @click="router.visit('/registro')">
                    Registrarse
                </v-btn>
            </template>
        </v-app-bar>

        <v-main class="bg-background">
            <v-container>
                <v-row v-if="flash.success || flash.error">
                    <v-col cols="12">
                        <v-alert
                            v-if="flash.success"
                            type="success"
                            variant="tonal"
                            class="mb-2"
                        >
                            {{ flash.success }}
                        </v-alert>
                        <v-alert
                            v-if="flash.error"
                            type="error"
                            variant="tonal"
                        >
                            {{ flash.error }}
                        </v-alert>
                    </v-col>
                </v-row>

                <v-card color="deep" rounded="xl" class="my-8">
                    <v-card-text class="pa-8 pa-md-12">
                        <div class="text-overline text-background">
                            Repostería artesanal
                        </div>
                        <h1 class="text-h4 text-md-h3 font-weight-bold text-white mb-4">
                            Postres hechos a mano para cada ocasión especial
                        </h1>
                        <p class="text-body-1 text-white mb-6">
                            Explora nuestras galletas, brownies, magdalenas y cakepops personalizados.
                        </p>
                        <v-btn color="surface" variant="flat" @click="router.visit('/menu')">
                            Ver catálogo
                        </v-btn>
                    </v-card-text>
                </v-card>

                <section class="mb-10">
                    <div class="d-flex align-center justify-space-between mb-4">
                        <h2 class="text-h5 font-weight-bold">Nuestras categorías</h2>
                        <v-btn variant="text" color="primary" @click="router.visit('/menu')">
                            Explorar todo
                        </v-btn>
                    </div>

                    <v-row>
                        <v-col
                            v-for="category in props.categories"
                            :key="category.id_categoria"
                            cols="12"
                            sm="6"
                            md="4"
                        >
                            <v-card color="surface" border="sm" rounded="lg" height="100%">
                                <v-card-title>
                                    <Link
                                        :href="`/menu?categoria=${category.id_categoria}`"
                                        class="text-decoration-none text-primary"
                                    >
                                        {{ category.nombre }}
                                    </Link>
                                </v-card-title>
                                <v-card-text v-if="category.subcategorias?.length">
                                    <Link
                                        v-for="subcategory in category.subcategorias"
                                        :key="subcategory.id_categoria"
                                        :href="`/menu?categoria=${subcategory.id_categoria}`"
                                        class="text-decoration-none mr-2 mb-2 d-inline-block"
                                    >
                                        <v-chip color="accent" variant="flat">
                                            {{ subcategory.nombre }}
                                        </v-chip>
                                    </Link>
                                </v-card-text>
                            </v-card>
                        </v-col>
                    </v-row>
                </section>

                <section class="pb-10">
                    <div class="d-flex flex-column flex-sm-row align-sm-end justify-space-between mb-4">
                        <div>
                            <h2 class="text-h5 font-weight-bold">Productos disponibles</h2>
                            <p class="text-body-2 text-medium-emphasis">
                                {{ filteredProducts.length }} productos
                            </p>
                        </div>
                        <div class="d-flex flex-column flex-sm-row ga-3 mt-4 mt-sm-0">
                            <v-text-field
                                v-model="search"
                                label="Buscar por nombre"
                                placeholder="Buscar un producto"
                                prepend-inner-icon="mdi-magnify"
                                variant="outlined"
                                density="comfortable"
                                hide-details
                                clearable
                            />
                            <v-select
                                v-model="selectedCategory"
                                :items="categoryOptions"
                                label="Categoría o subcategoría"
                                item-title="title"
                                item-value="value"
                                variant="outlined"
                                density="comfortable"
                                hide-details
                                clearable
                            />
                        </div>
                    </div>

                    <v-row v-if="filteredProducts.length">
                        <v-col
                            v-for="product in filteredProducts"
                            :key="product.id_producto"
                            cols="12"
                            sm="6"
                            md="4"
                            lg="3"
                        >
                            <v-card class="d-flex flex-column h-100" rounded="lg">
                                <v-img
                                    v-if="product.imagen_url"
                                    :src="product.imagen_url"
                                    :alt="product.nombre"
                                    height="190"
                                    cover
                                />
                                <v-sheet
                                    v-else
                                    height="190"
                                    color="background"
                                    class="d-flex align-center justify-center"
                                >
                                    <v-icon icon="mdi-cake-variant" size="48" color="chocolate" />
                                </v-sheet>

                                <v-card-text class="flex-grow-1">
                                    <div class="d-flex align-center justify-space-between ga-2 mb-2">
                                        <v-chip size="small" color="chocolate" variant="tonal">
                                            {{ product.categoria?.nombre }}
                                        </v-chip>
                                        <v-chip
                                            v-if="product.es_personalizable"
                                            size="small"
                                            color="accent"
                                            variant="flat"
                                        >
                                            Personalizable
                                        </v-chip>
                                    </div>
                                    <Link
                                        :href="`/menu/${product.id_producto}`"
                                        class="text-decoration-none text-high-emphasis text-h6 font-weight-bold"
                                    >
                                        {{ product.nombre }}
                                    </Link>
                                    <p class="text-body-2 text-medium-emphasis mt-2">
                                        {{ product.descripcion || 'Sin descripción disponible.' }}
                                    </p>
                                </v-card-text>

                                <v-card-actions class="justify-space-between px-4 pb-4">
                                    <span class="text-subtitle-1 font-weight-bold">
                                        L {{ Number(product.precio).toFixed(2) }}
                                    </span>
                                    <Link
                                        v-if="product.es_personalizable"
                                        :href="`/menu/${product.id_producto}`"
                                        class="text-decoration-none text-primary font-weight-bold"
                                    >
                                        Personalizar
                                    </Link>
                                    <v-btn
                                        v-else
                                        color="primary"
                                        variant="flat"
                                        @click="addToCart(product)"
                                    >
                                        Agregar
                                    </v-btn>
                                </v-card-actions>
                            </v-card>
                        </v-col>
                    </v-row>

                    <v-alert
                        v-else
                        type="info"
                        variant="tonal"
                    >
                        No se encontraron productos con esos filtros.
                    </v-alert>
                </section>
            </v-container>
        </v-main>
    </v-app>
</template>
