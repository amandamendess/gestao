const resource = '/api/purchases';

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
  receive(id, data = {}) {
    return axios.post(`${resource}/${id}/receive`, data);
  },
  cancel(id, data) {
    return axios.post(`${resource}/${id}/cancel`, data);
  },
  addPayment(id, data) {
    return axios.post(`${resource}/${id}/payments`, data);
  },
  supplierOptions(params = {}) {
    return axios.get(`${resource}/suppliers/options`, { params });
  },
  productOptions(params = {}) {
    return axios.get(`${resource}/products/options`, { params });
  },
};
