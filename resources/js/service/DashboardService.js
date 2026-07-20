const resource = '/api/dashboard/summary';

export default {
  getSummary() {
    return axios.get(resource);
  },
};
