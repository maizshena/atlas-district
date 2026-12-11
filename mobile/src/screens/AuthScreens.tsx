import React, { useState } from 'react';
import { Alert, ScrollView, Text, TextInput, TouchableOpacity, View } from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { api } from '../api/client';
import { useAuth } from '../auth';
import type { RootStackParamList } from '../navigation';
import { colors, styles } from '../theme';

type LoginProps = NativeStackScreenProps<RootStackParamList, 'Login'>;
type RegisterProps = NativeStackScreenProps<RootStackParamList, 'Register'>;
type VerifyProps = NativeStackScreenProps<RootStackParamList, 'VerifyOtp'>;

function Field({ label, value, onChangeText, secureTextEntry = false, keyboardType = 'default' }: { label: string; value: string; onChangeText: (value: string) => void; secureTextEntry?: boolean; keyboardType?: 'default' | 'email-address' | 'number-pad' }) {
  return <><Text style={styles.label}>{label}</Text><TextInput accessibilityLabel={label} value={value} onChangeText={onChangeText} secureTextEntry={secureTextEntry} keyboardType={keyboardType} autoCapitalize="none" placeholderTextColor={colors.muted} style={styles.input} /></>;
}

export function LoginScreen({ navigation }: LoginProps) {
  const auth = useAuth();
  const [email, setEmail] = useState(''); const [password, setPassword] = useState(''); const [busy, setBusy] = useState(false); const [error, setError] = useState('');
  const submit = async () => { setBusy(true); setError(''); try { await auth.login(email, password, 'Concert District mobile'); } catch (e) { setError(e instanceof Error ? e.message : 'Login gagal.'); } finally { setBusy(false); } };
  return <ScrollView contentContainerStyle={styles.scroll} keyboardShouldPersistTaps="handled"><View style={styles.card}><Text style={styles.title}>Concert District</Text><Text style={styles.subtitle}>Konser pilihan. Tiket digital aman.</Text><Field label="Email" value={email} onChangeText={setEmail} keyboardType="email-address"/><Field label="Kata sandi" value={password} onChangeText={setPassword} secureTextEntry/>{!!error && <Text style={styles.error}>{error}</Text>}<TouchableOpacity accessibilityRole="button" style={styles.button} onPress={submit} disabled={busy}><Text style={styles.buttonText}>{busy ? 'Memproses…' : 'Masuk'}</Text></TouchableOpacity><TouchableOpacity accessibilityRole="button" style={styles.secondaryButton} onPress={() => navigation.navigate('Register')}><Text style={styles.secondaryText}>Buat akun</Text></TouchableOpacity></View></ScrollView>;
}

export function RegisterScreen({ navigation }: RegisterProps) {
  const [name, setName] = useState(''); const [email, setEmail] = useState(''); const [password, setPassword] = useState(''); const [error, setError] = useState('');
  const submit = async () => { setError(''); const { data, error: responseError } = await api.POST('/v1/auth/register', { body: { name, email, password, password_confirmation: password } }); if (responseError) { setError(responseError.message ?? 'Pendaftaran gagal.'); return; } navigation.replace('VerifyOtp', { email: data.data.email }); };
  return <ScrollView contentContainerStyle={styles.scroll} keyboardShouldPersistTaps="handled"><View style={styles.card}><Text style={styles.title}>Daftar</Text><Field label="Nama" value={name} onChangeText={setName}/><Field label="Email" value={email} onChangeText={setEmail} keyboardType="email-address"/><Field label="Kata sandi" value={password} onChangeText={setPassword} secureTextEntry/>{!!error && <Text style={styles.error}>{error}</Text>}<TouchableOpacity accessibilityRole="button" style={styles.button} onPress={submit}><Text style={styles.buttonText}>Kirim kode OTP</Text></TouchableOpacity></View></ScrollView>;
}

export function VerifyOtpScreen({ route, navigation }: VerifyProps) {
  const [code, setCode] = useState(''); const [error, setError] = useState(''); const [busy, setBusy] = useState(false);
  const submit = async () => { setBusy(true); setError(''); try { const { error: responseError } = await api.POST('/v1/auth/verify-otp', { body: { email: route.params.email, code } }); if (responseError) throw new Error(responseError.message ?? 'Kode OTP salah.'); Alert.alert('Berhasil', 'Akun terverifikasi. Silakan masuk.'); navigation.popToTop(); } catch (e) { setError(e instanceof Error ? e.message : 'Verifikasi gagal.'); } finally { setBusy(false); } };
  const resend = async () => { const { error: responseError } = await api.POST('/v1/auth/resend-otp', { body: { email: route.params.email } }); if (responseError) setError(responseError.message ?? 'Gagal kirim ulang kode.'); else Alert.alert('OTP dikirim', 'Periksa email untuk kode terbaru.'); };
  return <ScrollView contentContainerStyle={styles.scroll} keyboardShouldPersistTaps="handled"><View style={styles.card}><Text style={styles.title}>Verifikasi OTP</Text><Text style={styles.subtitle}>{route.params.email}</Text><Field label="Kode 6 digit" value={code} onChangeText={setCode} keyboardType="number-pad"/>{!!error && <Text style={styles.error}>{error}</Text>}<TouchableOpacity accessibilityRole="button" style={styles.button} onPress={submit} disabled={busy}><Text style={styles.buttonText}>{busy ? 'Memeriksa…' : 'Verifikasi'}</Text></TouchableOpacity><TouchableOpacity accessibilityRole="button" style={styles.secondaryButton} onPress={resend}><Text style={styles.secondaryText}>Kirim ulang OTP</Text></TouchableOpacity></View></ScrollView>;
}
