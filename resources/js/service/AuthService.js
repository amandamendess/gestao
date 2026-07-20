import { reactive } from 'vue';

export const authState = reactive({
  user: null,
  loaded: false,
});

let userRequest = null;

export const fetchAuthenticatedUser = async (force = false) => {
  if (!force && authState.loaded) {
    return authState.user;
  }

  if (userRequest) {
    return userRequest;
  }

  userRequest = axios
    .get('/api/auth/user')
    .then((response) => {
      authState.user = response.data.user;
      authState.loaded = true;
      return authState.user;
    })
    .catch((error) => {
      if (error.response?.status === 401) {
        authState.user = null;
        authState.loaded = true;
        return null;
      }

      throw error;
    })
    .finally(() => {
      userRequest = null;
    });

  return userRequest;
};

export const login = async (credentials) => {
  const response = await axios.post('/api/auth/login', credentials);
  authState.user = response.data.user;
  authState.loaded = true;
  return response.data;
};

export const logout = async () => {
  try {
    await axios.post('/api/auth/logout');
  } finally {
    authState.user = null;
    authState.loaded = true;
  }
};

export const clearAuthState = () => {
  authState.user = null;
  authState.loaded = true;
};
