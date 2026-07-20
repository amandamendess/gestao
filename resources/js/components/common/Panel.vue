<template>
  <div v-bind:class="defineCor">
    <div v-bind:class="'panel-heading ' + header">
      <h6 class="panel-title text-semibold" v-on:click="copiarTexto(titulo)">
        <i v-if="icone" v-bind:class="defineIcone"></i>
        <a v-if="link == ''">{{ titulo }}</a>

        <a v-else v-bind:href="link">{{ titulo }}</a>
      </h6>
      <div class="heading-elements">
        <slot name="heading"> </slot>
      </div>
    </div>
    <div class="panel-body">
      <slot></slot>
    </div>

    <div class="panel-footer" v-if="footer">
      <slot name="footer"> </slot>
    </div>
  </div>
</template>
<script>
export default {
  props: ["titulo", "cor", "icone", "heading", "header", "link", "footer"],
  methods: {
    copiarTexto(text) {
      if (navigator.clipboard) {
        navigator.clipboard.writeText(text);
      }
    },
  },
  computed: {
    defineCor: function () {
      if (this.header) return "panel ";

      return "panel panel-flat " + this.cor;
    },
    defineIcone: function () {
      return this.icone;
    },
  },
};
</script>
