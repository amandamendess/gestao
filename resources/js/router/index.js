import { createRouter, createWebHistory } from 'vue-router';
import Layout from '../components/layouts/Layout.vue';
import Login from '../views/Login.vue';
import Dashboard from '../views/Dashboard.vue';
import SendMessage from '../views/SendMessage.vue';
import ModulePlaceholderView from '../views/ModulePlaceholderView.vue';
import StockOverviewView from '../views/stock/StockOverviewView.vue';
import StockMovementsView from '../views/stock/StockMovementsView.vue';
import StockEntryView from '../views/stock/StockEntryView.vue';
import StockExitView from '../views/stock/StockExitView.vue';
import StockAdjustmentView from '../views/stock/StockAdjustmentView.vue';
import CustomerListView from '../views/customers/CustomerListView.vue';
import CustomerCreateView from '../views/customers/CustomerCreateView.vue';
import CustomerDetailView from '../views/customers/CustomerDetailView.vue';
import CustomerEditView from '../views/customers/CustomerEditView.vue';
import SupplierListView from '../views/suppliers/SupplierListView.vue';
import SupplierCreateView from '../views/suppliers/SupplierCreateView.vue';
import SupplierDetailView from '../views/suppliers/SupplierDetailView.vue';
import SupplierEditView from '../views/suppliers/SupplierEditView.vue';
import ProductCategoryListView from '../views/categories/ProductCategoryListView.vue';
import ProductCategoryCreateView from '../views/categories/ProductCategoryCreateView.vue';
import ProductCategoryEditView from '../views/categories/ProductCategoryEditView.vue';
import MeasurementUnitListView from '../views/measurement-units/MeasurementUnitListView.vue';
import MeasurementUnitCreateView from '../views/measurement-units/MeasurementUnitCreateView.vue';
import MeasurementUnitEditView from '../views/measurement-units/MeasurementUnitEditView.vue';
import ProductListView from '../views/products/ProductListView.vue';
import ProductCreateView from '../views/products/ProductCreateView.vue';
import ProductDetailView from '../views/products/ProductDetailView.vue';
import ProductEditView from '../views/products/ProductEditView.vue';
import SaleListView from '../views/sales/SaleListView.vue';
import SaleCreateView from '../views/sales/SaleCreateView.vue';
import SaleEditView from '../views/sales/SaleEditView.vue';
import SaleDetailView from '../views/sales/SaleDetailView.vue';
import PurchaseListView from '../views/purchases/PurchaseListView.vue';
import PurchaseCreateView from '../views/purchases/PurchaseCreateView.vue';
import PurchaseEditView from '../views/purchases/PurchaseEditView.vue';
import PurchaseDetailView from '../views/purchases/PurchaseDetailView.vue';
import PurchaseReceiveView from '../views/purchases/PurchaseReceiveView.vue';
import { fetchAuthenticatedUser } from '../service/AuthService';

const placeholder = (title, description) => ({
  component: ModulePlaceholderView,
  meta: { title, description }
});

const routes = [
  {
    path: '/login',
    name: 'login',
    component: Login,
    meta: { title: 'Login', guestOnly: true }
  },
  {
    path: '/',
    component: Layout,
    meta: { requiresAuth: true },
    children: [
      {
        path: '',
        redirect: { name: 'dashboard' }
      },
      {
        path: 'dashboard',
        name: 'dashboard',
        component: Dashboard,
        meta: { title: 'Dashboard' }
      },
      {
        path: 'clientes',
        name: 'customers.index',
        component: CustomerListView,
        meta: { title: 'Clientes', description: 'Cadastro e gestao de clientes.' }
      },
      {
        path: 'clientes/novo',
        name: 'customers.create',
        component: CustomerCreateView,
        meta: { title: 'Novo cliente', description: 'Cadastro de novo cliente.' }
      },
      {
        path: 'clientes/:id',
        name: 'customers.show',
        component: CustomerDetailView,
        meta: { title: 'Detalhes do cliente', description: 'Visualizacao do cadastro.' }
      },
      {
        path: 'clientes/:id/editar',
        name: 'customers.edit',
        component: CustomerEditView,
        meta: { title: 'Editar cliente', description: 'Edicao de cadastro de cliente.' }
      },
      {
        path: 'fornecedores',
        name: 'suppliers.index',
        component: SupplierListView,
        meta: { title: 'Fornecedores', description: 'Cadastro e gestao de fornecedores.' }
      },
      {
        path: 'fornecedores/novo',
        name: 'suppliers.create',
        component: SupplierCreateView,
        meta: { title: 'Novo fornecedor', description: 'Cadastro de novo fornecedor.' }
      },
      {
        path: 'fornecedores/:id',
        name: 'suppliers.show',
        component: SupplierDetailView,
        meta: { title: 'Detalhes do fornecedor', description: 'Visualizacao do cadastro.' }
      },
      {
        path: 'fornecedores/:id/editar',
        name: 'suppliers.edit',
        component: SupplierEditView,
        meta: { title: 'Editar fornecedor', description: 'Edicao de cadastro de fornecedor.' }
      },
      {
        path: 'produtos',
        name: 'products.index',
        component: ProductListView,
        meta: { title: 'Produtos', description: 'Cadastro e gestão de produtos.' }
      },
      {
        path: 'produtos/novo',
        name: 'products.create',
        component: ProductCreateView,
        meta: { title: 'Novo produto', description: 'Cadastro de novo produto.' }
      },
      {
        path: 'produtos/:id',
        name: 'products.show',
        component: ProductDetailView,
        meta: { title: 'Detalhes do produto', description: 'Visualização do cadastro de produto.' }
      },
      {
        path: 'produtos/:id/editar',
        name: 'products.edit',
        component: ProductEditView,
        meta: { title: 'Editar produto', description: 'Edição de cadastro de produto.' }
      },
      {
        path: 'categorias',
        name: 'product-categories.index',
        component: ProductCategoryListView,
        meta: { title: 'Categorias', description: 'Cadastro de categorias de produtos.' }
      },
      {
        path: 'categorias/nova',
        name: 'product-categories.create',
        component: ProductCategoryCreateView,
        meta: { title: 'Nova categoria', description: 'Cadastro de categoria de produtos.' }
      },
      {
        path: 'categorias/:id/editar',
        name: 'product-categories.edit',
        component: ProductCategoryEditView,
        meta: { title: 'Editar categoria', description: 'Edicao de categoria de produtos.' }
      },
      {
        path: 'unidades',
        name: 'measurement-units.index',
        component: MeasurementUnitListView,
        meta: { title: 'Unidades', description: 'Cadastro de unidades de medida.' }
      },
      {
        path: 'unidades/nova',
        name: 'measurement-units.create',
        component: MeasurementUnitCreateView,
        meta: { title: 'Nova unidade', description: 'Cadastro de unidade de medida.' }
      },
      {
        path: 'unidades/:id/editar',
        name: 'measurement-units.edit',
        component: MeasurementUnitEditView,
        meta: { title: 'Editar unidade', description: 'Edicao de unidade de medida.' }
      },
      {
        path: 'estoque',
        name: 'inventory.overview',
        component: StockOverviewView,
        meta: { title: 'Estoque', description: 'Estoque / Visão geral' }
      },
      {
        path: 'estoque/movimentacoes',
        name: 'inventory.movements',
        component: StockMovementsView,
        meta: { title: 'Movimentações de estoque', description: 'Estoque / Movimentações' }
      },
      {
        path: 'estoque/entrada',
        name: 'inventory.entry',
        component: StockEntryView,
        meta: { title: 'Nova entrada', description: 'Estoque / Nova entrada' }
      },
      {
        path: 'estoque/saida',
        name: 'inventory.exit',
        component: StockExitView,
        meta: { title: 'Nova saída', description: 'Estoque / Nova saída' }
      },
      {
        path: 'estoque/ajuste',
        name: 'inventory.adjustment',
        component: StockAdjustmentView,
        meta: { title: 'Ajuste de estoque', description: 'Estoque / Ajuste' }
      },
      {
        path: 'vendas',
        name: 'sales.index',
        component: SaleListView,
        meta: { title: 'Vendas', description: 'Vendas' }
      },
      {
        path: 'vendas/nova',
        name: 'sales.create',
        component: SaleCreateView,
        meta: { title: 'Nova venda', description: 'Vendas / Nova venda' }
      },
      {
        path: 'vendas/:id',
        name: 'sales.show',
        component: SaleDetailView,
        meta: { title: 'Detalhes da venda', description: 'Vendas / Detalhes' }
      },
      {
        path: 'vendas/:id/editar',
        name: 'sales.edit',
        component: SaleEditView,
        meta: { title: 'Editar venda', description: 'Vendas / Editar venda' }
      },
      {
        path: 'compras',
        name: 'purchases.index',
        component: PurchaseListView,
        meta: { title: 'Compras', description: 'Compras' }
      },
      {
        path: 'compras/nova',
        name: 'purchases.create',
        component: PurchaseCreateView,
        meta: { title: 'Nova compra', description: 'Compras / Nova compra' }
      },
      {
        path: 'compras/:id',
        name: 'purchases.show',
        component: PurchaseDetailView,
        meta: { title: 'Detalhes da compra', description: 'Compras / Detalhes' }
      },
      {
        path: 'compras/:id/editar',
        name: 'purchases.edit',
        component: PurchaseEditView,
        meta: { title: 'Editar compra', description: 'Compras / Editar compra' }
      },
      {
        path: 'compras/:id/receber',
        name: 'purchases.receive',
        component: PurchaseReceiveView,
        meta: { title: 'Recebimento da compra', description: 'Compras / Recebimento' }
      },
      {
        path: 'financeiro/contas-receber',
        name: 'finance.accounts-receivable',
        ...placeholder('Contas a receber', 'Controle de recebimentos pendentes.')
      },
      {
        path: 'financeiro/contas-pagar',
        name: 'finance.accounts-payable',
        ...placeholder('Contas a pagar', 'Controle de pagamentos pendentes.')
      },
      {
        path: 'relatorios',
        name: 'reports.index',
        ...placeholder('Relatórios', 'Relatórios gerenciais e operacionais.')
      },
      {
        path: 'administracao/usuarios',
        name: 'admin.users',
        ...placeholder('Usuários', 'Gestão de usuários do sistema.')
      },
      {
        path: 'administracao/auditoria',
        name: 'admin.audit',
        ...placeholder('Auditoria', 'Histórico de alterações e atividades.')
      },
      {
        path: 'management',
        name: 'management',
        component: SendMessage,
        meta: { title: 'Mensagens' }
      },
      {
        path: 'stock',
        redirect: { name: 'inventory.overview' }
      }
    ]
  }
];

const router = createRouter({
  history: createWebHistory(),
  routes
});

router.beforeEach((to, from, next) => {
  document.title = to.meta.title ? `${to.meta.title} - Gestão Empresarial` : 'Gestão Empresarial';

  const requiresAuth = to.matched.some((record) => record.meta.requiresAuth);
  const guestOnly = to.matched.some((record) => record.meta.guestOnly);

  fetchAuthenticatedUser()
    .then((user) => {
      if (requiresAuth && !user) {
        next({ name: 'login', query: { redirect: to.fullPath } });
        return;
      }

      if (guestOnly && user) {
        next({ name: 'dashboard' });
        return;
      }

      next();
    })
    .catch(() => {
      if (requiresAuth) {
        next({ name: 'login', query: { redirect: to.fullPath } });
        return;
      }

      next();
    });
});

export default router;
