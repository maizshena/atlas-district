import React, { useEffect, useState } from 'react';
import { ActivityIndicator, FlatList, ScrollView, Text, TextInput, TouchableOpacity, View } from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useQuery } from '@tanstack/react-query';
import { api } from '../api/client';
import { useAuth } from '../auth';
import type { RootStackParamList } from '../navigation';
import { colors, styles } from '../theme';

type ListProps = NativeStackScreenProps<RootStackParamList, 'Events'>;
type DetailProps = NativeStackScreenProps<RootStackParamList, 'EventDetail'>;
type EventDetail = { id: number; title: string; slug: string; description: string | null; start_date: string; end_date: string; venue: { name: string; location: string }; active_notice: { message: string } | null; ticket_categories: Array<{ id: number; category_name: string; price: string | number; quota: number; sold: number }> };

export function EventListScreen({ navigation }: ListProps) {
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  useEffect(() => { setPage(1); }, [search]);
  const query = useQuery({
    queryKey: ['events', search, page],
    queryFn: async () => {
      const result = await api.GET('/v1/events', { params: { query: { search: search || undefined, page, per_page: 10, upcoming: true } } });
      if (result.error) throw new Error(result.error.message ?? 'Gagal memuat event.');
      return result.data.data;
    },
  });
  const items = query.data?.items ?? [];

  return <View style={styles.screen}>
    <Text style={styles.title}>Konser</Text>
    <Text style={styles.subtitle}>Temukan panggung berikutnya.</Text>
    <TextInput accessibilityLabel="Cari event" value={search} onChangeText={setSearch} placeholder="Cari nama konser" placeholderTextColor={colors.muted} style={styles.input} />
    {query.isLoading ? <ActivityIndicator color={colors.text} /> : query.error ? <Text style={styles.error}>{String(query.error.message)}</Text> : <>
      <FlatList data={items} keyExtractor={(item) => String(item.id)} renderItem={({ item }) => <TouchableOpacity accessibilityRole="button" style={styles.card} onPress={() => navigation.navigate('EventDetail', { slug: item.slug })}>
        <Text style={styles.title}>{String(item.title)}</Text><Text style={styles.muted}>{String((item.venue as { name?: string }).name ?? '')} · {new Date(String(item.start_date)).toLocaleString('id-ID')}</Text>
      </TouchableOpacity>} ListEmptyComponent={<Text style={styles.muted}>Belum ada event.</Text>} />
      <View style={styles.row}><TouchableOpacity style={styles.secondaryButton} disabled={page <= 1} onPress={() => setPage((p) => p - 1)}><Text style={styles.secondaryText}>‹</Text></TouchableOpacity><Text style={styles.muted}>Halaman {page} dari {query.data?.meta.last_page ?? 1}</Text><TouchableOpacity style={styles.secondaryButton} disabled={page >= (query.data?.meta.last_page ?? 1)} onPress={() => setPage((p) => p + 1)}><Text style={styles.secondaryText}>›</Text></TouchableOpacity></View>
    </>}
  </View>;
}

export function EventDetailScreen({ route, navigation }: DetailProps) {
  const auth = useAuth();
  const detail = useQuery({ queryKey: ['event', route.params.slug], queryFn: async () => {
    const result = await api.GET('/v1/events/{slug}', { params: { path: { slug: route.params.slug } } });
    if (result.error) throw new Error(result.error.message ?? 'Event tidak ditemukan.');
    return result.data.data as unknown as EventDetail;
  } });
  if (detail.isLoading) return <View style={styles.screen}><ActivityIndicator color={colors.text} /></View>;
  if (detail.error || !detail.data) return <View style={styles.screen}><Text style={styles.error}>{detail.error?.message ?? 'Event tidak ditemukan.'}</Text></View>;
  const event = detail.data;
  const categories = (event.ticket_categories ?? []).map((category) => ({
    id: category.id,
    category_name: category.category_name,
    price: Number(category.price),
    remaining: Math.max(0, category.quota - category.sold),
  }));

  return <ScrollView contentContainerStyle={styles.scroll}>
    <Text style={styles.title}>{event.title}</Text>
    <Text style={styles.subtitle}>{event.venue?.name} · {event.venue?.location}{'\n'}{new Date(event.start_date).toLocaleString('id-ID')}</Text>
    {!!event.active_notice && <View style={[styles.card, { borderColor: colors.green }]}><Text style={styles.label}>Pengumuman</Text><Text style={{ color: colors.text }}>{event.active_notice.message}</Text></View>}
    <View style={styles.card}><Text style={styles.label}>Tentang</Text><Text style={{ color: colors.text, lineHeight: 22 }}>{event.description || 'Informasi event.'}</Text></View>
    {categories.map((category) => <View key={category.id} style={styles.card}><Text style={styles.title}>{category.category_name}</Text><Text style={styles.muted}>Rp {new Intl.NumberFormat('id-ID').format(category.price)} · Sisa {category.remaining}</Text></View>)}
    <TouchableOpacity accessibilityRole="button" style={styles.button} onPress={() => auth.authenticated ? navigation.navigate('Checkout', { eventId: event.id, eventTitle: event.title, categories }) : navigation.navigate('Login')}><Text style={styles.buttonText}>{auth.authenticated ? 'Pilih tiket' : 'Masuk untuk membeli'}</Text></TouchableOpacity>
  </ScrollView>;
}
