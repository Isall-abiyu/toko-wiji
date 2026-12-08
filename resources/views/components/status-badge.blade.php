@props(['order'])
<span class="bd bd-{{ $order->status }}">{{ $order->statusLabel() }}</span>
