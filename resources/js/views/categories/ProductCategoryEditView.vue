<template>
  <section class="categories-edit-page">
    <header class="page-header">
      <h2>Editar categoria</h2>
      <p>Ajuste os dados da categoria selecionada.</p>
    </header>

    <div
      v-if="validationAlert"
      class="validation-alert"
      role="alert"
      aria-live="polite"
    >
      <p>{{ validationAlert }}</p>
    </div>

    <p v-if="loadingInitial" class="loading">Carregando categoria...</p>

    <ProductCategoryForm
      v-else
      v-model="form"
      :errors="errors"
      :loading="loading"
      submit-label="Salvar alterações"
      :show-status="true"
      @submit="submit"
      @cancel="goBack"
    />
  </section>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import Swal from "sweetalert2";
import ProductCategoryForm from "../../components/categories/ProductCategoryForm.vue";
import ProductCategoryService from "../../service/ProductCategoryService";

const route = useRoute();
const router = useRouter();

const loadingInitial = ref(true);
const loading = ref(false);

const form = ref({
  name: "",
  slug: "",
  description: "",
  status: true,
});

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

const loadCategory = async () => {
  loadingInitial.value = true;

  try {
    const response = await ProductCategoryService.get(route.params.id);
    const category = response.data.result;

    form.value = {
      name: category.name || "",
      slug: category.slug || "",
      description: category.description || "",
      status: !!category.status,
    };
  } catch (requestError) {
    await Swal.fire("Erro", "Categoria não encontrada.", "error");
    router.replace({ name: "product-categories.index" });
  } finally {
    loadingInitial.value = false;
  }
};

const submit = async () => {
  if (loading.value) {
    return;
  }

  clearErrors();
  loading.value = true;

  try {
    await ProductCategoryService.update(route.params.id, form.value);
    await Swal.fire("Sucesso", "Categoria atualizada com sucesso.", "success");
    router.replace({ name: "product-categories.index" });
  } catch (requestError) {
    const payload = requestError.response?.data;

    if (requestError.response?.status === 422 && payload?.errors) {
      Object.entries(payload.errors).forEach(([field, messages]) => {
        errors[field] = messages[0];
      });
    } else {
      await Swal.fire(
        "Erro",
        "Não foi possível atualizar a categoria.",
        "error"
      );
    }
  } finally {
    loading.value = false;
  }
};

const goBack = () => {
  router.push({ name: "product-categories.index" });
};

onMounted(loadCategory);
</script>

<style scoped>
.categories-edit-page {
  max-width: 900px;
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

.loading {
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
