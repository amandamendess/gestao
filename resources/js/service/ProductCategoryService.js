const resource = "/api/product-categories";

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
  changeStatus(id, status) {
    return axios.patch(`${resource}/${id}/status`, { status });
  },
};
