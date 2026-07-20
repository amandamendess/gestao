<template>
  <div class="row">
    <div class="col-sm-3">
      <div class="card">
        <div class="card-body">
          <div class="row">
            <div class="col mt-0">
              <h5 class="card-title">Produtos</h5>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style>
.card-body {
  flex: 1 1 auto;
  padding: var(--bs-card-spacer-y) var(--bs-card-spacer-x);
}

.card {
  --bs-card-spacer-y: 20px;
  --bs-card-spacer-x: 800px;
  /* --bs-card-bg: #d48585; */
  background-color: var(--bs-card-bg);
  display: flex;
  flex-direction: column;
  box-shadow: 0 2px 4px rgba(73, 115, 205, 0.12);
  margin-bottom: 1.5rem 24px;
}
</style>