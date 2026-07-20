<template>
  <div class="send-message-page">
    <header class="page-header">
      <h1>Gestão de Mensagens</h1>
      <p>Envio e recebimento de mensagens em um único painel.</p>
    </header>

    <ul class="nav nav-tabs">
      <li class="nav-item">
        <a class="nav-link active" aria-current="page" href="#"
          >Mensagens Enviadas</a
        >
      </li>

      <li class="nav-item">
        <a class="nav-link" href="#">Mensagens Recebidas</a>
      </li>
    </ul>

    <section class="card">
      <h2>Nova mensagem</h2>
      <form class="form" @submit.prevent="sendMessage">
        <div class="field">
          <label>Destinatário</label>
          <input
            v-model.trim="phone"
            type="text"
            placeholder="Telefono do destinatário (ex: +5511999999999)"
            required
          />
        </div>

        <div class="field">
          <label>Mensagem</label>
          <textarea
            v-model.trim="message"
            rows="4"
            placeholder="Digite sua mensagem..."
            required
          ></textarea>
        </div>

        <div class="actions">
          <button type="submit">Enviar</button>
          <button type="button" class="secondary" @click="resetForm">
            Limpar
          </button>
        </div>
      </form>
    </section>

    <section class="grid">
      <article class="card">
        <h2>Mensagens enviadas ({{ sentMessages.length }})</h2>
        <ul v-if="sentMessages.length" class="message-list">
          <li v-for="msg in sentMessages" :key="msg.id" class="message-item">
            <div class="message-head">
              <strong>Para: {{ msg.phone }}</strong>
              <small>{{ msg.date }}</small>
            </div>
            <p class="subject">{{ msg.subject }}</p>
            <p>{{ msg.message }}</p>
          </li>
        </ul>
        <p v-else class="empty">Nenhuma mensagem enviada.</p>
      </article>

      <article class="card">
        <h2>Mensagens recebidas ({{ receivedMessages.length }})</h2>
        <ul v-if="receivedMessages.length" class="message-list">
          <li
            v-for="msg in receivedMessages"
            :key="msg.id"
            class="message-item"
          >
            <div class="message-head">
              <strong>De: {{ msg.sender }}</strong>
              <small>{{ msg.date }}</small>
            </div>
            <p class="subject">{{ msg.subject }}</p>
            <p>{{ msg.content }}</p>
          </li>
        </ul>
        <p v-else class="empty">Nenhuma mensagem recebida.</p>
      </article>
    </section>
  </div>
</template>

<script>
import Swal from "sweetalert2";

export default {
  name: "SendMessage",
  data() {
    return {
      phone: "",
      message: "",

      sentMessages: [],
      receivedMessages: [
        {
          id: 1,
          sender: "Suporte",
          subject: "Boas-vindas",
          content: "Bem-vindo ao módulo de mensagens.",
        },
      ],
    };
  },
  methods: {
    sendMessage() {
      if (!this.phone || !this.message) {
        Swal.fire({
          icon: "error",
          title: "Campos obrigatórios",
          text: "Por favor, preencha o telefone e a mensagem.",
        });
        return;
      }
      const newMessage = {
        phone: this.phone,
        message: this.message,
      };

      axios.get("/send-message", { params: newMessage }).then((response) => {
        if (response.data.success) {
          //   this.sentMessages.unshift({
          //     id: Date.now(),
          //     phone: newMessage.phone,
          //     subject: "Mensagem enviada",
          //     message: newMessage.message,
          //     date: this.formatDate(new Date()),
          //   });
          alert("Mensagem enviada com sucesso!");
        } else {
          alert("Falha ao enviar a mensagem.");
        }
      });
      this.resetForm();
    },
    resetForm() {
      this.phone = "";
      this.message = "";
    },
  },
};
</script>

<style scoped>
.send-message-page {
  padding: 24px;
  max-width: 1100px;
  margin: 0 auto;
  font-family: Arial, sans-serif;
  color: #1f2937;
}

.page-header {
  margin-bottom: 16px;
}

.page-header h1 {
  margin: 0;
  font-size: 26px;
}

.page-header p {
  margin: 6px 0 0;
  color: #6b7280;
}

.grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 16px;
  margin-top: 16px;
}

.card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  padding: 16px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}

.card h2 {
  margin: 0 0 12px;
  font-size: 18px;
}

.form {
  display: grid;
  gap: 10px;
}

.field {
  display: grid;
  gap: 6px;
}

label {
  font-size: 13px;
  color: #374151;
}

input,
textarea {
  width: 100%;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  padding: 10px;
  font-size: 14px;
}

input:focus,
textarea:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
}

.actions {
  display: flex;
  gap: 8px;
}

button {
  border: none;
  border-radius: 8px;
  padding: 10px 14px;
  cursor: pointer;
  font-weight: 600;
  background: #2563eb;
  color: #fff;
}

button.secondary {
  background: #e5e7eb;
  color: #111827;
}

.message-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 10px;
}

.message-item {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 10px;
  background: #f9fafb;
}

.message-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.subject {
  margin: 8px 0 4px;
  font-weight: 600;
}

.empty {
  color: #6b7280;
  margin: 0;
}
</style>