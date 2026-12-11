import createClient from 'openapi-fetch';
import type { Middleware } from 'openapi-fetch';
import type { paths } from './generated';
import * as SecureStore from 'expo-secure-store';

export const api = createClient<paths>({
  baseUrl: process.env.EXPO_PUBLIC_API_URL ?? 'http://10.0.2.2:8000/api',
});

const secureToken: Middleware = {
  async onRequest({ request }) {
    const token = await SecureStore.getItemAsync('concert-district-token');
    if (!token) return request;
    const headers = new Headers(request.headers);
    headers.set('Authorization', `Bearer ${token}`);
    return new Request(request, { headers });
  },
};

api.use(secureToken);

export async function saveToken(token: string): Promise<void> {
  await SecureStore.setItemAsync('concert-district-token', token);
}

export async function clearToken(): Promise<void> {
  await SecureStore.deleteItemAsync('concert-district-token');
}

export async function hasToken(): Promise<boolean> {
  return (await SecureStore.getItemAsync('concert-district-token')) !== null;
}
