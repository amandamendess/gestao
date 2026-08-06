const resource = "/api/stock";

export default {
  overview(params = {}) {
    return axios.get(resource, { params });
  },
  movements(params = {}) {
    return axios.get(`${resource}/movements`, { params });
  },
  productOptions(params = {}) {
    return axios.get(`${resource}/products`, { params });
  },
  getProductStock(productId) {
    return axios.get(`${resource}/products/${productId}`);
  },
  createEntry(data) {
    return axios.post(`${resource}/entries`, data);
  },
  createExit(data) {
    return axios.post(`${resource}/exits`, data);
  },
  createAdjustment(data) {
    return axios.post(`${resource}/adjustments`, data);
  },
};
