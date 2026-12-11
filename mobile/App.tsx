import React from 'react';
import { ActivityIndicator, Text, TouchableOpacity, View } from 'react-native';
import { NavigationContainer } from '@react-navigation/native';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { StatusBar } from 'expo-status-bar';
import { AuthProvider, useAuth } from './src/auth';
import type { RootStackParamList } from './src/navigation';
import { LoginScreen, RegisterScreen, VerifyOtpScreen } from './src/screens/AuthScreens';
import { EventDetailScreen, EventListScreen } from './src/screens/EventScreens';
import { CheckoutScreen, OrderScreen } from './src/screens/OrderScreens';
import { GateScanScreen, TicketsScreen } from './src/screens/TicketScreens';
import { colors, styles } from './src/theme';

const Stack = createNativeStackNavigator<RootStackParamList>();
const queryClient = new QueryClient();

function AppNavigator() {
  const auth = useAuth();
  if (!auth.ready) return <View style={[styles.screen, { justifyContent: 'center' }]}><ActivityIndicator color={colors.text} /></View>;
  const mobileActions = ({ navigation }: { navigation: { navigate: (screen: keyof RootStackParamList) => void } }) => ({
    headerRight: () => <View style={{ flexDirection: 'row', gap: 14 }}>
      {auth.authenticated && <Text onPress={() => navigation.navigate('Tickets')} style={{ color: colors.text }}>Tiket</Text>}
      {(auth.role === 'EVENT_ORGANIZER' || auth.role === 'ADMIN') && <Text onPress={() => navigation.navigate('GateScan')} style={{ color: colors.text }}>Scan</Text>}
      {!auth.authenticated && <Text onPress={() => navigation.navigate('Login')} style={{ color: colors.text }}>Masuk</Text>}
    </View>,
  });

  return <NavigationContainer>
    <Stack.Navigator screenOptions={{ headerStyle: { backgroundColor: colors.background }, headerTintColor: colors.text, headerTitleStyle: { fontWeight: '700' }, contentStyle: { backgroundColor: colors.background } }}>
      <Stack.Screen name="Events" component={EventListScreen} options={({ navigation }) => ({ title: 'Concert District', ...mobileActions({ navigation }) })} />
      <Stack.Screen name="EventDetail" component={EventDetailScreen} options={({ navigation }) => ({ title: 'Detail event', ...mobileActions({ navigation }) })} />
      <Stack.Screen name="Login" component={LoginScreen} options={{ title: 'Masuk' }} />
      <Stack.Screen name="Register" component={RegisterScreen} options={{ title: 'Daftar' }} />
      <Stack.Screen name="VerifyOtp" component={VerifyOtpScreen} options={{ title: 'Verifikasi OTP' }} />
      <Stack.Screen name="Checkout" component={CheckoutScreen} options={{ title: 'Pilih tiket' }} />
      <Stack.Screen name="Order" component={OrderScreen} options={{ title: 'Pesanan' }} />
      <Stack.Screen name="Tickets" component={TicketsScreen} options={{ title: 'Tiket saya' }} />
      <Stack.Screen name="GateScan" component={GateScanScreen} options={{ title: 'Scan gate' }} />
    </Stack.Navigator>
    {auth.authenticated && <View style={{ flexDirection: 'row', justifyContent: 'space-around', backgroundColor: colors.surface, paddingVertical: 10 }}>
      <Text style={styles.muted}>Concert District</Text>
      <TouchableOpacity onPress={auth.logout}><Text style={styles.muted}>Keluar</Text></TouchableOpacity>
    </View>}
    <StatusBar style="light" />
  </NavigationContainer>;
}

export default function App() {
  return <QueryClientProvider client={queryClient}><AuthProvider><AppNavigator /></AuthProvider></QueryClientProvider>;
}
