export type RootStackParamList = {
  Login: undefined;
  Register: undefined;
  VerifyOtp: { email: string };
  Events: undefined;
  EventDetail: { slug: string };
  Checkout: { eventId: number; eventTitle: string; categories: Array<{ id: number; category_name: string; price: number; remaining: number }> };
  Order: { id: number; expiresAt: string };
  Tickets: undefined;
  GateScan: undefined;
};
