<template>
  <section class="products-create-page">
    <header class="page-header">
      <h2>Novo produto</h2>
      <p>Preencha os dados para cadastrar um novo produto.</p>
    </header>

    <div
      v-if="validationAlert"
      class="validation-alert"
      role="alert"
      aria-live="polite"
    >
      <p>{{ validationAlert }}</p>
    </div>

    <ProductForm
      v-model="form"
      :errors="errors"
      :categories="categories"
      :measurement-units="measurementUnits"
      :loading="loading"
      :loading-options="loadingOptions"
      submit-label="Cadastrar"
      :show-status="true"
      @submit="submit"
      @cancel="goBack"
    />
  </section>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { useRouter } from "vue-router";
import Swal from "sweetalert2";
import ProductForm from "../../components/products/ProductForm.vue";
import ProductCategoryService from "../../service/ProductCategoryService";
import MeasurementUnitService from "../../service/MeasurementUnitService";
import ProductService from "../../service/ProductService";
import { toMoneyPayload, toStockPayload } from "../../utils/currency";

const router = useRouter();

const form = ref({
  name: "",
  description: "",
  sku: "",
  barcode: "",
  product_category_id: null,
  measurement_unit_id: null,
  cost_price: "",
  sale_price: "",
  minimum_stock: "0",
  notes: "",
  status: true,
});

const categories = ref([]);
const measurementUnits = ref([]);
const loadingOptions = ref(false);
const loading = ref(false);
const errors = reactive({});

const validationAlert = computed(() => {
  const invalidFields = Object.entries(errors)
    .filter(([, value]) => !!value)
    .map(([field]) => field);

  if (!invalidFields.length) {
    return "";
  }

  return `Verifique os campos com erro: ${invalidFields.join(", ")}.`;
});

const clearErrors = () => {
  Object.keys(errors).forEach((key) => {
    errors[key] = "";
  });
};

const fetchOptions = async () => {
  loadingOptions.value = true;

  try {
    const [categoriesResponse, unitsResponse] = await Promise.all([
      ProductCategoryService.list({
        status: "active",
        per_page: 50,
        sort_by: "name",
        sort_dir: "asc",
      }),
      MeasurementUnitService.list({
        status: "active",
        per_page: 50,
        sort_by: "name",
        sort_dir: "asc",
      }),
    ]);

    categories.value = categoriesResponse.data.data || [];
    measurementUnits.value = unitsResponse.data.data || [];
  } catch {
    await Swal.fire(
      "Erro",
      "Não foi possível carregar categorias e unidades de medida.",
      "error"
    );
  } finally {
    loadingOptions.value = false;
  }
};

const buildPayload = () => ({
  name: form.value.name,
  description: form.value.description,
  sku: form.value.sku,
  barcode: form.value.barcode || null,
  product_category_id: form.value.product_category_id,
  measurement_unit_id: form.value.measurement_unit_id,
  cost_price: toMoneyPayload(form.value.cost_price) ?? 0,
  sale_price: toMoneyPayload(form.value.sale_price) ?? 0,
  minimum_stock: toStockPayload(form.value.minimum_stock) ?? 0,
  notes: form.value.notes,
  status: form.value.status,
});

const submit = async () => {
  if (loading.value) {
    return;
  }

  clearErrors();
  loading.value = true;

  try {
    await ProductService.create(buildPayload());
    await Swal.fire("Sucesso", "Produto cadastrado com sucesso.", "success");
    await router.replace({ name: "products.index" });
  } catch (requestError) {
    const payload = requestError.response?.data;

    if (requestError.response?.status === 422 && payload?.errors) {
      Object.entries(payload.errors).forEach(([field, messages]) => {
        errors[field] = messages[0];
      });
    } else {
      await Swal.fire("Erro", "Não foi possível cadastrar o produto.", "error");
    }
  } finally {
    loading.value = false;
  }
};

const goBack = () => {
  router.push({ name: "products.index" });
};

onMounted(fetchOptions);
</script>

<style scoped>
.products-create-page {
  max-width: 1100px;
  margin: 0 auto;
}

.page-header {
  margin-bottom: 14px;
}

.page-header h2 {
  margin: 0;
}

.page-header p {
  margin: 6px 0 0;
  color: #6b7280;
}

.validation-alert {
  margin-bottom: 12px;
  border: 1px solid #fecaca;
  background: #fee2e2;
  color: #991b1b;
  border-radius: 8px;
  padding: 10px 12px;
}

.validation-alert p {
  margin: 0;
  font-size: 14px;
}
</style>
