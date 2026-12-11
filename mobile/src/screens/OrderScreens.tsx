import React, { useEffect, useMemo, useState } from 'react';
import { Alert, ScrollView, Text, TouchableOpacity, View } from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useQuery } from '@tanstack/react-query';
import { api } from '../api/client';
import type { RootStackParamList } from '../navigation';
import { colors, styles } from '../theme';

type CheckoutProps = NativeStackScreenProps<RootStackParamList, 'Checkout'>;
type OrderProps = NativeStackScreenProps<RootStackParamList, 'Order'>;
type Category = { id: number; category_name: string; price: number; remaining: number };
const rupiah = (value: number) => `Rp ${new Intl.NumberFormat('id-ID').format(value)}`;

export function CheckoutScreen({ route, navigation }: CheckoutProps) {
  const [quantities, setQuantities] = useState<Record<number, number>>({});
  const [error, setError] = useState('');
  const total = useMemo(() => route.params.categories.reduce((sum, c) => sum + Number(c.price) * (quantities[c.id] ?? 0), 0), [quantities, route.params.categories]);
  const change = (category: Category, delta: number) => setQuantities((q) => ({ ...q, [category.id]: Math.max(0, Math.min(category.remaining, (q[category.id] ?? 0) + delta)) }));
  const submit = async () => {
    setError('');
    const items = Object.entries(quantities).filter(([, count]) => count > 0).map(([id, quantity]) => ({ ticket_category_id: Number(id), quantity }));
    if (!items.length) { setError('Pilih minimal satu tiket.'); return; }
    const { data, error: apiError } = await api.POST('/v1/orders', { params: { header: { 'Idempotency-Key': `${Date.now()}-${Math.random().toString(36).slice(2)}` } }, body: { items } });
    if (apiError) { setError(apiError.message ?? 'Gagal membuat pesanan.'); return; }
    navigation.replace('Order', { id: data.data.id, expiresAt: data.data.expires_at });
  };
  return <ScrollView contentContainerStyle={styles.scroll}><Text style={styles.title}>Pilih tiket</Text><Text style={styles.subtitle}>{route.params.eventTitle}</Text>{route.params.categories.map((category) => <View key={category.id} style={styles.card}><Text style={styles.title}>{category.category_name}</Text><Text style={styles.muted}>{rupiah(Number(category.price))} · Sisa {category.remaining}</Text><View style={styles.row}><TouchableOpacity style={styles.secondaryButton} onPress={() => change(category, -1)}><Text style={styles.secondaryText}>−</Text></TouchableOpacity><Text style={{ color: colors.text }}>{quantities[category.id] ?? 0}</Text><TouchableOpacity style={styles.secondaryButton} onPress={() => change(category, 1)}><Text style={styles.secondaryText}>+</Text></TouchableOpacity></View></View>)}<Text style={styles.title}>Total {rupiah(total)}</Text>{!!error && <Text style={styles.error}>{error}</Text>}<TouchableOpacity accessibilityRole="button" style={styles.button} onPress={submit}><Text style={styles.buttonText}>Buat pesanan</Text></TouchableOpacity></ScrollView>;
}

export function OrderScreen({ route, navigation }: OrderProps) {
  const [seconds, setSeconds] = useState(Math.max(0, Math.floor((new Date(route.params.expiresAt).getTime() - Date.now()) / 1000)));
  const query = useQuery({ queryKey: ['order', route.params.id], queryFn: async () => {
    const result = await api.GET('/v1/orders/{order}', { params: { path: { order: route.params.id } } });
    if (result.error) throw new Error(result.error.message ?? 'Pesanan tidak tersedia.');
    return result.data.data;
  }, refetchInterval: 5000 });
  useEffect(() => { const timer = setInterval(() => setSeconds(Math.max(0, Math.floor((new Date(route.params.expiresAt).getTime() - Date.now()) / 1000))), 1000); return () => clearInterval(timer); }, [route.params.expiresAt]);
  const pay = async () => { const { error } = await api.POST('/v1/orders/{order}/pay', { params: { path: { order: route.params.id } } }); if (error) Alert.alert('Pembayaran gagal', error.message ?? 'Coba lagi.'); else { await query.refetch(); Alert.alert('Berhasil', 'Tiket sudah terbit.'); navigation.navigate('Tickets'); } };
  const cancel = async () => { const { error } = await api.PATCH('/v1/orders/{order}/cancel', { params: { path: { order: route.params.id } } }); if (error) Alert.alert('Pembatalan gagal', error.message ?? 'Coba lagi.'); else query.refetch(); };
  return <View style={styles.screen}><Text style={styles.title}>Pesanan #{route.params.id}</Text><Text style={styles.subtitle}>Batas pembayaran {String(Math.floor(seconds / 60)).padStart(2, '0')}:{String(seconds % 60).padStart(2, '0')}</Text>{query.data && <View style={styles.card}><Text style={styles.label}>Status</Text><Text style={styles.title}>{String(query.data.status)}</Text></View>}{!!query.error && <Text style={styles.error}>{query.error.message}</Text>}<TouchableOpacity style={styles.button} onPress={pay}><Text style={styles.buttonText}>Bayar sekarang</Text></TouchableOpacity><TouchableOpacity style={styles.secondaryButton} onPress={cancel}><Text style={styles.secondaryText}>Batalkan pesanan</Text></TouchableOpacity></View>;
}
