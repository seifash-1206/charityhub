<nav class="bg-white shadow-md">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex justify-between items-center h-16">
            <a href="{{ route('home') }}" class="flex items-center space-x-2">
                <span class="text-2xl font-bold text-green-600">🎗️ CharityHub</span>
            </a>

            <div class="hidden md:flex space-x-8">
                <a href="{{ route('campaigns.index') }}" class="text-gray-600 hover:text-green-600">Campaigns</a>
                <a href="#" class="text-gray-600 hover:text-green-600">About</a>
                <a href="#" class="text-gray-600 hover:text-green-600">Impact</a>
                <a href="#" class="text-gray-600 hover:text-green-600">Blog</a>
            </div>

            <div class="flex space-x-4">
                @auth
                <a href="{{ route('home') }}" class="px-4 py-2 text-gray-600 hover:text-green-600">
                    <i class="fas fa-user"></i> {{ auth()->user()->name }}
                </a>
                <form method="POST" action="/api/auth/logout" class="inline">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600">
                        Logout
                    </button>
                </form>
                @else
                <a href="/login" class="px-4 py-2 text-gray-600 hover:text-green-600">Login</a>
                <a href="/register" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Register</a>
                @endauth
            </div>
        </div>
    </div>
</nav>