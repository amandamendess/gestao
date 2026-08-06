const resource = '/api/sales';

export default {
  list(params = {}) {
    return axios.get(resource, { params });
  },
  get(id) {
    return axios.get(`${resource}/${id}`);
  },
  create(data) {
    return axios.post(resource, data);
  },
  update(id, data) {
    return axios.put(`${resource}/${id}`, data);
  },
  remove(id) {
    return axios.delete(`${resource}/${id}`);
  },
  confirm(id) {
    return axios.post(`${resource}/${id}/confirm`);
  },
  cancel(id, data) {
    return axios.post(`${resource}/${id}/cancel`, data);
  },
  addPayment(id, data) {
    return axios.post(`${resource}/${id}/payments`, data);
  },
  customerOptions(params = {}) {
    return axios.get(`${resource}/customers/options`, { params });
  },
  productOptions(params = {}) {
    return axios.get(`${resource}/products/options`, { params });
  },
};
