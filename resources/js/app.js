/**
 * First we will load all of this project's JavaScript dependencies which
 * includes Vue and other libraries. It is a great starting point when
 * building robust, powerful web applications using Vue and Laravel.
 */

import './bootstrap';
import { createApp } from 'vue';
import axios from 'axios';
import router from './router';
import App from './components/App.vue';
import { clearAuthState } from './service/AuthService';

/**
 * Next, we will create a fresh Vue application instance. You may then begin
 * registering components with the application instance so they are ready
 * to use in your application's views.
 */

const app = createApp(App);

axios.interceptors.response.use(
	(response) => response,
	async (error) => {
		if (error.response?.status === 401) {
			clearAuthState();

			if (router.currentRoute.value.name !== 'login') {
				await router.replace({ name: 'login' });
			}
		}

		return Promise.reject(error);
	}
);

// Register router
app.use(router);

/**
 * Finally, we will attach the application instance to a HTML element with
 * an "id" attribute of "app". This element is included with the view.
 */

app.mount('#app');