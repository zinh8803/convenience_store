import { Redirect, useLocalSearchParams } from 'expo-router'

// Only the authenticated order endpoint can confirm a payment.
export default function PaymentReturn() {
  const { order_id } = useLocalSearchParams<{ order_id?: string }>()
  if (typeof order_id !== 'string' || !/^[1-9][0-9]{0,15}$/.test(order_id))
    return <Redirect href="/orders" />
  return <Redirect href={{ pathname: '/orders', params: { id: order_id } }} />
}
