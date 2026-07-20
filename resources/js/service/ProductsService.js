const resource = "/products";

export default {
  getAll() {
    return axios.get(resource);
  },
  getById(id) {
    return axios.get(`${resource}/${id}`);
  },
  create(data) {
    return axios.post(resource, data);
  },
  update(id, data) {
    return axios.put(`${resource}/${id}`, data);
  },
  delete(id) {
    return axios.delete(`${resource}/${id}`);
  },
};