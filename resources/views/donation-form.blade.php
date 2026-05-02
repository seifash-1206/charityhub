@extends('layout')

@section('title', 'Donate to ' . $campaign->title)

@section('content')
<div class="min-h-screen bg-gray-100 py-12">
    <div class="max-w-2xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow p-8">
            <h1 class="text-3xl font-bold mb-2">{{ $campaign->title }}</h1>
            <p class="text-gray-600 mb-8">{{ $campaign->description }}</p>

            <form id="donation-form" class="space-y-6">
                @csrf

                <!-- Donation Amount -->
                <div>
                    <label class="block text-sm font-semibold mb-3">Donation Amount</label>
                    <div class="grid grid-cols-4 gap-4 mb-4">
                        <button type="button" class="donation-preset px-4 py-2 border rounded hover:bg-gray-100" data-amount="25">$25</button>
                        <button type="button" class="donation-preset px-4 py-2 border rounded hover:bg-gray-100" data-amount="50">$50</button>
                        <button type="button" class="donation-preset px-4 py-2 border rounded hover:bg-gray-100" data-amount="100">$100</button>
                        <button type="button" class="donation-preset px-4 py-2 border rounded hover:bg-gray-100" data-amount="500">$500</button>
                    </div>
                    <input
                        type="number"
                        id="donation-amount"
                        name="amount"
                        placeholder="Enter custom amount"
                        min="1"
                        step="0.01"
                        class="w-full px-4 py-2 border rounded"
                        required>
                </div>

                <!-- Payment Method -->
                <div>
                    <label class="block text-sm font-semibold mb-3">Payment Method</label>
                    <div id="card-element" class="w-full px-4 py-2 border rounded"></div>
                    <div id="card-errors" class="text-red-600 mt-2"></div>
                </div>

                <!-- Email -->
                <div>
                    <label class="block text-sm font-semibold mb-2">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        placeholder="you@example.com"
                        class="w-full px-4 py-2 border rounded"
                        required>
                </div>

                <!-- One-Time or Recurring -->
                <div>
                    <label class="block text-sm font-semibold mb-3">Donation Type</label>
                    <div class="space-y-2">
                        <label class="flex items-center">
                            <input type="radio" name="frequency" value="once" checked class="mr-2">
                            <span>One-Time Donation</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="frequency" value="monthly" class="mr-2">
                            <span>Monthly Donation</span>
                        </label>
                    </div>
                </div>

                <!-- Anonymous Option -->
                <label class="flex items-center">
                    <input type="checkbox" name="anonymous" class="mr-2">
                    <span class="text-sm">Make this donation anonymous</span>
                </label>

                <!-- Submit -->
                <button type="submit" class="w-full px-6 py-3 bg-green-600 text-white font-bold rounded-lg hover:bg-green-700 transition">
                    Donate {{ currentCurrency() }} <span id="amount-display">--</span>
                </button>

                <p class="text-xs text-gray-500 text-center">
                    Your payment is secure and processed by Stripe
                </p>
            </form>
        </div>

        <!-- Campaign Stats -->
        <div class="mt-8 grid grid-cols-3 gap-4">
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-gray-600 text-sm">Raised</p>
                <p class="text-2xl font-bold text-green-600">${{ number_format($campaign->current_amount, 0) }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-gray-600 text-sm">Goal</p>
                <p class="text-2xl font-bold text-blue-600">${{ number_format($campaign->goal_amount, 0) }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-gray-600 text-sm">Donors</p>
                <p class="text-2xl font-bold text-purple-600">{{ $campaign->donations()->where('status', 'completed')->distinct('user_id')->count() }}</p>
            </div>
        </div>
    </div>
</div>

<script src="https://js.stripe.com/v3/"></script>
<script>
    const stripe = Stripe('{{ config("services.stripe.public_key") }}');
    const elements = stripe.elements();
    const cardElement = elements.create('card');
    cardElement.mount('#card-element');

    // Preset amounts
    document.querySelectorAll('.donation-preset').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            document.getElementById('donation-amount').value = btn.dataset.amount;
            updateAmountDisplay();
        });
    });

    // Update amount display
    document.getElementById('donation-amount').addEventListener('change', updateAmountDisplay);

    function updateAmountDisplay() {
        const amount = document.getElementById('donation-amount').value;
        document.getElementById('amount-display').textContent = amount ? '$' + amount : '';
    }

    // Card errors
    cardElement.on('change', (e) => {
        const displayError = document.getElementById('card-errors');
        displayError.textContent = e.error ? e.error.message : '';
    });

    // Form submission
    document.getElementById('donation-form').addEventListener('submit', async (e) => {
        e.preventDefault();

        const amount = parseFloat(document.getElementById('donation-amount').value);
        if (!amount || amount < 1) {
            alert('Please enter a valid amount');
            return;
        }

        try {
            const {
                paymentMethod,
                error
            } = await stripe.createPaymentMethod({
                type: 'card',
                card: cardElement,
                billing_details: {
                    email: document.getElementById('email').value,
                },
            });

            if (error) {
                document.getElementById('card-errors').textContent = error.message;
            } else {
                // Send to backend
                const response = await fetch('/api/donations', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        campaign_id: {
                            {
                                $campaign - > id
                            }
                        },
                        amount: amount,
                        payment_method: 'stripe',
                        payment_method_id: paymentMethod.id,
                        frequency: document.querySelector('input[name="frequency"]:checked').value,
                    }),
                });

                if (response.ok) {
                    const data = await response.json();
                    alert('Thank you for your donation!');
                    window.location.href = '/';
                } else {
                    alert('Donation failed. Please try again.');
                }
            }
        } catch (error) {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
        }
    });
</script>
@endsection