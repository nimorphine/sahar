<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        {{ __('ممنون از ثبت نام شما. لطفا قبلا از ادامه دادن ایمیل خود را تایید کنید.') }}
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            {{ __('یک ایمیل بازیابی رمزعبور دیگر برای تان ارسال شد لطفا چک کنید.') }}
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    {{ __('دوباره فرستادن ایمیل تایید') }}
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                {{ __('خروج') }}
            </button>
        </form>
    </div>
</x-guest-layout>
