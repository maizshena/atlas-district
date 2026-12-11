import React, { useState } from 'react';
import { ActivityIndicator, Alert, FlatList, Text, TextInput, TouchableOpacity, View } from 'react-native';
import { CameraView, useCameraPermissions } from 'expo-camera';
import QRCode from 'react-native-qrcode-svg';
import { useQuery } from '@tanstack/react-query';
import { api } from '../api/client';
import { colors, styles } from '../theme';

export function TicketsScreen() {
  const tickets = useQuery({ queryKey: ['tickets'], queryFn: async () => { const result = await api.GET('/v1/tickets'); if (result.error) throw new Error(result.error.message ?? 'Gagal memuat tiket.'); return result.data.data.items; } });
  return <View style={styles.screen}><Text style={styles.title}>Tiket saya</Text><Text style={styles.subtitle}>Tampilkan QR di pintu masuk.</Text>{tickets.isLoading ? <ActivityIndicator color={colors.text}/> : tickets.error ? <Text style={styles.error}>{tickets.error.message}</Text> : <FlatList data={tickets.data ?? []} keyExtractor={(ticket) => String(ticket.id)} renderItem={({ item }) => <View style={[styles.card, { alignItems: 'center' }]}><QRCode value={item.ticket_code} size={210} backgroundColor="#ffffff" color="#090909"/><Text style={[styles.title, { marginTop: 18 }]}>{item.ticket_code}</Text><Text style={styles.muted}>{item.is_used ? 'Sudah digunakan' : 'Belum digunakan'}</Text></View>} ListEmptyComponent={<Text style={styles.muted}>Belum ada tiket.</Text>}/>}</View>;
}

export function GateScanScreen() {
  const [permission, requestPermission] = useCameraPermissions();
  const [eventId, setEventId] = useState('');
  const [result, setResult] = useState('');
  const [busy, setBusy] = useState(false);
  const scan = async (code: string) => {
    if (busy || !eventId) return;
    setBusy(true);
    try {
      const response = await api.POST('/v1/tickets/validate', { body: { event_id: Number(eventId), ticket_code: code } });
      if ('data' in response && response.data?.status === 'success') setResult('Tiket valid');
      else if ('error' in response && response.error) {
        const status = response.response.status;
        const errorPayload = 'errors' in response.error ? response.error.errors : null;
        const data = errorPayload && typeof errorPayload === 'object' ? errorPayload as { ticket_event?: string; gate_event?: string; used_at?: string } : null;
        if (status === 404) setResult('Tiket tidak ditemukan');
        else if (status === 400) setResult(`Tiket sudah digunakan${data?.used_at ? ` · ${data.used_at}` : ''}`);
        else if (status === 422) setResult(`Tiket bukan untuk event ini${data?.ticket_event ? ` · ${data.ticket_event}` : ''}`);
        else setResult(response.error?.message ?? 'Validasi gagal');
      }
    } catch (error) { setResult(error instanceof Error ? error.message : 'Validasi gagal'); }
    finally { setBusy(false); }
  };
  if (!permission) return <View style={styles.screen}><ActivityIndicator color={colors.text}/></View>;
  if (!permission.granted) return <View style={styles.screen}><Text style={styles.title}>Scan gate</Text><Text style={styles.subtitle}>Izin kamera diperlukan.</Text><TouchableOpacity style={styles.button} onPress={requestPermission}><Text style={styles.buttonText}>Izinkan kamera</Text></TouchableOpacity></View>;
  return <View style={styles.screen}><Text style={styles.title}>Scan tiket</Text><Text style={styles.subtitle}>Masukkan ID event; arahkan kamera ke QR.</Text><View style={{ height: 68, marginBottom: 14 }}><CameraView style={{ flex: 1 }} barcodeScannerSettings={{ barcodeTypes: ['qr'] }} onBarcodeScanned={({ data }) => scan(data)} /></View><Text style={styles.label}>ID event</Text><TextInputCompat value={eventId} onChangeText={setEventId}/>{!!result && <Text style={[styles.title, { color: result === 'Tiket valid' ? colors.green : colors.red }]}>{result}</Text>}{busy && <ActivityIndicator color={colors.text}/>}</View>;
}

function TextInputCompat({ value, onChangeText }: { value: string; onChangeText: (value: string) => void }) {
  return <TextInput value={value} onChangeText={onChangeText} keyboardType="number-pad" placeholder="ID event" placeholderTextColor={colors.muted} style={styles.input}/>;
}
