 <template>
  <div class="row">
    <div class="col-xs-12">
      <form class="dorm">
        <div class="form-group">
          <div class="row">
            <div class="col-md-3">
              <label class="control-label">Produto</label>
              <select class="form-control" v-model="filtro.produto">
                <option value="">Selecione um produto</option>
                <option
                  v-for="item in produtos"
                  :key="item.prod_cod"
                  :value="String(item.prod_cod)"
                >
                  {{ item.prod_name }}
                </option>
              </select>
            </div>
            <div class="col-md-2">
              <label class="control-label">Status</label>
              <select class="form-control" v-model="filtro.status">
                <option value="">Selecione um status</option>
                <option value="1">Ativo</option>
                <option value="0">Inativo</option>
              </select>
            </div>
            <div class="col-md-7">
              <div class="row">
                <label class="control-label">Data Cadastro</label>
                <div class="col-md-3">
                  <input
                    type="date"
                    class="form-control"
                    v-model="filtro.dataCadastroInicio"
                  />
                </div>
                <div class="col-md-1">
                  <label>até</label>
                </div>
                <div class="col-md-3">
                  <input
                    type="date"
                    class="form-control"
                    v-model="filtro.dataCadastroFim"
                  />
                </div>
              </div>
            </div>
          </div>
          <div class="row text-center mt-3">
            <div class="col-md-12">
              <button
                type="button"
                class="btn btn-sm btn-primary"
                @click="aplicarFiltros"
              >
                Buscar
              </button>
              <button
                type="button"
                class="btn btn-sm btn-danger"
                @click="clear()"
              >
                Limpar
              </button>
              <button type="button" class="btn btn-sm btn-success">
                Exportar
              </button>
            </div>
          </div>
        </div>
      </form>

      <div class="row">
        <div class="col-md-12">
          <h2>Produtos</h2>
          <button class="btn btn-sm btn-primary" @click="add()">
            Adicionar Produto
          </button>
          <table class="table table-striped">
            <thead>
              <tr>
                <th>Produto</th>
                <th>Quantidade</th>
                <th>Status</th>
                <th>Data Cadastro</th>
                <th>Ações</th>
              </tr>
            </thead>
            <tbody v-for="produto in produtosFiltrados" :key="produto.prod_cod">
              <tr>
                <td>{{ produto.prod_name }}</td>
                <td>{{ produto.prod_quantity }}</td>
                <td>{{ formatStatus(produto.prod_status) }}</td>
                <td>{{ formatDate(produto.prod_date_created) }}</td>
                <td>
                  <button
                    class="btn btn-sm btn-info"
                    @click="editProduto(produto)"
                  >
                    Editar
                  </button>
                  <button
                    class="btn btn-sm btn-danger"
                    @click="deleteProduto(produto.prod_cod)"
                  >
                    Excluir
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div id="modalCadastrar" class="modal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">
                {{ editingProductId ? "Editar Produto" : "Cadastro Produto" }}
              </h5>
            </div>
            <div class="modal-body">
              <form>
                <div class="form-group">
                  <label>Nome do Produto</label>
                  <input
                    type="text"
                    class="form-control"
                    v-model="produto.prod_name"
                  />
                </div>
                <div class="form-group">
                  <label>Valor</label>
                  <input
                    type="text"
                    class="form-control"
                    v-model="produto.prod_price"
                  />
                </div>
                <div class="form-group">
                  <label>Status</label>
                  <select class="form-control" v-model="produto.prod_status">
                    <option value="">Selecione um status</option>
                    <option value="1">Ativo</option>
                    <option value="0">Inativo</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Quantidade</label>
                  <input
                    type="text"
                    class="form-control"
                    v-model="produto.prod_quantity"
                  />
                </div>
                <div class="form-group">
                  <label>Descrição</label>
                  <input
                    type="text"
                    class="form-control"
                    v-model="produto.prod_description"
                  />
                </div>
              </form>
            </div>
            <div class="modal-footer">
              <button
                type="button"
                class="btn btn-secondary"
                data-dismiss="modal"
                @click="close()"
              >
                Fechar
              </button>
              <button
                type="button"
                class="btn btn-primary"
                @click="salvarProduto"
              >
                Salvar
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { Modal } from "bootstrap";
import Swal from "sweetalert2";
import ProductsService from "../service/ProductsService";

export default {
  data() {
    return {
      filtro: {
        produto: "",
        status: "",
        dataCadastroInicio: "",
        dataCadastroFim: "",
      },
      produto: {
        prod_name: "",
        prod_price: "",
        prod_status: "",
        prod_quantity: "",
        prod_description: "",
      },
      produtos: [],
      produtosFiltrados: [],
      editingProductId: null,
    };
  },

  mounted() {
    this.listarProdutos();
  },

  methods: {
    formatStatus(value) {
      return Number(value) === 1 ? "Ativo" : "Inativo";
    },
    formatDate(value) {
      if (!value) {
        return "-";
      }

      const date = new Date(value);
      if (Number.isNaN(date.getTime())) {
        return value;
      }

      return date.toLocaleDateString("pt-BR");
    },
    resetProduto() {
      this.produto = {
        prod_name: "",
        prod_price: "",
        prod_status: "",
        prod_quantity: "",
        prod_description: "",
      };
      this.editingProductId = null;
    },
    clear() {
      this.filtro.produto = "";
      this.filtro.status = "";
      this.filtro.dataCadastroInicio = "";
      this.filtro.dataCadastroFim = "";
      this.aplicarFiltros();
    },
    add() {
      this.resetProduto();
      Modal.getOrCreateInstance(
        document.getElementById("modalCadastrar")
      ).show();
    },

    editProduto(produto) {
      this.produto = {
        prod_name: produto.prod_name || "",
        prod_price: produto.prod_price || "",
        prod_status: String(produto.prod_status ?? ""),
        prod_quantity: produto.prod_quantity ?? "",
        prod_description: produto.prod_description || "",
      };
      this.editingProductId = produto.prod_cod;

      Modal.getOrCreateInstance(
        document.getElementById("modalCadastrar")
      ).show();
    },

    close() {
      this.resetProduto();
      Modal.getOrCreateInstance(
        document.getElementById("modalCadastrar")
      ).hide();
    },

    salvarProduto() {
      if (
        !this.produto.prod_name ||
        !this.produto.prod_price ||
        !this.produto.prod_status ||
        !this.produto.prod_quantity
      ) {
        Swal.fire(
          "Atenção!",
          "Por favor, preencha todos os campos.",
          "warning"
        );
        return;
      }

      const payload = {
        ...this.produto,
        prod_status: Number(this.produto.prod_status),
        prod_quantity: Number(this.produto.prod_quantity),
      };

      const request = this.editingProductId
        ? ProductsService.update(this.editingProductId, payload)
        : ProductsService.create(payload);

      request
        .then((response) => {
          const message = this.editingProductId
            ? "Produto atualizado com sucesso!"
            : "Produto cadastrado com sucesso!";

          Swal.fire("Sucesso", message, "success");
          this.close();
          this.listarProdutos();
        })
        .catch((error) => {
          console.error("Erro ao salvar produto:", error);
          Swal.fire(
            "Erro",
            "Ocorreu um erro ao salvar o produto. Por favor, tente novamente.",
            "error"
          );
        });
    },

    aplicarFiltros() {
      const produtoSelecionado = this.filtro.produto;
      const statusSelecionado = this.filtro.status;
      const dataInicio = this.filtro.dataCadastroInicio;
      const dataFim = this.filtro.dataCadastroFim;

      this.produtosFiltrados = this.produtos.filter((item) => {
        const matchProduto =
          !produtoSelecionado || String(item.prod_cod) === produtoSelecionado;
        const matchStatus =
          statusSelecionado === "" ||
          String(item.prod_status) === statusSelecionado;

        const dataProduto = item.prod_date_created
          ? String(item.prod_date_created).slice(0, 10)
          : "";
        const matchDataInicio =
          !dataInicio || (dataProduto && dataProduto >= dataInicio);
        const matchDataFim =
          !dataFim || (dataProduto && dataProduto <= dataFim);

        return matchProduto && matchStatus && matchDataInicio && matchDataFim;
      });
    },

    listarProdutos() {
      ProductsService.getAll()
        .then((response) => {
          console.log("Resposta da API:", response.data);
          if (response.data.status === "ok") {
            this.produtos = response.data.results;
            this.aplicarFiltros();
          } else {
            Swal.fire(
              "Erro",
              "Ocorreu um erro ao listar os produtos. Por favor, tente novamente.",
              "error"
            );
          }
        })
        .catch((error) => {
          console.error("Erro ao listar produtos:", error);
          Swal.fire(
            "Erro",
            "Ocorreu um erro ao listar os produtos. Por favor, tente novamente.",
            "error"
          );
        });
    },
    deleteProduto(prod_cod) {
      Swal.fire({
        title: "Tem certeza?",
        text: "Esta ação não pode ser desfeita!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Sim, excluir!",
        cancelButtonText: "Cancelar",
      }).then((result) => {
        if (result.isConfirmed) {
          ProductsService.delete(prod_cod)
            .then(() => {
              Swal.fire("Excluído!", "O produto foi excluído.", "success");
              this.listarProdutos();
            })
            .catch((error) => {
              console.error("Erro ao excluir produto:", error);
              Swal.fire(
                "Ocorreu um erro ao excluir o produto. Por favor, tente novamente."
              );
            });
        }
      });
    },
  },
};
</script>



